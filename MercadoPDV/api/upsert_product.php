<?php
// C:\xampp\htdocs\MercadoPDV\api\upsert_product.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

/* =========================
   CORS básico (rede local)
   ========================= */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
header('Access-Control-Allow-Origin: *');

/* =========================
   Segurança simples por token
   ========================= */
$TOKEN = 'troque-por-um-token-forte-aqui';

/* =========================
   Método
   ========================= */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Método inválido. Use POST.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* =========================
   Token no header
   ========================= */
$auth = (string)($_SERVER['HTTP_X_AUTH_TOKEN'] ?? '');
if (!hash_equals($TOKEN, $auth)) {
    echo json_encode(['ok' => false, 'msg' => 'Não autorizado.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* =========================
   Entrada JSON
   ========================= */
$raw = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);

$barcode = trim((string)($data['barcode'] ?? ''));
$name    = trim((string)($data['name'] ?? ''));
$priceIn = trim((string)($data['price'] ?? ''));

if ($barcode === '' || $name === '' || $priceIn === '') {
    echo json_encode(['ok' => false, 'msg' => 'Informe barcode, name e price.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* =========================
   Normalização BR de preço
   ========================= */
$priceIn = str_replace(['R$', ' '], '', $priceIn);

// Se vier no formato 1.234,56 -> 1234.56
if (strpos($priceIn, ',') !== false && strpos($priceIn, '.') !== false) {
    $priceIn = str_replace('.', '', $priceIn);
}
$priceIn = str_replace(',', '.', $priceIn);

if (!is_numeric($priceIn)) {
    echo json_encode(['ok' => false, 'msg' => 'Preço inválido.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$price = (float)$priceIn;
if ($price < 0) {
    echo json_encode(['ok' => false, 'msg' => 'Preço não pode ser negativo.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* =========================
   Conexão
   ========================= */
$db = require __DIR__ . '/../config/db.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli(
    $db['host'],
    $db['user'],
    $db['password'],
    $db['database'],
    (int)$db['port']
);
$conn->set_charset('utf8mb4');

/* =========================
   INSERT (sem sobrepor)
   - se já existir barcode, avisa
   ========================= */
try {
    // 1) checa se já existe
    $check = $conn->prepare("SELECT barcode, name, price, active FROM products WHERE barcode = ? LIMIT 1");
    $check->bind_param('s', $barcode);
    $check->execute();
    $res = $check->get_result();
    $existing = $res ? $res->fetch_assoc() : null;

    if ($existing) {
        // 409 Conflict (opcional, mas ajuda no front)
        http_response_code(409);
        echo json_encode([
            'ok' => false,
            'code' => 'BARCODE_EXISTS',
            'msg' => '⚠️ Já existe um produto cadastrado com esse código de barras.',
            'existing' => [
                'barcode' => $existing['barcode'],
                'name'    => $existing['name'],
                'price'   => (float)$existing['price'],
                'active'  => (int)($existing['active'] ?? 1),
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // 2) insere (não sobrescreve)
    $sql = "INSERT INTO products (barcode, name, price, active) VALUES (?, ?, ?, 1)";
    $st = $conn->prepare($sql);
    $st->bind_param('ssd', $barcode, $name, $price);
    $st->execute();

    echo json_encode([
        'ok' => true,
        'msg' => 'Produto salvo.',
        'barcode' => $barcode,
        'name' => $name,
        'price' => $price
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    // fallback: se a tabela tiver UNIQUE/PK e bater duplicado mesmo sem check
    $msg = $e->getMessage();
    if (stripos($msg, 'Duplicate') !== false) {
        http_response_code(409);
        echo json_encode([
            'ok' => false,
            'code' => 'BARCODE_EXISTS',
            'msg' => '⚠️ Esse código de barras já está cadastrado.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    echo json_encode([
        'ok' => false,
        'msg' => 'Erro ao salvar produto.',
        'detail' => $msg
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} finally {
    $conn->close();
}
