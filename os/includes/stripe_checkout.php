<?php
// includes/stripe_checkout.php
// ===============================================
// INTEGRAÇÃO STRIPE – cria sessão de Checkout
// a partir do plano escolhido + dados do formulário
// ===============================================

declare(strict_types=1);

session_start();

// Só aceita POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'error'   => 'method_not_allowed',
        'message' => 'Método não permitido. Use POST.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Helper pra resposta de erro em JSON
function stripe_checkout_error(string $message, int $statusCode = 400): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'error'   => 'invalid_input',
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- Includes do sistema ----
require_once __DIR__ . '/mysqli.php';      // conexão com banco v10
require_once __DIR__ . '/stripe_boot.php'; // define stripe_init(), stripe_secret_key(), etc.

// *** IMPORTANTE ***
// Define a API key da Stripe (usa STRIPE_SECRET_KEY do .env)
stripe_init();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

// ----------------------------------------------------------
// 1) Dados vindos do formulário (Modal 2 - cadastro Stripe)
// ----------------------------------------------------------
$planId   = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0;
$planCode = trim($_POST['plan_code'] ?? '');

$email    = trim($_POST['customer_email'] ?? '');
$name     = trim($_POST['customer_name']  ?? '');
$phone    = trim($_POST['customer_phone'] ?? '');
$shopName = trim($_POST['shop_name']      ?? '');

$passwordRaw  = trim($_POST['customer_password'] ?? '');
$passwordConf = trim($_POST['customer_password_confirm'] ?? '');

// ------------------------
// 2) Validações básicas
// ------------------------
// Plano, NOME, e-mail e senha são obrigatórios:
if ($planId <= 0 || $name === '' || $email === '' || $passwordRaw === '' || $passwordConf === '') {
    stripe_checkout_error('Plano, nome, e-mail e senha são obrigatórios.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    stripe_checkout_error('E-mail inválido. Volte e corrija.');
}

if ($passwordRaw !== $passwordConf) {
    stripe_checkout_error('As senhas não conferem. Volte e corrija.');
}

if (mb_strlen($passwordRaw) < 6) {
    stripe_checkout_error('A senha deve ter pelo menos 6 caracteres.');
}

// ------------------------------------
// 3) Busca o plano na tabela `plans`
// ------------------------------------
$sql = "
    SELECT 
        id,
        code,
        name,
        stripe_price_id,
        price_cents,
        currency,
        interval_unit,
        interval_count
    FROM plans
    WHERE id = ? AND price_cents > 0
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $planId);
$stmt->execute();
$res  = $stmt->get_result();
$plan = $res->fetch_assoc();
$stmt->close();

if (!$plan) {
    stripe_checkout_error('Plano não encontrado.', 404);
}

if (empty($plan['stripe_price_id'])) {
    stripe_checkout_error('Plano sem stripe_price_id configurado.', 500);
}

// ------------------------------------------
// 4) Calcula URLs de sucesso/cancelamento
//    (considerando que este arquivo está em /includes)
// ------------------------------------------
$https    = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$scheme   = $https ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';

// SCRIPT_NAME = /includes/stripe_checkout.php
// subimos um nível para raiz
$basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$baseUrl  = rtrim($scheme . '://' . $host . $basePath, '/');

// páginas na raiz do seu projeto:
$successUrl = $baseUrl . '/assinatura_retorno.php?session_id={CHECKOUT_SESSION_ID}';
$cancelUrl  = $baseUrl . '/home.php?plano_cancelado=1';

// -------------------------------------------------
// 5) Guarda dados na sessão (sem senha em texto)
//    -> pode ser usado em assinatura_retorno.php
// -------------------------------------------------
$_SESSION['v10_signup'] = [
    'plan_id'        => (int)$plan['id'],
    'plan_code'      => (string)($plan['code'] ?? $planCode),
    'plan_name'      => (string)($plan['name'] ?? ''),
    'customer_email' => $email,
    'customer_name'  => $name,
    'customer_phone' => $phone,
    'shop_name'      => $shopName,
    'password_hash'  => password_hash($passwordRaw, PASSWORD_DEFAULT),
];

// -------------------------------------------------
// 6) Cria sessão de Checkout na Stripe
//     -> METADATA compatível com stripe_webhook.php
// -------------------------------------------------
try {
    // Se o usuário não preencheu "nome da loja", usa o próprio nome como fallback
    $tenantNome = $shopName !== '' ? $shopName : $name;

    $session = \Stripe\Checkout\Session::create([
        'mode'                 => 'subscription',   // plano recorrente
        'payment_method_types' => ['card'],

        'line_items' => [[
            'price'    => $plan['stripe_price_id'], // ID do preço da Stripe
            'quantity' => 1,
        ]],

        'success_url' => $successUrl,
        'cancel_url'  => $cancelUrl,

        // e-mail do comprador (Stripe cria o "Customer" com isso)
        'customer_email' => $email,

        // ajuda a ligar a sessão ao seu sistema
        'client_reference_id' => 'v10-plan-' . $plan['id'] . '-' . $email,

        // *** METADATA QUE O WEBHOOK ESPERA ***
        'metadata' => [
            // campos usados no stripe_webhook.php
            'plan_id'        => (string)$plan['id'],
            'plan_code'      => (string)($plan['code'] ?? $planCode),
            'plan_name'      => (string)($plan['name'] ?? ''),
            'tenant_nome'    => $tenantNome,

            // >>> NOVO: nome da loja (tabela shops)
            'shop_name'      => $shopName,

            'admin_nome'     => $name,
            'admin_email'    => $email,
            'admin_telefone' => $phone,
            'admin_senha'    => $passwordRaw, // webhook faz o hash

            // se quiser manter extras pra debug:
            'v10_plan_id'    => (string)$plan['id'],
            'v10_source'     => 'home.php_modal',
        ],
    ]);

    // Redireciona para a Stripe
    header('Location: ' . $session->url);
    exit;

} catch (\Throwable $e) {
    stripe_checkout_error(
        'Erro ao iniciar o pagamento: ' . $e->getMessage(),
        500
    );
}
