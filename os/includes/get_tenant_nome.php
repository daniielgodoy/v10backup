<?php
// includes/get_tenant_nome.php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

header('Content-Type: application/json; charset=utf-8');

try {
    init_session();
    $user_id   = require_auth();
    $tenant_id = require_tenant();

    // tenta pegar da sessão primeiro (mais rápido)
    $nome = $_SESSION['tenant_nome'] ?? '';

    if ($nome === '') {
        // busca no banco se não tiver em sessão
        $stmt = $conn->prepare("SELECT nome FROM tenants WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $tenant_id);
        $stmt->execute();
        $stmt->bind_result($nomeDB);
        if ($stmt->fetch() && $nomeDB) {
            $nome = $nomeDB;
            $_SESSION['tenant_nome'] = $nome; // cache
        }
        $stmt->close();
    }

    if ($nome === '') {
        $nome = 'Tenant #' . (int)$tenant_id;
    }

    echo json_encode([
        'ok'   => true,
        'nome' => $nome,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
