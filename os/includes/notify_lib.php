<?php
// includes/notify_lib.php
declare(strict_types=1);

require_once __DIR__ . '/mysqli.php';

function notif_table_exists(mysqli $conn): bool {
    $r = $conn->query("SHOW TABLES LIKE 'notifications'");
    return ($r && $r->num_rows > 0);
}

function notif_has_col(mysqli $conn, string $col): bool {
    static $cache = null; // cache por request
    if ($cache === null) {
        $cache = [];
        $rs = $conn->query("SHOW COLUMNS FROM notifications");
        while ($c = $rs->fetch_assoc()) {
            $cache[strtolower($c['Field'])] = true;
        }
    }
    return isset($cache[strtolower($col)]);
}

/**
 * Cria notificação e retorna ID (ou null se tabela não existir).
 */
function notif_create(
    mysqli $conn,
    int $tenant_id,
    ?int $shop_id,
    ?int $user_id,
    string $type,
    string $title,
    string $body = '',
    ?string $link_url = null,
    array $meta = []
): ?int {
    if (!notif_table_exists($conn)) return null;

    $cols = [];
    $vals = [];
    $types = '';

    // colunas base (se existirem)
    if (notif_has_col($conn,'tenant_id')) { $cols[]='tenant_id'; $vals[]=$tenant_id; $types.='i'; }
    if (notif_has_col($conn,'shop_id'))   { $cols[]='shop_id';   $vals[]=$shop_id;   $types.='i'; }
    if (notif_has_col($conn,'user_id'))   { $cols[]='user_id';   $vals[]=$user_id;   $types.='i'; }

    if (notif_has_col($conn,'type'))   { $cols[]='type';   $vals[]=$type;   $types.='s'; }
    if (notif_has_col($conn,'title'))  { $cols[]='title';  $vals[]=$title;  $types.='s'; }
    if (notif_has_col($conn,'body'))   { $cols[]='body';   $vals[]=$body;   $types.='s'; }
    if (notif_has_col($conn,'link_url')) { $cols[]='link_url'; $vals[]=$link_url; $types.='s'; }

    // is_read default 0
    if (notif_has_col($conn,'is_read')) { $cols[]='is_read'; $vals[]=0; $types.='i'; }

    // meta_json opcional
    if (!empty($meta) && notif_has_col($conn,'meta_json')) {
        $cols[]='meta_json';
        $vals[]=json_encode($meta, JSON_UNESCAPED_UNICODE);
        $types.='s';
    }

    // created_at opcional (NOW() direto)
    $useNow = notif_has_col($conn,'created_at');

    $placeholders = implode(',', array_fill(0, count($cols), '?'));
    $colList = implode(',', $cols);

    $sql = "INSERT INTO notifications ($colList" . ($useNow ? ",created_at" : "") . ")
            VALUES ($placeholders" . ($useNow ? ",NOW()" : "") . ")";

    $stmt = $conn->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$vals);
    $stmt->execute();

    return $stmt->insert_id ?: null;
}
