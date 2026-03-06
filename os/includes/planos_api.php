<?php
// includes/planos_api.php
// API pública/privada para planos + início de checkout Stripe
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';
require_once __DIR__ . '/env.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use Stripe\Stripe;
use Stripe\Checkout\Session;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

if (function_exists('init_session')) {
    init_session();
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

header('Content-Type: application/json; charset=utf-8');

/* =========================
   Helpers
========================= */
function out(array $arr, int $code = 200): void {
    http_response_code($code);
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $j = json_decode($raw, true);
    return is_array($j) ? $j : [];
}

function money_brl_from_cents(int $cents): string {
    return 'R$ ' . number_format($cents / 100, 2, ',', '.');
}

function require_admin_context(mysqli $conn): array {
    if (!function_exists('require_auth') || !function_exists('require_tenant')) {
        out(['ok'=>false,'error'=>'auth_guard.php incompleto'], 500);
    }

    $user_id   = require_auth();
    $tenant_id = require_tenant();

    $st = $conn->prepare("SELECT id, role, is_active, tenant_id FROM login WHERE id=? LIMIT 1");
    $st->bind_param('i', $user_id);
    $st->execute();
    $u = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$u || (int)$u['tenant_id'] !== (int)$tenant_id || (int)$u['is_active'] !== 1) {
        out(['ok'=>false,'error'=>'Sessão inválida.'], 403);
    }
    if (($u['role'] ?? '') !== 'admin') {
        out(['ok'=>false,'error'=>'Apenas admin.'], 403);
    }

    return [$user_id, $tenant_id];
}

/* =========================
   Roteamento
========================= */
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body   = ($method === 'POST') ? read_json_body() : [];

if ($action === '') {
    out(['ok'=>false,'error'=>'Ação não informada.'], 400);
}

/* ==========================================================
   1) LISTAR PLANOS (público)
   GET includes/planos_api.php?action=list_public_plans
========================================================== */
if ($action === 'list_public_plans') {
    try {
        $rs = $conn->query("
            SELECT id, code, name, description,
                   price_cents, currency,
                   interval_unit, interval_count,
                   max_shops, max_members, max_os_per_month,
                   sort_order, stripe_price_id
              FROM plans
             WHERE is_public = 1
               AND price_cents > 0
             ORDER BY sort_order ASC, price_cents ASC, id ASC
        ");

        $plans = [];
        while ($p = $rs->fetch_assoc()) {
            $p['price'] = money_brl_from_cents((int)$p['price_cents']);
            $plans[] = $p;
        }
        out(['ok'=>true,'plans'=>$plans]);
    } catch (Throwable $e) {
        out(['ok'=>false,'error'=>$e->getMessage()], 500);
    }
}

/* ==========================================================
   2) INICIAR CHECKOUT STRIPE (público)
   Chamado pelo planos.php via FormData:
   POST includes/planos_api.php?action=start_checkout

   Campos (FormData):
   - plan_code
   - tenant_nome
   - admin_nome
   - admin_email
   - admin_telefone (opcional)
   - admin_senha   (opcional; se vier vazio, senha gerada depois)
========================================================== */
if ($action === 'start_checkout') {
    try {
        // ⚠️ Aqui NÃO usamos $body (é multipart/form-data), usamos $_POST
        $plan_code     = trim((string)($_POST['plan_code'] ?? ''));
        $tenant_nome   = trim((string)($_POST['tenant_nome'] ?? ''));
        $admin_nome    = trim((string)($_POST['admin_nome'] ?? ''));
        $admin_email   = trim((string)($_POST['admin_email'] ?? ''));
        $admin_tel     = trim((string)($_POST['admin_telefone'] ?? ''));
        $admin_senha   = (string)($_POST['admin_senha'] ?? '');

        if ($plan_code === '' || $tenant_nome === '' || $admin_nome === '' || $admin_email === '') {
            throw new RuntimeException('Preencha plano, nome da empresa, nome do admin e e-mail.');
        }

        if ($admin_senha !== '' && strlen($admin_senha) < 6) {
            throw new RuntimeException('Senha mínima: 6 caracteres.');
        }

        // Busca plano + stripe_price_id
        $st = $conn->prepare("
            SELECT id, code, name, price_cents, currency,
                   interval_unit, interval_count, stripe_price_id
              FROM plans
             WHERE code = ?
               AND is_public = 1
               AND price_cents > 0
             LIMIT 1
        ");
        $st->bind_param('s', $plan_code);
        $st->execute();
        $plan = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$plan) {
            throw new RuntimeException('Plano inválido ou indisponível.');
        }

        $stripe_price_id = (string)($plan['stripe_price_id'] ?? '');
        if ($stripe_price_id === '') {
            throw new RuntimeException('Plano ainda não está configurado na Stripe (stripe_price_id vazio).');
        }

        // Configura Stripe
        $secretKey = env('STRIPE_SECRET_KEY');
        if (!$secretKey) {
            throw new RuntimeException('STRIPE_SECRET_KEY não configurada no .env');
        }
        Stripe::setApiKey($secretKey);

        $appUrl = rtrim((string)env('APP_URL'), '/');
        if ($appUrl === '') {
            throw new RuntimeException('APP_URL não configurada no .env');
        }

        // Metadata que o webhook vai usar pra CRIAR tenant/admin depois do pagamento
        $metadata = [
            'plan_id'        => (string)$plan['id'],
            'plan_code'      => (string)$plan['code'],
            'plan_name'      => (string)$plan['name'],
            'tenant_nome'    => $tenant_nome,
            'admin_nome'     => $admin_nome,
            'admin_email'    => $admin_email,
            'admin_telefone' => $admin_tel,
            'admin_senha'    => $admin_senha, // pode estar vazio; webhook gera outra
        ];

        // Cria sessão de checkout Stripe (modo assinatura)
        $session = Session::create([
            'mode' => 'subscription',
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price'    => $stripe_price_id,
                'quantity' => 1,
            ]],
            'success_url' => $appUrl . '/assinatura_retorno.php?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => $appUrl . '/planos.php?cancel=1',
            'customer_email' => $admin_email,
            'metadata' => $metadata,
            'subscription_data' => [
                'metadata' => $metadata,
            ],
        ]);

        out([
            'ok' => true,
            'redirect_url' => $session->url,
        ]);

    } catch (Throwable $e) {
        out(['ok'=>false,'error'=>$e->getMessage()], 400);
    }
}

/* ==========================================================
   3) MEU PLANO / FATURAS (admin logado)
   GET includes/planos_api.php?action=my_billing
========================================================== */
if ($action === 'my_billing') {
    try {
        [, $tenant_id] = require_admin_context($conn);

        $st = $conn->prepare("
            SELECT s.*, p.code, p.name, p.description, p.price_cents, p.currency,
                   p.interval_unit, p.interval_count, p.max_shops, p.max_members
              FROM tenant_subscriptions s
              JOIN plans p ON p.id = s.plan_id
             WHERE s.tenant_id = ?
             LIMIT 1
        ");
        $st->bind_param('i', $tenant_id);
        $st->execute();
        $sub = $st->get_result()->fetch_assoc();
        $st->close();

        $subOut = null;
        if ($sub) {
            $sub['price'] = money_brl_from_cents((int)$sub['price_cents']);
            $subOut = $sub;
        }

        $stInv = $conn->prepare("
            SELECT id, amount_cents, currency, status, due_at, paid_at,
                   period_start, period_end, created_at
              FROM billing_invoices
             WHERE tenant_id = ?
             ORDER BY created_at DESC
             LIMIT 50
        ");
        $stInv->bind_param('i', $tenant_id);
        $stInv->execute();
        $rsInv = $stInv->get_result();
        $invoices = [];
        while ($i = $rsInv->fetch_assoc()) {
            $i['amount'] = money_brl_from_cents((int)$i['amount_cents']);
            $invoices[] = $i;
        }
        $stInv->close();

        out(['ok'=>true, 'subscription'=>$subOut, 'invoices'=>$invoices]);

    } catch (Throwable $e) {
        out(['ok'=>false,'error'=>$e->getMessage()], 500);
    }
}

out(['ok'=>false,'error'=>'Ação inválida.'], 400);
