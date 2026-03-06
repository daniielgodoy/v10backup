<?php
// includes/atualizar_cards.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

ini_set('display_errors', '0');

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

date_default_timezone_set('America/Sao_Paulo');
$conn->query("SET time_zone = '-03:00'");

if (function_exists('init_session')) {
    init_session();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* ============================================================
   fetch_assoc compatível
   ============================================================ */
function stmt_fetch_assoc(mysqli_stmt $stmt): array {
    if (method_exists($stmt, 'get_result')) {
        $r = $stmt->get_result();
        return $r ? ($r->fetch_assoc() ?: []) : [];
    }
    $meta = $stmt->result_metadata();
    if (!$meta) return [];
    $fields = $meta->fetch_fields();
    $row = [];
    $bind = [];
    foreach ($fields as $f) {
        $row[$f->name] = null;
        $bind[] = &$row[$f->name];
    }
    $stmt->bind_result(...$bind);
    return $stmt->fetch() ? $row : [];
}

try {
    /* ============================================================
       Contexto
       ============================================================ */
    $tenant_id = require_tenant();
    $shop_id   = function_exists('current_shop_id') ? (int)current_shop_id() : 0;
    $user_id   = (int)($_SESSION['user_id'] ?? 0);

    if ($user_id <= 0) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Sessão expirada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /* ============================================================
       UI PREF — cards somente hoje?
       ============================================================ */
    $onlyToday = false;

    $qPref = $conn->prepare("
        SELECT COALESCE(sidebar_only_today,0)
        FROM shop_ui_prefs
        WHERE tenant_id = ?
          AND shop_id   = ?
        LIMIT 1
    ");
    $qPref->bind_param('ii', $tenant_id, $shop_id);
    $qPref->execute();
    $qPref->bind_result($flag);
    if ($qPref->fetch()) {
        $onlyToday = ((int)$flag === 1);
    }
    $qPref->close();

    /* ============================================================
       Datas (se necessário)
       ============================================================ */
    $start = (new DateTime('today'))->format('Y-m-d');
    $end   = (new DateTime('tomorrow'))->format('Y-m-d');

    /* ============================================================
       WHERE base (tenant + shop)
       ============================================================ */
    $where    = "tenant_id = ?";
    $types    = "i";
    $params   = [$tenant_id];

    if ($shop_id > 0) {
        $where  .= " AND shop_id = ?";
        $types  .= "i";
        $params[] = $shop_id;
    }

    if ($onlyToday) {
        $where  .= " AND data_entrada >= ? AND data_entrada < ?";
        $types  .= "ss";
        $params[] = $start;
        $params[] = $end;
    }

    /* ============================================================
       Normalização de status
       ============================================================ */
    $st_raw   = "TRIM(LOWER(COALESCE(`status`,'')))";
    $st_clean = "REPLACE(REPLACE(REPLACE($st_raw, '\r',' '), '\n',' '), '\t',' ')";
    $st_us    = "REPLACE(REPLACE(REPLACE($st_clean,'  ',' '),'  ',' '),' ','_')";

    /* ============================================================
       SQL FINAL (CORRETO)
       ============================================================ */
    $sql = "
        SELECT
            SUM(CASE
                WHEN ($st_us = 'pendente' OR $st_clean LIKE 'pendente%')
                THEN 1 ELSE 0 END) AS pendente,

            SUM(CASE
                WHEN (
                    $st_us = 'em_andamento'
                    OR $st_clean LIKE 'em andamento%'
                    OR $st_clean LIKE 'andamento%'
                    OR $st_us LIKE 'em_andamento%'
                )
                THEN 1 ELSE 0 END) AS andamento,

            SUM(CASE
                WHEN (
                    $st_us = 'aguardando_retirada'
                    OR $st_clean LIKE 'aguardando retirada%'
                    OR $st_us LIKE 'aguardando_retirada%'
                )
                THEN 1 ELSE 0 END) AS aguardando,

            SUM(CASE
                WHEN ($st_clean LIKE 'orcamento%' OR $st_clean LIKE 'orçamento%')
                THEN 1 ELSE 0 END) AS orcamento,

            SUM(CASE
                WHEN ($st_clean LIKE 'concluido%' OR $st_clean LIKE 'concluído%')
                THEN 1 ELSE 0 END) AS concluidos
        FROM ordens_servico
        WHERE $where
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $R = stmt_fetch_assoc($stmt);
    $stmt->close();

    /* ============================================================
       Payload
       ============================================================ */
    $pendente   = (int)($R['pendente'] ?? 0);
    $andamento  = (int)($R['andamento'] ?? 0);
    $aguardando = (int)($R['aguardando'] ?? 0);
    $orcamento  = (int)($R['orcamento'] ?? 0);
    $concluidos = (int)($R['concluidos'] ?? 0);

    echo json_encode([
        'ok' => true,

        'pendente'   => $pendente,
        'andamento'  => $andamento,
        'aguardando' => $aguardando,
        'orcamento'  => $orcamento,
        'concluidos' => $concluidos,

        // compat frontend
        'pendentes'           => $pendente,
        'em_andamento'        => $andamento,
        'aguardando_retirada' => $aguardando,
        'orcamentos'          => $orcamento,
        'concluido'           => $concluidos,

        'abertos_total' => ($pendente + $andamento + $aguardando),

        'ui_prefs' => [
            'sidebar_only_today' => $onlyToday ? 1 : 0
        ],
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'     => false,
        'error'  => 'Erro ao atualizar cards.',
        'detail' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
