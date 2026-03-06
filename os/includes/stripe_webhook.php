<?php
// includes/stripe_webhook.php
// Cria tenant + shop + admin + assinatura só DEPOIS que o pagamento Stripe é concluído
declare(strict_types=1);

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/mysqli.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use Stripe\Stripe;
use Stripe\Webhook;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

// ===== Helpers =====
function stripe_log(string $label, $data): void {
    $file  = __DIR__ . '/stripe_webhook.log';
    $entry = '[' . date('Y-m-d H:i:s') . "] {$label}: " . print_r($data, true) . "\n\n";
    file_put_contents($file, $entry, FILE_APPEND);
}

function slugify(string $text): string {
    $text = trim(mb_strtolower($text, 'UTF-8'));
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    $text = preg_replace('~[^a-z0-9]+~', '-', $text);
    $text = trim($text, '-');
    return $text ?: ('tenant-' . random_code(6));
}

function random_code(int $len = 6): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

function next_id_fallback(mysqli $conn, string $table): int {
    $rs = $conn->query("SELECT COALESCE(MAX(id),0)+1 AS next_id FROM `$table` FOR UPDATE");
    $row = $rs->fetch_assoc();
    return (int)($row['next_id'] ?? 1);
}

// ===== Stripe keys =====
$secretKey      = env('STRIPE_SECRET_KEY');
$endpointSecret = env('STRIPE_WEBHOOK_SECRET'); // pode ser vazio em dev, mas ideal configurar

if (!$secretKey) {
    stripe_log('erro', 'STRIPE_SECRET_KEY não configurada');
    http_response_code(500);
    exit('Missing STRIPE_SECRET_KEY');
}

Stripe::setApiKey($secretKey);

// ===== Lê payload =====
$payload   = @file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

stripe_log('raw_payload', $payload);
stripe_log('sig_header', $sigHeader);

$decoded = json_decode($payload, true);
if (!is_array($decoded) || !isset($decoded['type'])) {
    stripe_log('erro', 'JSON inválido');
    http_response_code(400);
    exit('Invalid payload');
}

$type = $decoded['type'];

// Se tiver secret, valida a assinatura, mas continuamos usando $decoded
if ($endpointSecret) {
    try {
        $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        // Se passou daqui, assinatura OK
    } catch (Throwable $e) {
        stripe_log('erro_construct_event', $e->getMessage());
        http_response_code(400);
        exit('Invalid signature');
    }
}

stripe_log('event_type', $type);

// Só tratamos checkout.session.completed
if ($type !== 'checkout.session.completed') {
    http_response_code(200);
    echo 'Ignored';
    exit;
}

$session = $decoded['data']['object'] ?? [];
if (!is_array($session)) {
    stripe_log('erro', 'Objeto session não é array');
    http_response_code(200);
    echo 'Invalid session object';
    exit;
}

$meta = $session['metadata'] ?? [];
if (!is_array($meta)) {
    $meta = [];
}

// ==== METADATA vindo do checkout ====
$plan_id           = isset($meta['plan_id']) ? (int)$meta['plan_id'] : 0;
$plan_code         = (string)($meta['plan_code'] ?? '');
$plan_name         = (string)($meta['plan_name'] ?? '');
$tenant_nome       = trim((string)($meta['tenant_nome'] ?? ''));

// >>> NOVO: nome da loja (tabela shops)
$shop_nome         = trim((string)($meta['shop_name'] ?? ''));
if ($shop_nome === '') {
    $shop_nome = $tenant_nome;
}

$admin_nome        = trim((string)($meta['admin_nome'] ?? ''));
$admin_email       = trim((string)($meta['admin_email'] ?? ''));
$admin_tel         = trim((string)($meta['admin_telefone'] ?? ''));
$admin_senha_plain = (string)($meta['admin_senha'] ?? '');

$stripe_subscription_id = (string)($session['subscription'] ?? '');
$stripe_customer_id     = (string)($session['customer'] ?? '');
$stripe_payment_intent  = ''; // em subscription normalmente vem via invoice, mas não é crítico

stripe_log('session_metadata', [
    'plan_id'        => $plan_id,
    'plan_code'      => $plan_code,
    'plan_name'      => $plan_name,
    'tenant_nome'    => $tenant_nome,
    'shop_nome'      => $shop_nome,
    'admin_nome'     => $admin_nome,
    'admin_email'    => $admin_email,
    'admin_tel'      => $admin_tel,
    'stripe_subscription_id' => $stripe_subscription_id,
    'stripe_customer_id'     => $stripe_customer_id,
    'stripe_payment_intent'  => $stripe_payment_intent,
]);

if ($plan_id <= 0 || $tenant_nome === '' || $admin_nome === '' || $admin_email === '') {
    stripe_log('erro', 'Metadata incompleta (plano/tenant/admin)');
    http_response_code(200);
    echo 'Missing metadata';
    exit;
}

// ===== Evita duplicar tenant/admin se o webhook repetir =====
$chk = $conn->prepare("SELECT id, tenant_id FROM login WHERE email = ? LIMIT 1");
$chk->bind_param('s', $admin_email);
$chk->execute();
$existing = $chk->get_result()->fetch_assoc();
$chk->close();

if ($existing) {
    stripe_log('ja_existe', [
        'login_id'  => $existing['id'],
        'tenant_id' => $existing['tenant_id'],
        'email'     => $admin_email,
    ]);
    http_response_code(200);
    echo 'Already provisioned';
    exit;
}

// ===== Busca plano pra pegar valor e período =====
$st = $conn->prepare("
    SELECT id, code, name, price_cents, currency, interval_unit, interval_count
      FROM plans
     WHERE id = ?
     LIMIT 1
");
$st->bind_param('i', $plan_id);
$st->execute();
$plan = $st->get_result()->fetch_assoc();
$st->close();

if (!$plan) {
    stripe_log('erro', 'Plano não encontrado no banco');
    http_response_code(200);
    echo 'Plan not found';
    exit;
}

$interval_unit  = strtolower((string)$plan['interval_unit']);
$interval_count = (int)$plan['interval_count'];
if ($interval_count < 1) $interval_count = 1;

// Calcula fim do período
if ($interval_unit === 'year') {
    $months      = 12 * $interval_count;
    $periodEndTs = strtotime("+{$months} months");
} else {
    $months      = $interval_count;
    $periodEndTs = strtotime("+{$months} months");
}
$period_end = date('Y-m-d H:i:s', $periodEndTs);

$amount_cents = (int)$plan['price_cents'];
$currency     = (string)($plan['currency'] ?: 'BRL');

try {
    $conn->begin_transaction();

    // ===== 1) Cria tenant (ATIVO) com slug único =====
    $baseSlug = slugify($tenant_nome);
    $slug     = $baseSlug;
    $i        = 0;

    while (true) {
        $chk = $conn->prepare("SELECT 1 FROM tenants WHERE slug = ? LIMIT 1");
        $chk->bind_param('s', $slug);
        $chk->execute();
        $chk->store_result();
        $exists = $chk->num_rows > 0;
        $chk->close();

        if (!$exists) break;

        $i++;
        $slug = $baseSlug . '-' . $i;
        if ($i > 50) {
            $slug = $baseSlug . '-' . random_code(4);
        }
    }

    $tenant_id_new = null;
    try {
        $stTen = $conn->prepare("
            INSERT INTO tenants (nome, slug, status)
            VALUES (?, ?, 'ativo')
        ");
        $stTen->bind_param('ss', $tenant_nome, $slug);
        $stTen->execute();
        $tenant_id_new = (int)$conn->insert_id;
        $stTen->close();
    } catch (mysqli_sql_exception $ex) {
        $tenant_id_new = next_id_fallback($conn, 'tenants');
        $stTen = $conn->prepare("
            INSERT INTO tenants (id, nome, slug, status)
            VALUES (?, ?, ?, 'ativo')
        ");
        $stTen->bind_param('iss', $tenant_id_new, $tenant_nome, $slug);
        $stTen->execute();
        $stTen->close();
    }

    if ($tenant_id_new <= 0) {
        throw new RuntimeException('Falha ao criar tenant.');
    }

    // ===== 2) Cria SHOP padrão para esse tenant =====
    $shop_nome_use = $shop_nome !== '' ? $shop_nome : $tenant_nome;

    $shop_id_new = null;
    try {
        $stShop = $conn->prepare("
            INSERT INTO shops (tenant_id, nome, status, created_at, updated_at)
            VALUES (?, ?, 'ativo', NOW(), NOW())
        ");
        $stShop->bind_param('is', $tenant_id_new, $shop_nome_use);
        $stShop->execute();
        $shop_id_new = (int)$conn->insert_id;
        $stShop->close();
    } catch (mysqli_sql_exception $ex) {
        $shop_id_new = next_id_fallback($conn, 'shops');
        $stShop = $conn->prepare("
            INSERT INTO shops (id, tenant_id, nome, status, created_at, updated_at)
            VALUES (?, ?, ?, 'ativo', NOW(), NOW())
        ");
        $stShop->bind_param('iis', $shop_id_new, $tenant_id_new, $shop_nome_use);
        $stShop->execute();
        $stShop->close();
    }

    if ($shop_id_new <= 0) {
        throw new RuntimeException('Falha ao criar shop.');
    }

    // ===== 3) Cria admin (login) ATIVO =====
    if ($admin_senha_plain === '' || strlen($admin_senha_plain) < 6) {
        $admin_senha_plain = random_code(8);
    }
    $password_hash = password_hash($admin_senha_plain, PASSWORD_BCRYPT);

    $local  = explode('@', $admin_email)[0] ?? 'admin';
    $handle = preg_replace('~[^a-z0-9._-]+~i', '', $local);
    if ($handle === '') {
        $handle = 'admin' . random_code(4);
    }

    $admin_id_new = null;
    try {
        $stAdm = $conn->prepare("
            INSERT INTO login (tenant_id, shop_id, role, nome, email, handle, telefone, password_hash, is_active)
            VALUES (?, ?, 'admin', ?, ?, ?, ?, ?, 1)
        ");
        $stAdm->bind_param(
            'iisssss',  // tenant_id, shop_id, nome, email, handle, telefone, password_hash
            $tenant_id_new,
            $shop_id_new,
            $admin_nome,
            $admin_email,
            $handle,
            $admin_tel,
            $password_hash
        );
        $stAdm->execute();
        $admin_id_new = (int)$conn->insert_id;
        $stAdm->close();
    } catch (mysqli_sql_exception $ex) {
        $admin_id_new = next_id_fallback($conn, 'login');
        $stAdm = $conn->prepare("
            INSERT INTO login (id, tenant_id, shop_id, role, nome, email, handle, telefone, password_hash, is_active)
            VALUES (?, ?, ?, 'admin', ?, ?, ?, ?, ?, 1)
        ");
        $stAdm->bind_param(
            'iiisssss', // id, tenant_id, shop_id, nome, email, handle, telefone, password_hash
            $admin_id_new,
            $tenant_id_new,
            $shop_id_new,
            $admin_nome,
            $admin_email,
            $handle,
            $admin_tel,
            $password_hash
        );
        $stAdm->execute();
        $stAdm->close();
    }

    // ===== 4) Cria assinatura (active) =====
    $stSub = $conn->prepare("
        INSERT INTO tenant_subscriptions
            (tenant_id, plan_id, status,
             started_at, current_period_start, current_period_end, last_payment_at,
             gateway, gateway_subscription_id, gateway_customer_id)
        VALUES
            (?, ?, 'active',
             NOW(), NOW(), ?, NOW(),
             'stripe', ?, ?)
    ");
    $stSub->bind_param(
        'iisss',
        $tenant_id_new,
        $plan_id,
        $period_end,
        $stripe_subscription_id,
        $stripe_customer_id
    );
    $stSub->execute();
    $local_sub_id = (int)$conn->insert_id;
    $stSub->close();

    // ===== 5) Cria fatura (paid) =====
    $stInv = $conn->prepare("
        INSERT INTO billing_invoices
            (tenant_id, subscription_id, plan_id,
             amount_cents, currency, status,
             due_at, paid_at,
             period_start, period_end,
             gateway, gateway_payment_id)
        VALUES
            (?, ?, ?, ?, ?, 'paid',
             NOW(), NOW(),
             NOW(), ?, 'stripe', ?)
    ");
    $stInv->bind_param(
        'iiiisss',
        $tenant_id_new,
        $local_sub_id,
        $plan_id,
        $amount_cents,
        $currency,
        $period_end,
        $stripe_payment_intent
    );
    $stInv->execute();
    $local_invoice_id = (int)$conn->insert_id;
    $stInv->close();

    $conn->commit();

    stripe_log('success', [
        'tenant_id'        => $tenant_id_new,
        'shop_id'          => $shop_id_new,
        'admin_id'         => $admin_id_new,
        'subscription_id'  => $local_sub_id,
        'invoice_id'       => $local_invoice_id,
        'period_end'       => $period_end,
    ]);

    http_response_code(200);
    echo 'OK';
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $_) {}
    stripe_log('erro_db', $e->getMessage());
    http_response_code(500);
    echo 'DB error';
}
