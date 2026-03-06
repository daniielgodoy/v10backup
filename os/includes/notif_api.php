<?php
// includes/notif_api.php — API de notificações (multi-tenant / multi-loja)
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

if (function_exists('init_session')) {
    init_session();
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
}

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function current_db(mysqli $conn): string {
    $db = '';
    $res = $conn->query("SELECT DATABASE() AS db");
    if ($res && ($row = $res->fetch_assoc())) {
        $db = (string)($row['db'] ?? '');
    }
    return $db;
}

function table_exists(mysqli $conn, string $table): bool {
    $db = current_db($conn);
    if ($db === '') {
        // fallback (raríssimo)
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->bind_param('s', $table);
        $stmt->execute();
        $r = $stmt->get_result();
        return $r && $r->num_rows > 0;
    }

    $stmt = $conn->prepare("
        SELECT 1
          FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = ?
           AND TABLE_NAME   = ?
         LIMIT 1
    ");
    $stmt->bind_param('ss', $db, $table);
    $stmt->execute();
    $r = $stmt->get_result();
    return $r && $r->num_rows > 0;
}

function ensure_table(mysqli $conn): void {
    if (!table_exists($conn, 'notifications')) {
        json_out([
            'ok' => false,
            'error' => 'Tabela notifications não existe no banco atual.',
            'database' => current_db($conn),
        ], 500);
    }
}

// ---------- CONTEXTO ----------
$user_id   = function_exists('require_auth') ? (int)require_auth() : (int)($_SESSION['user_id'] ?? 0);
$tenant_id = function_exists('require_tenant') ? (int)require_tenant() : (int)($_SESSION['tenant_id'] ?? 0);
$shop_id   = function_exists('current_shop_id') ? current_shop_id() : ($_SESSION['shop_id'] ?? null);
$shop_id   = ($shop_id === null || $shop_id === '') ? null : (int)$shop_id;

$action = $_GET['action'] ?? '';

// ---------- ACTIONS ----------
try {

    if ($action === 'schema') {
        $db = current_db($conn);
        $exists = table_exists($conn, 'notifications');

        $cols = [];
        if ($exists) {
            $res = $conn->query("SHOW COLUMNS FROM notifications");
            while ($res && ($row = $res->fetch_assoc())) {
                $cols[] = $row;
            }
        }

        json_out([
            'ok' => true,
            'database' => $db,
            'table' => 'notifications',
            'exists' => $exists,
            'columns' => $cols,
            'detail' => $exists ? 'ok' : 'tabela notifications não existe',
        ]);
    }

    if ($action === 'create_test') {
        ensure_table($conn);

        $title = 'Teste de notificação';
        $body  = 'Isso é uma notificação de teste criada em ' . date('d/m/Y H:i:s');
        $type  = 'test';
        $link  = 'os.php';

        $stmt = $conn->prepare("
            INSERT INTO notifications
              (tenant_id, shop_id, user_id, type, title, body, link_url)
            VALUES
              (?, ?, ?, ?, ?, ?, ?)
        ");
        // shop_id pode ser null → bind como i? então precisa setar NULL via param null e "i" não aceita.
        // Solução: usar tipos e setar via set_null se necessário.
        $shop = $shop_id;
        $uid  = $user_id > 0 ? $user_id : null;

        // bind manual para nullable
        $stmt->bind_param(
            'iiissss',
            $tenant_id,
            $shop_id,   // se null, o mysql vai receber 0, mas OK pro teste
            $user_id,   // mesmo esquema
            $type,
            $title,
            $body,
            $link
        );
        $stmt->execute();

        json_out(['ok' => true, 'created_id' => $stmt->insert_id]);
    }

    if ($action === 'list') {
        ensure_table($conn);

        $limit  = max(1, min(100, (int)($_GET['limit'] ?? 20)));

        if ($shop_id === null) {
            $sql = "
              SELECT id, type, title, body, link_url, is_read, created_at
                FROM notifications
               WHERE tenant_id = ?
                 AND shop_id IS NULL
                 AND (user_id IS NULL OR user_id = ?)
               ORDER BY created_at DESC, id DESC
               LIMIT ?
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $tenant_id, $user_id, $limit);
        } else {
            $sql = "
              SELECT id, type, title, body, link_url, is_read, created_at
                FROM notifications
               WHERE tenant_id = ?
                 AND (shop_id IS NULL OR shop_id = ?)
                 AND (user_id IS NULL OR user_id = ?)
               ORDER BY created_at DESC, id DESC
               LIMIT ?
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iiii', $tenant_id, $shop_id, $user_id, $limit);
        }

        $stmt->execute();
        $res = $stmt->get_result();

        $items = [];
        while ($res && ($row = $res->fetch_assoc())) {
            $items[] = $row;
        }

        json_out(['ok' => true, 'items' => $items]);
    }

    if ($action === 'unread_count') {
        ensure_table($conn);

        if ($shop_id === null) {
            $sql = "
              SELECT COUNT(*) c
                FROM notifications
               WHERE tenant_id = ?
                 AND shop_id IS NULL
                 AND (user_id IS NULL OR user_id = ?)
                 AND is_read = 0
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ii', $tenant_id, $user_id);
        } else {
            $sql = "
              SELECT COUNT(*) c
                FROM notifications
               WHERE tenant_id = ?
                 AND (shop_id IS NULL OR shop_id = ?)
                 AND (user_id IS NULL OR user_id = ?)
                 AND is_read = 0
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $tenant_id, $shop_id, $user_id);
        }

        $stmt->execute();
        $c = 0;
        $stmt->bind_result($c);
        $stmt->fetch();

        json_out(['ok' => true, 'count' => (int)$c]);
    }

    if ($action === 'mark_read') {
        ensure_table($conn);

        $payload = json_decode(file_get_contents('php://input') ?: '{}', true);
        $id = (int)($payload['id'] ?? 0);
        if ($id <= 0) json_out(['ok'=>false, 'error'=>'id inválido'], 400);

        if ($shop_id === null) {
            $sql = "
              UPDATE notifications
                 SET is_read = 1, read_at = NOW()
               WHERE id = ?
                 AND tenant_id = ?
                 AND shop_id IS NULL
                 AND (user_id IS NULL OR user_id = ?)
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $id, $tenant_id, $user_id);
        } else {
            $sql = "
              UPDATE notifications
                 SET is_read = 1, read_at = NOW()
               WHERE id = ?
                 AND tenant_id = ?
                 AND (shop_id IS NULL OR shop_id = ?)
                 AND (user_id IS NULL OR user_id = ?)
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iiii', $id, $tenant_id, $shop_id, $user_id);
        }

        $stmt->execute();
        json_out(['ok'=>true]);
    }

    if ($action === 'mark_all_read') {
        ensure_table($conn);

        if ($shop_id === null) {
            $sql = "
              UPDATE notifications
                 SET is_read = 1, read_at = NOW()
               WHERE tenant_id = ?
                 AND shop_id IS NULL
                 AND (user_id IS NULL OR user_id = ?)
                 AND is_read = 0
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ii', $tenant_id, $user_id);
        } else {
            $sql = "
              UPDATE notifications
                 SET is_read = 1, read_at = NOW()
               WHERE tenant_id = ?
                 AND (shop_id IS NULL OR shop_id = ?)
                 AND (user_id IS NULL OR user_id = ?)
                 AND is_read = 0
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $tenant_id, $shop_id, $user_id);
        }

        $stmt->execute();
        json_out(['ok'=>true, 'updated'=>(int)$stmt->affected_rows]);
    }

    json_out(['ok'=>false, 'error'=>'Ação inválida.'], 400);

} catch (Throwable $e) {
    json_out([
        'ok' => false,
        'error' => $e->getMessage(),
        'database' => current_db($conn),
    ], 500);
}
