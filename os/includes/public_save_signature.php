<?php
declare(strict_types=1);

require_once __DIR__ . '/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
date_default_timezone_set('America/Sao_Paulo');

header('Content-Type: application/json; charset=utf-8');

try {
    $token = trim((string)($_POST['token'] ?? ''));
    $data  = (string)($_POST['data'] ?? '');

    if ($token === '' || $data === '') {
        echo json_encode(['ok'=>false,'error'=>'Dados incompletos.']);
        exit;
    }

    $st = $conn->prepare("
        SELECT id, os_id, tipo, expires_at, used_at
          FROM os_signature_links
         WHERE token = ?
         LIMIT 1
    ");
    $st->bind_param("s", $token);
    $st->execute();
    $link = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$link) {
        echo json_encode(['ok'=>false,'error'=>'Token inválido.']);
        exit;
    }

    if (!empty($link['used_at'])) {
        echo json_encode(['ok'=>false,'error'=>'Link já utilizado.']);
        exit;
    }

    $now = new DateTime('now', new DateTimeZone('America/Sao_Paulo'));
    $exp = new DateTime($link['expires_at'], new DateTimeZone('America/Sao_Paulo'));
    if ($now > $exp) {
        echo json_encode(['ok'=>false,'error'=>'Link expirado.']);
        exit;
    }

    $osId = (int)$link['os_id'];
    $tipo = $link['tipo'] === 'garantia' ? 'garantia' : 'os';

    // salva base64 direto em coluna de assinatura ou em arquivo
    // >>> AJUSTE AQUI PARA SUA ESTRUTURA REAL <<<
    // Opção simples: coluna "assinatura_base64" (se existir)
    // Se você usa arquivo, aqui você faria file_put_contents e salvaria o path.

    // Tenta colunas candidatas
    $col = null;
    $cands = $tipo === 'garantia'
      ? ['assinatura_garantia_base64','assinatura_base64_garantia']
      : ['assinatura_base64','assinatura_os_base64'];

    foreach ($cands as $c) {
        $q = $conn->prepare("
          SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'ordens_servico'
             AND COLUMN_NAME = ?
           LIMIT 1
        ");
        $q->bind_param("s", $c);
        $q->execute();
        $q->store_result();
        if ($q->num_rows > 0) { $col = $c; }
        $q->close();
        if ($col) break;
    }

    if (!$col) {
        // fallback: tenta salvar no campo genérico "assinatura"
        $col = 'assinatura';
    }

    // Atualiza OS
    $sqlUp = "UPDATE ordens_servico SET {$col} = ? WHERE id = ?";
    $up = $conn->prepare($sqlUp);
    $up->bind_param("si", $data, $osId);
    $up->execute();
    $up->close();

    // Marca link como usado
    $mk = $conn->prepare("UPDATE os_signature_links SET used_at = NOW() WHERE id = ?");
    $mk->bind_param("i", $link['id']);
    $mk->execute();
    $mk->close();

    echo json_encode(['ok'=>true]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Erro interno ao salvar assinatura.']);
}
