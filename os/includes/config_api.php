<?php
/* includes/config_api.php — API da tela config.php (CORRIGIDO) */
declare(strict_types=1);

/* ============================================================
   Headers
   ============================================================ */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

/* ============================================================
   DB + Auth
   ============================================================ */
require_once __DIR__ . '/mysqli.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* Auth guard (multi-tenant) */
if (file_exists(__DIR__ . '/auth_guard.php')) {
    require_once __DIR__ . '/auth_guard.php';
    if (function_exists('init_session')) {
        init_session();
    }
}

/* Resolve usuário */
if (function_exists('require_auth')) {
    $user_id = (int) require_auth();
} else {
    $user_id = (int) ($_SESSION['user_id'] ?? 1);
}

/* Resolve tenant */
if (function_exists('require_tenant')) {
    $tenant_id = (int) require_tenant();
} else {
    $tenant_id = (int) ($_SESSION['tenant_id'] ?? 1);
}

/* Resolve shop (0 = sem loja, escopo global do tenant) */
if (function_exists('current_shop_id')) {
    $shop_raw = current_shop_id(); // pode ser null
    $shop_id  = ($shop_raw === null) ? 0 : (int)$shop_raw;
} else {
    $shop_id = (int) ($_SESSION['shop_id'] ?? 0);
}

/* ============================================================
   Constantes locais
   ============================================================ */
$WA_BASE_DEFAULT = 'http://127.0.0.1:3001';

/* ============================================================
   Helpers gerais
   ============================================================ */
function jok(array $arr = []): never {
    if (!array_key_exists('success', $arr)) {
        $arr['success'] = true;
    }
    echo json_encode(['ok' => true] + $arr, JSON_UNESCAPED_UNICODE);
    exit;
}

function jerr(string $msg, int $code = 400): never {
    http_response_code($code);
    echo json_encode([
        'ok'      => false,
        'success' => false,
        'error'   => $msg,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function body_json(): array {
    $raw = file_get_contents('php://input');
    $j   = $raw ? json_decode($raw, true) : [];
    return is_array($j) ? $j : [];
}

function to_bool01($v): int {
    if (is_bool($v)) return $v ? 1 : 0;
    $s = is_string($v) ? strtolower(trim($v)) : $v;
    if ($s === 1 || $s === '1') return 1;
    if ($s === 0 || $s === '0') return 0;
    if (in_array($s, ['true','on','yes','sim'], true)) return 1;
    if (in_array($s, ['false','off','no','nao','não'], true)) return 0;
    return $v ? 1 : 0;
}

/* checagem simples de coluna (para compat com bases antigas) */
function table_has_col(mysqli $conn, string $table, string $col): bool {
    static $cache = [];
    $k = $table . '|' . $col;
    if (isset($cache[$k])) return $cache[$k];

    $q = $conn->prepare("
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = ?
           AND COLUMN_NAME  = ?
         LIMIT 1
    ");
    $q->bind_param('ss', $table, $col);
    $q->execute();
    $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();

    return $cache[$k] = $ok;
}

/* Upload seguro de imagem (avatar/logo) */
function safe_image_upload(array $file, string $destDir, string $basenameNoExt, int $maxBytes = 4_000_000): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro no upload.');
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Arquivo muito grande.');
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
        throw new RuntimeException('Formato inválido (use PNG/JPG/WebP).');
    }

    $info = @getimagesize((string)$file['tmp_name']);
    if (!$info) {
        throw new RuntimeException('Arquivo não é uma imagem válida.');
    }

    if (!is_dir($destDir)) {
        mkdir($destDir, 0777, true);
    }

    $finalExt  = ($ext === 'jpeg') ? 'jpg' : $ext;
    $finalName = $basenameNoExt . '.' . $finalExt;
    $destPath  = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $finalName;

    /* remove versões antigas */
    foreach (glob(rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $basenameNoExt . '*') as $old) {
        @unlink($old);
    }

    if (!move_uploaded_file((string)$file['tmp_name'], $destPath)) {
        throw new RuntimeException('Falha ao salvar imagem.');
    }

    return [
        'ext'  => $finalExt,
        'path' => $destPath,
    ];
}

/* ============================================================
   Infra: tabelas por loja/tenant
   ============================================================ */

/* shop_ui_prefs */
function ensure_shop_ui_prefs(mysqli $conn): void {
    $conn->query("
        CREATE TABLE IF NOT EXISTS `shop_ui_prefs` (
          `tenant_id` INT NOT NULL,
          `shop_id`   INT NOT NULL,
          `sidebar_only_today` TINYINT(1) NOT NULL DEFAULT 0,
          `enable_tech_signature` TINYINT(1) NOT NULL DEFAULT 0,
          `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`tenant_id`,`shop_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    if (!table_has_col($conn, 'shop_ui_prefs', 'enable_tech_signature')) {
        $conn->query("ALTER TABLE `shop_ui_prefs` ADD COLUMN `enable_tech_signature` TINYINT(1) NOT NULL DEFAULT 0");
    }
}

function ensure_shop_ui_row(mysqli $conn, int $tenant_id, int $shop_id): void {
    ensure_shop_ui_prefs($conn);
    $q = $conn->prepare("SELECT 1 FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->store_result();
    $exists = $q->num_rows > 0;
    $q->close();

    if ($exists) return;

    $st = $conn->prepare("INSERT INTO shop_ui_prefs (tenant_id, shop_id, sidebar_only_today, enable_tech_signature) VALUES (?,?,0,0)");
    $st->bind_param('ii', $tenant_id, $shop_id);
    $st->execute();
    $st->close();
}

/* shop_msg_templates */
function ensure_shop_msg_templates(mysqli $conn): void {
    $conn->query("
        CREATE TABLE IF NOT EXISTS `shop_msg_templates` (
          `tenant_id` INT NOT NULL,
          `shop_id`   INT NOT NULL,
          `pendente`            TEXT NULL,
          `em_andamento`        TEXT NULL,
          `orcamento`           TEXT NULL,
          `aguardando_retirada` TEXT NULL,
          `concluido`           TEXT NULL,
          `notify_auto` TINYINT(1) NOT NULL DEFAULT 1,
          `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`tenant_id`,`shop_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

/* shop_warranty_terms */
function ensure_shop_warranty_terms(mysqli $conn): void {
    $conn->query("
        CREATE TABLE IF NOT EXISTS `shop_warranty_terms` (
          `tenant_id`       INT NOT NULL,
          `shop_id`         INT NOT NULL,
          `enabled`         TINYINT(1) NOT NULL DEFAULT 1,
          `ask_on_complete` TINYINT(1) NOT NULL DEFAULT 1,
          `dias`            INT NOT NULL DEFAULT 90,
          `body`            TEXT NULL,
          `updated_at`      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`tenant_id`,`shop_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function ensure_shop_warranty_row(mysqli $conn, int $tenant_id, int $shop_id): void {
    ensure_shop_warranty_terms($conn);
    $q = $conn->prepare("SELECT 1 FROM shop_warranty_terms WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->store_result();
    $exists = $q->num_rows > 0;
    $q->close();

    if ($exists) return;

    $default = "TERMO DE GARANTIA\n";
    $dias = 90; $enabled = 1; $ask = 1;

    $st = $conn->prepare("INSERT INTO shop_warranty_terms (tenant_id, shop_id, enabled, ask_on_complete, dias, body) VALUES (?,?,?,?,?,?)");
    $st->bind_param('iiiiis', $tenant_id, $shop_id, $enabled, $ask, $dias, $default);
    $st->execute();
    $st->close();
}

function ensure_shop_msg_row(mysqli $conn, int $tenant_id, int $shop_id): void {
    ensure_shop_msg_templates($conn);
    $q = $conn->prepare("SELECT 1 FROM shop_msg_templates WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->store_result();
    $exists = $q->num_rows > 0;
    $q->close();

    if (!$exists) {
        $st = $conn->prepare("INSERT INTO shop_msg_templates (tenant_id, shop_id) VALUES (?,?)");
        $st->bind_param('ii', $tenant_id, $shop_id);
        $st->execute();
        $st->close();
    }
}

/* shop_print_prefs */
function ensure_shop_print_prefs(mysqli $conn): void {
    $conn->query("
        CREATE TABLE IF NOT EXISTS `shop_print_prefs` (
          `tenant_id` INT NOT NULL,
          `shop_id`   INT NOT NULL,
          `print_type`    VARCHAR(24) NOT NULL DEFAULT 'A4',
          `print_type_warranty` VARCHAR(24) NOT NULL DEFAULT 'A4',
          `per_page`      INT NULL,
          `per2_layout`   VARCHAR(1) NULL,
          `auto_print`    TINYINT(1) NOT NULL DEFAULT 0,
          `auto_save_pdf` TINYINT(1) NOT NULL DEFAULT 0,
          `print_logo_url` VARCHAR(255) NULL,
          `print_address` VARCHAR(255) NULL,
          `print_phone` VARCHAR(50) NULL,
          `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`tenant_id`,`shop_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $cols = [
        'print_type'    => "ALTER TABLE `shop_print_prefs` ADD COLUMN `print_type` VARCHAR(24) NOT NULL DEFAULT 'A4'",
        'print_type_warranty' => "ALTER TABLE `shop_print_prefs` ADD COLUMN `print_type_warranty` VARCHAR(24) NOT NULL DEFAULT 'A4'",
        'per_page'      => "ALTER TABLE `shop_print_prefs` ADD COLUMN `per_page` INT NULL",
        'per2_layout'   => "ALTER TABLE `shop_print_prefs` ADD COLUMN `per2_layout` VARCHAR(1) NULL",
        'auto_print'    => "ALTER TABLE `shop_print_prefs` ADD COLUMN `auto_print` TINYINT(1) NOT NULL DEFAULT 0",
        'auto_save_pdf' => "ALTER TABLE `shop_print_prefs` ADD COLUMN `auto_save_pdf` TINYINT(1) NOT NULL DEFAULT 0",
        'print_logo_url'=> "ALTER TABLE `shop_print_prefs` ADD COLUMN `print_logo_url` VARCHAR(255) NULL",
        'print_address' => "ALTER TABLE `shop_print_prefs` ADD COLUMN `print_address` VARCHAR(255) NULL",
        'print_phone'   => "ALTER TABLE `shop_print_prefs` ADD COLUMN `print_phone` VARCHAR(50) NULL",
        'updated_at'    => "ALTER TABLE `shop_print_prefs` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ];
    foreach ($cols as $c => $sql) {
        if (!table_has_col($conn, 'shop_print_prefs', $c)) {
            $conn->query($sql);
        }
    }
}

function ensure_shop_print_row(mysqli $conn, int $tenant_id, int $shop_id): void {
    ensure_shop_print_prefs($conn);
    $q = $conn->prepare("SELECT 1 FROM shop_print_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->store_result();
    $exists = $q->num_rows > 0;
    $q->close();

    if (!$exists) {
        $st = $conn->prepare("INSERT INTO shop_print_prefs (tenant_id, shop_id, print_type, print_type_warranty, per_page, per2_layout) VALUES (?,?, 'A4', 'A4', 1, 'H')");
        $st->bind_param('ii', $tenant_id, $shop_id);
        $st->execute();
        $st->close();
    }
}

/* servicos_padrao */
function ensure_servicos_padrao(mysqli $conn): void {
    $conn->query("
        CREATE TABLE IF NOT EXISTS `servicos_padrao` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `tenant_id` INT NOT NULL,
          `shop_id`   INT NOT NULL,
          `nome` VARCHAR(160) NOT NULL,
          `ativo` TINYINT(1) NOT NULL DEFAULT 1,
          `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `u_tenant_shop_nome` (`tenant_id`,`shop_id`,`nome`),
          KEY `idx_tenant_shop_ativo` (`tenant_id`,`shop_id`,`ativo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    if (!table_has_col($conn, 'servicos_padrao', 'ativo')) {
        $conn->query("ALTER TABLE `servicos_padrao` ADD COLUMN `ativo` TINYINT(1) NOT NULL DEFAULT 1");
    }
}

/* wa_devices */
function ensure_wa_devices(mysqli $conn): void {
    $conn->query("
        CREATE TABLE IF NOT EXISTS `wa_devices` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `tenant_id` INT NOT NULL,
          `shop_id`   INT NOT NULL,
          `device_key` VARCHAR(128) NOT NULL,
          `base_url`   VARCHAR(255) NULL,
          `active`     TINYINT(1) NOT NULL DEFAULT 1,
          `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `u_tenant_shop_key` (`tenant_id`,`shop_id`,`device_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function ensure_default_device(mysqli $conn, int $tenant_id, int $shop_id, string $baseDefault): array {
    ensure_wa_devices($conn);
    $q = $conn->prepare("SELECT device_key, COALESCE(base_url,'') as base_url, active FROM wa_devices WHERE tenant_id=? AND shop_id=? AND active=1 ORDER BY id ASC LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $r = $q->get_result()->fetch_assoc() ?: null;
    $q->close();

    if ($r) {
        return ['device_key' => $r['device_key'], 'base_url' => $r['base_url'] ?: $baseDefault, 'active' => (int)$r['active']];
    }

    $defaultKey = "e{$tenant_id}-l{$shop_id}";
    $st = $conn->prepare("INSERT IGNORE INTO wa_devices (tenant_id, shop_id, device_key, base_url, active) VALUES (?,?,?,?,1)");
    $st->bind_param('iiss', $tenant_id, $shop_id, $defaultKey, $baseDefault);
    $st->execute();
    $st->close();

    return ['device_key' => $defaultKey, 'base_url' => $baseDefault, 'active' => 1];
}

/* ============================================================
   HTTP helpers
   ============================================================ */
function http_get_json_scoped(string $base, ?string $deviceKey, string $path, int $timeout = 6): ?array {
    $url = rtrim($base, '/') . $path;
    if ($deviceKey) $url .= (strpos($url, '?') === false ? '?' : '&') . 'device=' . rawurlencode($deviceKey);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 2]);
        $out = curl_exec($ch);
        $err = curl_errno($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err || $out === false || $code >= 400) return null;
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => $timeout, 'ignore_errors' => true]]);
        $out = @file_get_contents($url, false, $ctx);
        if ($out === false) return null;
    }
    return json_decode($out, true) ?: null;
}

function http_post_json_scoped(string $base, ?string $deviceKey, string $path, array $payload = [], int $timeout = 8): ?array {
    $url = rtrim($base, '/') . $path;
    if ($deviceKey) $url .= (strpos($url, '?') === false ? '?' : '&') . 'device=' . rawurlencode($deviceKey);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 2
        ]);
        $out = curl_exec($ch);
        $err = curl_errno($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err || $out === false || $code >= 400) return null;
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST', 'header' => "Content-Type: application/json\r\n",
            'content' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'timeout' => $timeout, 'ignore_errors' => true
        ]]);
        $out = @file_get_contents($url, false, $ctx);
        if ($out === false) return null;
    }
    return json_decode($out, true) ?: null;
}

/* ============================================================
   ACTION ROUTER
   ============================================================ */
$action = $_GET['action'] ?? '';

if ($action === 'get_all') {
    $q = $conn->prepare("SELECT id,email,telefone,nome,handle,avatar_url, COALESCE(notify_email,1),COALESCE(notify_push,0),COALESCE(notify_sms,0), COALESCE(tema,'auto'),COALESCE(idioma,'pt-BR'),COALESCE(moeda,'BRL') FROM login WHERE id = ? LIMIT 1");
    $q->bind_param('i', $user_id);
    $q->execute();
    $q->bind_result($uid,$email,$tel,$nome,$handle,$avatar,$n_email,$n_push,$n_sms,$tema,$idioma,$moeda);
    $q->fetch();
    $q->close();

    $user = ['id' => $uid ?? $user_id, 'email' => $email ?? '', 'telefone' => $tel ?? '', 'nome' => $nome ?? '', 'handle' => $handle ?? '', 'avatar_url'=> $avatar ?: null];
    $prefs_user = ['tema' => $tema ?? 'auto', 'idioma' => $idioma ?? 'pt-BR', 'moeda' => $moeda ?? 'BRL', 'notify_email' => (int)($n_email ?? 1), 'notify_push' => (int)($n_push ?? 0), 'notify_sms' => (int)($n_sms ?? 0)];

    ensure_shop_msg_row($conn, $tenant_id, $shop_id);
    $tq = $conn->prepare("SELECT COALESCE(pendente,''), COALESCE(em_andamento,''), COALESCE(orcamento,''), COALESCE(aguardando_retirada,''), COALESCE(concluido,''), COALESCE(notify_auto,1) FROM shop_msg_templates WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $tq->bind_param('ii', $tenant_id, $shop_id);
    $tq->execute();
    $tq->bind_result($p,$e,$o,$ar,$c,$na);
    $tq->fetch();
    $tq->close();
    $msg_templates = ['pendente' => $p ?? '', 'em_andamento' => $e ?? '', 'orcamento' => $o ?? '', 'aguardando_retirada' => $ar ?? '', 'concluido' => $c ?? ''];
    $notify_auto = (int)($na ?? 1);

    ensure_shop_warranty_row($conn, $tenant_id, $shop_id);
    $wq = $conn->prepare("SELECT COALESCE(enabled,1), COALESCE(ask_on_complete,1), COALESCE(dias,90) FROM shop_warranty_terms WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $wq->bind_param('ii', $tenant_id, $shop_id);
    $wq->execute();
    $wq->bind_result($w_enabled, $w_ask, $w_dias);
    $wq->fetch();
    $wq->close();
    $warranty = ['enabled' => (int)($w_enabled ?? 1), 'ask_on_complete' => (int)($w_ask ?? 1), 'dias' => (int)($w_dias ?? 90)];

    ensure_shop_print_row($conn, $tenant_id, $shop_id);
    $pq = $conn->prepare("SELECT print_type, print_type_warranty, COALESCE(per_page,1), COALESCE(per2_layout,'H'), COALESCE(auto_print,0), COALESCE(auto_save_pdf,0), COALESCE(print_logo_url,NULL), print_address, print_phone FROM shop_print_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $pq->bind_param('ii', $tenant_id, $shop_id);
    $pq->execute();
    $pq->bind_result($pt,$ptw,$pp,$l2,$ap,$as,$logoUrl,$dbAddr,$dbPhone);
    $pq->fetch();
    $pq->close();

    $pp = (int)$pp; if (!in_array($pp, [1,2,4], true)) $pp = 1;
    $layout2 = strtoupper((string)$l2 ?: 'H'); if (!in_array($layout2, ['H','V'], true)) $layout2 = 'H';
    if ($pp !== 2) $layout2 = 'H';

    $_SESSION['__mock_sessions'] = $_SESSION['__mock_sessions'] ?? [['id' => 1, 'device' => 'Chrome Windows', 'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', 'last_seen' => date('Y-m-d H:i')]];
    $_SESSION['__mock_pay'] = $_SESSION['__mock_pay'] ?? [];
    $_SESSION['__mock_plan'] = $_SESSION['__mock_plan'] ?? ['name' => 'Free', 'renova_em' => '—'];
    $_SESSION['__mock_invoices'] = $_SESSION['__mock_invoices'] ?? [];

    $dev = ensure_default_device($conn, $tenant_id, $shop_id, $WA_BASE_DEFAULT);
    
    ensure_shop_ui_row($conn, $tenant_id, $shop_id);
    $uq = $conn->prepare("SELECT COALESCE(sidebar_only_today,0), COALESCE(enable_tech_signature,0) FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $uq->bind_param('ii', $tenant_id, $shop_id);
    $uq->execute();
    $uq->bind_result($sidebarOnlyToday, $enableTechSig);
    $uq->fetch();
    $uq->close();

    jok([
        'user' => $user, 'prefs' => $prefs_user + ['notify_auto' => $notify_auto],
        'msg_templates' => $msg_templates,
        'print_prefs' => ['print_type' => $pt ?: 'A4', 'print_type_warranty' => $ptw ?: 'A4', 'per_page' => $pp, 'layout_2' => $layout2, 'auto_print' => (int)$ap, 'auto_save_pdf' => (int)$as, 'print_logo_url'=> $logoUrl ?: null, 'print_address' => $dbAddr ?? '', 'print_phone' => $dbPhone ?? ''],
        'warranty' => $warranty, 'ui_prefs' => ['sidebar_only_today' => (int)($sidebarOnlyToday ?? 0), 'enable_tech_signature' => (int)($enableTechSig ?? 0)],
        'sessions' => $_SESSION['__mock_sessions'], 'pay_methods' => $_SESSION['__mock_pay'], 'plan' => $_SESSION['__mock_plan'], 'invoices' => $_SESSION['__mock_invoices'],
        'context' => ['tenant_id' => $tenant_id, 'shop_id' => $shop_id, 'device_key_default' => $dev['device_key']],
    ]);
}

if ($action === 'change_password') {
    $b = body_json();
    $atual = (string)($b['atual'] ?? ''); $nova = (string)($b['nova'] ?? '');
    if (strlen($nova) < 6) jerr('Nova senha deve ter pelo menos 6 caracteres.');
    $q = $conn->prepare("SELECT password_hash FROM login WHERE id=?");
    $q->bind_param('i', $user_id);
    $q->execute();
    $res = $q->get_result(); $row = $res->fetch_assoc() ?: null;
    $q->close();
    if (!$row || !password_verify($atual, $row['password_hash'] ?? '')) jerr('Senha atual incorreta.');
    $newHash = password_hash($nova, PASSWORD_BCRYPT);
    $st = $conn->prepare("UPDATE login SET password_hash=? WHERE id=?");
    $st->bind_param('si', $newHash, $user_id);
    $st->execute(); $st->close();
    jok();
}

if ($action === 'update_contacts') {
    $b = body_json();
    $st = $conn->prepare("UPDATE login SET email=?, telefone=? WHERE id=?");
    $st->bind_param('ssi', (string)($b['email']??''), (string)($b['telefone']??''), $user_id);
    $st->execute(); $st->close();
    jok();
}

if ($action === 'update_profile') {
    $b = body_json();
    $handle = (string)($b['handle'] ?? '');
    if ($handle && !preg_match('~^[a-z0-9][a-z0-9\-_.]{2,30}$~i', $handle)) jerr('Handle inválido.');
    $st = $conn->prepare("UPDATE login SET nome=?, handle=? WHERE id=?");
    $st->bind_param('ssi', (string)($b['nome']??''), $handle, $user_id);
    $st->execute(); $st->close();
    jok();
}

if ($action === 'upload_avatar') {
    if (!isset($_FILES['file'])) jerr('Envie uma imagem.', 400);
    try {
        $saved = safe_image_upload($_FILES['file'], __DIR__ . '/../uploads/avatars', "u{$user_id}");
        $url = "uploads/avatars/u{$user_id}." . $saved['ext'];
        $st = $conn->prepare("UPDATE login SET avatar_url=? WHERE id=?");
        $st->bind_param('si', $url, $user_id);
        $st->execute(); $st->close();
        jok(['url' => $url]);
    } catch (Throwable $e) { jerr($e->getMessage(), 400); }
}

if ($action === 'set_notify_auto') {
    $b = body_json();
    ensure_shop_msg_row($conn, $tenant_id, $shop_id);
    $st = $conn->prepare("UPDATE shop_msg_templates SET notify_auto=? WHERE tenant_id=? AND shop_id=?");
    $enabled = to_bool01($b['enabled'] ?? 1);
    $st->bind_param('iii', $enabled, $tenant_id, $shop_id);
    $st->execute(); $st->close();
    jok(['notify_auto' => $enabled]);
}

if ($action === 'get_msg_templates') {
    ensure_shop_msg_row($conn, $tenant_id, $shop_id);
    $q = $conn->prepare("SELECT COALESCE(pendente,''), COALESCE(em_andamento,''), COALESCE(orcamento,''), COALESCE(aguardando_retirada,''), COALESCE(concluido,''), COALESCE(notify_auto,1) FROM shop_msg_templates WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($p,$e,$o,$ar,$c,$na);
    $q->fetch(); $q->close();
    jok(['templates' => ['pendente' => $p??'', 'em_andamento' => $e??'', 'orcamento' => $o??'', 'aguardando_retirada' => $ar??'', 'concluido' => $c??''], 'notify_auto' => (int)($na??1)]);
}

if ($action === 'set_msg_templates') {
    $b = body_json();
    ensure_shop_msg_row($conn, $tenant_id, $shop_id);
    $st = $conn->prepare("UPDATE shop_msg_templates SET pendente=?, em_andamento=?, orcamento=?, aguardando_retirada=?, concluido=?, updated_at=NOW() WHERE tenant_id=? AND shop_id=?");
    $st->bind_param('sssssii', (string)($b['pendente']??''), (string)($b['em_andamento']??''), (string)($b['orcamento']??''), (string)($b['aguardando_retirada']??''), (string)($b['concluido']??''), $tenant_id, $shop_id);
    $st->execute(); $st->close();
    jok();
}

if ($action === 'get_warranty_term') {
    ensure_shop_warranty_row($conn, $tenant_id, $shop_id);
    $q = $conn->prepare("SELECT COALESCE(enabled,1), COALESCE(ask_on_complete,1), COALESCE(dias,90) FROM shop_warranty_terms WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($en,$ask,$dias);
    $q->fetch(); $q->close();
    jok(['enabled' => (int)($en??1), 'ask_on_complete' => (int)($ask??1), 'dias' => (int)($dias??90)]);
}

if ($action === 'set_warranty_term') {
    $b = body_json();
    ensure_shop_warranty_row($conn, $tenant_id, $shop_id);
    $st = $conn->prepare("UPDATE shop_warranty_terms SET enabled = ?, ask_on_complete = ?, dias = ?, updated_at = NOW() WHERE tenant_id = ? AND shop_id = ?");
    $enabled = to_bool01($b['enabled']??1); $ask = to_bool01($b['ask_on_complete']??1); $dias = max(0, (int)($b['dias']??90));
    $st->bind_param('iiiii', $enabled, $ask, $dias, $tenant_id, $shop_id);
    $st->execute(); $st->close();
    jok(['enabled' => $enabled, 'ask_on_complete' => $ask, 'dias' => $dias]);
}

if ($action === 'export_data') {
    $q = $conn->prepare("SELECT id,email,telefone,nome,handle,avatar_url, COALESCE(notify_email,1),COALESCE(notify_push,0),COALESCE(notify_sms,0), COALESCE(tema,'auto'),COALESCE(idioma,'pt-BR'),COALESCE(moeda,'BRL'), created_at,updated_at FROM login WHERE id=? LIMIT 1");
    $q->bind_param('i', $user_id);
    $q->execute();
    $u = $q->get_result()->fetch_assoc() ?: [];
    $q->close();
    ensure_shop_msg_row($conn, $tenant_id, $shop_id);
    $pq = $conn->prepare("SELECT COALESCE(notify_auto,1) FROM shop_msg_templates WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $pq->bind_param('ii', $tenant_id, $shop_id);
    $pq->execute();
    $pq->bind_result($na); $pq->fetch(); $pq->close();
    jok(['data' => ['user' => $u, 'tenant_id' => $tenant_id, 'shop_id' => $shop_id, 'shop_prefs' => ['notify_auto' => (int)($na??1)]]]);
}

if ($action === 'get_print_logo') {
    ensure_shop_print_row($conn, $tenant_id, $shop_id);
    $q = $conn->prepare("SELECT COALESCE(print_logo_url,NULL) FROM shop_print_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($url); $q->fetch(); $q->close();
    if (!$url) {
        $files = glob(__DIR__ . '/../uploads/print_logos' . "/t{$tenant_id}_s{$shop_id}*");
        if ($files) $url = "uploads/print_logos/" . basename($files[0]);
    }
    jok(['url' => $url]);
}

if ($action === 'upload_print_logo') {
    if (!isset($_FILES['file'])) jerr('Envie uma imagem.', 400);
    ensure_shop_print_row($conn, $tenant_id, $shop_id);
    try {
        $dir = __DIR__ . '/../uploads/print_logos';
        $base = "t{$tenant_id}_s{$shop_id}";
        $saved = safe_image_upload($_FILES['file'], $dir, $base);
        $finalName = $base . '_' . time() . '.' . $saved['ext'];
        $newPath = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $finalName;
        if ($saved['path'] !== $newPath) @rename($saved['path'], $newPath);
        $url = "uploads/print_logos/" . $finalName;
        $st = $conn->prepare("UPDATE shop_print_prefs SET print_logo_url=?, updated_at=NOW() WHERE tenant_id=? AND shop_id=?");
        $st->bind_param('sii', $url, $tenant_id, $shop_id);
        $st->execute(); $st->close();
        jok(['url' => $url]);
    } catch (Throwable $e) { jerr($e->getMessage(), 400); }
}

if ($action === 'delete_print_logo') {
    ensure_shop_print_row($conn, $tenant_id, $shop_id);
    foreach (glob(__DIR__ . '/../uploads/print_logos' . "/t{$tenant_id}_s{$shop_id}.*") as $f) @unlink($f);
    $st = $conn->prepare("UPDATE shop_print_prefs SET print_logo_url=NULL, updated_at=NOW() WHERE tenant_id=? AND shop_id=?");
    $st->bind_param('ii', $tenant_id, $shop_id);
    $st->execute(); $st->close();
    jok();
}

/* ============================================================
   IMPRESSÃO (CORREÇÃO AQUI)
   ============================================================ */
if ($action === 'get_print_prefs') {
    ensure_shop_print_row($conn, $tenant_id, $shop_id);
    $q = $conn->prepare("SELECT print_type, print_type_warranty, COALESCE(per_page,1), COALESCE(per2_layout,'H'), COALESCE(auto_print,0), COALESCE(auto_save_pdf,0), print_address, print_phone FROM shop_print_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($pt,$ptw,$pp,$l2,$ap,$as,$addr,$phone);
    $q->fetch(); $q->close();
    
    $pp = (int)$pp; if (!in_array($pp, [1,2,4], true)) $pp = 1;
    $layout2 = strtoupper((string)$l2 ?: 'H'); if (!in_array($layout2, ['H','V'], true)) $layout2 = 'H';
    if ($pp !== 2) $layout2 = 'H';

    jok([
        'print_type' => $pt ?: 'A4', 'print_type_warranty' => $ptw ?: 'A4',
        'items_per_page' => $pp, 'per_page' => $pp, 'layout_2' => $layout2,
        'auto_print' => (int)$ap, 'auto_save_pdf' => (int)$as,
        'print_address' => $addr ?? '', 'print_phone' => $phone ?? '',
    ]);
}

if ($action === 'set_print_prefs') {
    $b = body_json();
    $print_type = (string)($b['print_type'] ?? 'A4');
    $print_type_warranty = (string)($b['print_type_warranty'] ?? 'A4');
    $per_page = (int)($b['per_page'] ?? $b['items_per_page'] ?? 1);
    $layout2 = strtoupper(trim((string)($b['layout_2'] ?? $b['per2_layout'] ?? 'H')));
    
    ensure_shop_print_row($conn, $tenant_id, $shop_id);

    // CORREÇÃO: String de tipos ajustada para 10 parâmetros: 'ssisiissii'
    // Antes estava 'ssisiisii' (9 chars), mas eram passadas 10 variáveis
    $st = $conn->prepare("
        UPDATE shop_print_prefs
           SET print_type      = ?,
               print_type_warranty = ?,
               per_page        = ?,
               per2_layout     = ?,
               auto_print      = ?,
               auto_save_pdf   = ?,
               print_address   = ?,
               print_phone     = ?,
               updated_at      = NOW()
         WHERE tenant_id=? AND shop_id=?
    ");
    
    $auto_print = to_bool01($b['auto_print']??0);
    $auto_save = to_bool01($b['auto_save_pdf']??0);
    $addr = (string)($b['print_address']??'');
    $phone = (string)($b['print_phone']??'');

    $st->bind_param('ssisiissii', $print_type, $print_type_warranty, $per_page, $layout2, $auto_print, $auto_save, $addr, $phone, $tenant_id, $shop_id);
    $st->execute();
    $st->close();

    jok([
        'print_type' => $print_type, 'print_type_warranty' => $print_type_warranty,
        'per_page' => $per_page, 'layout_2' => $layout2,
        'print_address' => $addr, 'print_phone' => $phone,
    ]);
}

if ($action === 'get_ui_prefs') {
    ensure_shop_ui_row($conn, $tenant_id, $shop_id);
    $q = $conn->prepare("SELECT COALESCE(sidebar_only_today,0), COALESCE(enable_tech_signature,0) FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($onlyToday, $enableTechSig);
    $q->fetch(); $q->close();
    jok(['sidebar_only_today' => (int)($onlyToday ?? 0), 'enable_tech_signature' => (int)($enableTechSig ?? 0)]);
}

if ($action === 'set_ui_prefs') {
    $b = body_json();
    ensure_shop_ui_row($conn, $tenant_id, $shop_id);
    $q = $conn->prepare("SELECT sidebar_only_today, enable_tech_signature FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=?");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($curSidebar, $curTechSig); $q->fetch(); $q->close();

    $newSidebar = isset($b['sidebar_only_today']) ? to_bool01($b['sidebar_only_today']) : ($curSidebar??0);
    $newTechSig = isset($b['enable_tech_signature']) ? to_bool01($b['enable_tech_signature']) : ($curTechSig??0);

    $st = $conn->prepare("UPDATE shop_ui_prefs SET sidebar_only_today=?, enable_tech_signature=?, updated_at=NOW() WHERE tenant_id=? AND shop_id=?");
    $st->bind_param('iiii', $newSidebar, $newTechSig, $tenant_id, $shop_id);
    $st->execute(); $st->close();
    jok(['sidebar_only_today' => $newSidebar, 'enable_tech_signature' => $newTechSig]);
}

if ($action === 'list_servicos_padrao') {
    ensure_servicos_padrao($conn);
    $sql = "SELECT id, nome, ativo FROM servicos_padrao WHERE tenant_id=? AND shop_id=?";
    if (isset($_GET['public']) && $_GET['public'] === '1') $sql .= " AND ativo = 1";
    $sql .= " ORDER BY nome ASC";
    $st = $conn->prepare($sql);
    $st->bind_param('ii', $tenant_id, $shop_id);
    $st->execute();
    $res = $st->get_result();
    $items = [];
    while ($row = $res->fetch_assoc()) $items[] = ['id' => (int)$row['id'], 'nome' => (string)$row['nome'], 'ativo' => ((int)$row['ativo'] === 1) ? 1 : 0];
    $st->close();
    jok(['items' => $items]);
}

if ($action === 'save_servico_padrao') {
    ensure_servicos_padrao($conn);
    $b = body_json();
    $id = (int)($b['id']??0); $nome = trim((string)($b['nome']??'')); $ativo = to_bool01($b['ativo']??1);
    if ($nome === '') jerr('Nome do serviço obrigatório.');
    try {
        if ($id > 0) {
            $st = $conn->prepare("UPDATE servicos_padrao SET nome=?, ativo=?, updated_at=NOW() WHERE id=? AND tenant_id=? AND shop_id=?");
            $st->bind_param('siiii', $nome, $ativo, $id, $tenant_id, $shop_id);
            $st->execute(); $st->close();
        } else {
            $st = $conn->prepare("INSERT INTO servicos_padrao (tenant_id, shop_id, nome, ativo, created_at) VALUES (?,?,?,?, NOW())");
            $st->bind_param('iisi', $tenant_id, $shop_id, $nome, $ativo);
            $st->execute(); $id = (int)$st->insert_id; $st->close();
        }
        jok(['id' => $id]);
    } catch (mysqli_sql_exception $e) { if ((int)$e->getCode() === 1062) jerr('Já existe um serviço com esse nome.', 409); jerr('Erro ao salvar.', 500); }
}

if ($action === 'delete_servico_padrao') {
    ensure_servicos_padrao($conn);
    $id = (int)(body_json()['id']??0);
    if ($id <= 0) jerr('ID inválido.');
    $st = $conn->prepare("DELETE FROM servicos_padrao WHERE id=? AND tenant_id=? AND shop_id=?");
    $st->bind_param('iii', $id, $tenant_id, $shop_id);
    $st->execute(); $st->close();
    jok();
}

// Mocks
if ($action === 'list_sessions') jok(['items' => $_SESSION['__mock_sessions']]);
if ($action === 'logout_session') { $_SESSION['__mock_sessions'] = array_values(array_filter($_SESSION['__mock_sessions'], fn($s) => (int)$s['id'] !== (int)(body_json()['id']??0))); jok(); }
if ($action === 'logout_all') { $_SESSION['__mock_sessions'] = []; jok(); }
if ($action === 'list_pay') jok(['items' => $_SESSION['__mock_pay']]);
if ($action === 'add_pay_method') { $b=body_json(); $_SESSION['__mock_pay'][]=['id'=>count($_SESSION['__mock_pay'])+1, 'brand'=>strtoupper($b['brand']??'VISA'), 'last4'=>substr(preg_replace('/\D/','',$b['last4']??'0000'),-4)]; jok(); }
if ($action === 'delete_pay_method') { $_SESSION['__mock_pay'] = array_values(array_filter($_SESSION['__mock_pay'], fn($m) => (int)$m['id'] !== (int)(body_json()['id']??0))); jok(); }
if ($action === 'set_default_pay') jok();
if ($action === 'change_plan') { $p=(body_json()['plan']??'free'); $_SESSION['__mock_plan']=['name'=>($p==='pro'?'Pro':'Free'), 'renova_em'=>date('Y-m-d', strtotime('+30 days'))]; jok(['plan'=>$_SESSION['__mock_plan']]); }
if ($action === 'cancel_auto') { $_SESSION['__mock_plan']['renova_em']='—'; jok(); }

// WA Proxy
if (in_array($action, ['wa_status','wa_qr_img','wa_qr_text','wa_reconnect','wa_logout','wa_reset_auth'], true)) {
    if ($shop_id <= 0) jerr('Selecione uma Loja.', 400);
    $dev = ensure_default_device($conn, $tenant_id, $shop_id, $WA_BASE_DEFAULT);
    $base = $dev['base_url'] ?: $WA_BASE_DEFAULT;
    $dk = $dev['device_key'];

    if ($action === 'wa_status') {
        $r = http_get_json_scoped($base, $dk, '/status');
        if (!$r || ($r['ok']??null)===false) jerr('Serviço WA offline', 503);
        jok(['state' => (!empty($r['connected'])?'connected':(!empty($r['hasQR'])?'pairing':'connecting')), 'me' => $r['me']??null, 'device_key' => $dk]);
    }
    if ($action === 'wa_qr_img') {
        header_remove('Content-Type');
        if (($st=http_get_json_scoped($base, $dk, '/status')) && !empty($st['connected'])) { http_response_code(204); exit; }
        if (!($r=http_get_json_scoped($base, $dk, '/qr/png')) || empty($r['dataUrl'])) { http_response_code(404); exit; }
        $bin = base64_decode(substr($r['dataUrl'], strpos($r['dataUrl'], ',')+1), true);
        if (!$bin) { http_response_code(500); exit; }
        header('Content-Type: image/png'); echo $bin; exit;
    }
    if ($action === 'wa_qr_text') {
        if (($st=http_get_json_scoped($base, $dk, '/status')) && !empty($st['connected'])) { http_response_code(204); exit; }
        $r = http_get_json_scoped($base, $dk, '/qr');
        if (!$r || empty($r['qr'])) { http_response_code(404); exit; }
        jok(['qr' => $r['qr'], 'device_key' => $dk]);
    }
    if ($action === 'wa_reconnect') { if (!($r=http_post_json_scoped($base, $dk, '/reconnect')) || !($r['ok']??false)) jerr('Falha ao reconectar', 503); jok($r + ['device_key' => $dk]); }
    if ($action === 'wa_logout') { if (!($r=http_post_json_scoped($base, $dk, '/logout')) || !($r['ok']??false)) jerr('Falha ao desconectar', 503); jok($r + ['device_key' => $dk]); }
    if ($action === 'wa_reset_auth') { if (!($r=http_post_json_scoped($base, $dk, '/reset-auth')) || !($r['ok']??false)) jerr('Falha ao resetar', 503); jok($r + ['device_key' => $dk]); }
}

jerr('Ação inválida');