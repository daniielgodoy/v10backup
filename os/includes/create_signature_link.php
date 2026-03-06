<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

// garante timezone do MySQL alinhado ao Brasil
$conn->query("SET time_zone = '-03:00'");
date_default_timezone_set('America/Sao_Paulo');

if (function_exists('init_session')) {
    init_session();
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}

header('Content-Type: application/json; charset=utf-8');

try {
    $tenant_id = require_tenant();
    $shop_id   = current_shop_id(); // pode ser null

    $os_id = (int)($_POST['os_id'] ?? 0);
    $tipo  = (($_POST['tipo'] ?? 'os') === 'garantia') ? 'garantia' : 'os';

    if ($os_id <= 0) {
        echo json_encode(['ok'=>false,'error'=>'OS inválida.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Confere se OS pertence ao tenant/loja atual (seguro)
    $sql = "SELECT id FROM ordens_servico WHERE id = ? AND tenant_id = ?";
    $types = "ii";
    $params = [$os_id, $tenant_id];

    if ($shop_id !== null) {
        $sql .= " AND shop_id = ?";
        $types .= "i";
        $params[] = $shop_id;
    }

    $st = $conn->prepare($sql);
    $st->bind_param($types, ...$params);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$r) {
        echo json_encode(['ok'=>false,'error'=>'OS não encontrada nesta loja.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $token = bin2hex(random_bytes(24));

    // expiração GERADA PELO MYSQL (elimina bug de timezone)
    $ins = $conn->prepare("
        INSERT INTO os_signature_links
            (tenant_id, shop_id, os_id, tipo, token, expires_at)
        VALUES
            (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 2 HOUR))
    ");

    // bind de NULL corretamente
    $shopVal = ($shop_id !== null) ? (int)$shop_id : null;

    // para permitir NULL no bind_param com mysqli, usamos variável separada
    $ins->bind_param("iiiss", $tenant_id, $shopVal, $os_id, $tipo, $token);
    $ins->execute();
    $ins->close();

    // pega expires_at real do registro recém criado
    $ex = $conn->prepare("
        SELECT expires_at
          FROM os_signature_links
         WHERE token = ?
         LIMIT 1
    ");
    $ex->bind_param("s", $token);
    $ex->execute();
    $rowEx = $ex->get_result()->fetch_assoc();
    $ex->close();

    $expires = $rowEx['expires_at'] ?? null;

    // URL pública
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $publicBase = preg_replace('~/includes$~', '', $basePath);

    $url = $scheme . '://' . $host . $publicBase . '/assinar_publico.php?token=' . urlencode($token);

    echo json_encode([
        'ok' => true,
        'url' => $url,
        'token' => $token,
        'expires_at' => $expires
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Erro ao gerar link.'], JSON_UNESCAPED_UNICODE);
}
