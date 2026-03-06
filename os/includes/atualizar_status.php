<?php
// includes/atualizar_status.php 
// (COMPLETO: LÓGICA DE PAGAMENTO CORRIGIDA + TODAS NOTIFICAÇÕES RESTAURADAS)

declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';
require_once __DIR__ . '/notify_lib.php';

date_default_timezone_set('America/Sao_Paulo');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '-03:00'");

/* ───────── Sessão / Contexto ───────── */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$tenant_id = require_tenant();
$shop_id   = current_shop_id();              // pode ser null
$user_id   = (int)($_SESSION['user_id'] ?? 0);
$role      = (string)($_SESSION['role'] ?? 'member');
$is_admin  = ($role === 'admin');

if ($user_id <= 0) {
    http_response_code(403);
    echo 'ERRO: Não autenticado.';
    exit;
}

/* ================== CONFIG LOCAIS (Node WA) ================== */
const WA_BASE_DEFAULT = 'http://127.0.0.1:3001';

/* ================== LOG helper ================== */
function wa_log(string $msg): void {
    try {
        $dir = __DIR__ . '/../logs';
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
        $file = $dir . '/wa_debug.log';
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
        @file_put_contents($file, $line, FILE_APPEND);
    } catch (Throwable $e) {
        // silencioso
    }
}

/* ───────── Helpers gerais ───────── */

/**
 * Carrega todas as colunas de uma tabela de uma vez (cache local da request)
 */
function get_table_columns(mysqli $c, string $tab): array {
    $tabEsc = $c->real_escape_string($tab);
    $cols = [];
    $r = $c->query("SHOW COLUMNS FROM `$tabEsc`");
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            $name = (string)($row['Field'] ?? '');
            if ($name !== '') $cols[$name] = true;
        }
        $r->free();
    }
    return $cols;
}

function has_col(array $cols, string $col): bool {
    return isset($cols[$col]);
}

/* Normaliza string moeda "1.234,56"/"1234.56" → float */
function to_num($v): float {
    if ($v === null) return 0.0;
    $s = trim((string)$v);
    if ($s === '') return 0.0;
    $s = preg_replace('/[^\d,.\-]/', '', $s);
    if (strpos($s, ',') !== false && strpos($s, '.') !== false) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } else {
        $s = str_replace(',', '.', $s);
    }
    return (float)$s;
}

function fmt_brl(float $v): string {
    return 'R$ ' . number_format($v, 2, ',', '.');
}

/* ───────── Normalização de status ───────── */
function normalize_status(string $raw): string {
    $s = strtolower(trim($raw));
    $s = preg_replace('/\s+/', ' ', $s);
    $s = str_replace(' ', '_', $s);

    $alias = [
        'andamento'            => 'em_andamento',
        'em_andamento'         => 'em_andamento',
        'em-andamento'         => 'em_andamento',
        'em__andamento'        => 'em_andamento',

        'aguardando_retirada'  => 'aguardando_retirada',
        'aguardando-retirada'  => 'aguardando_retirada',
        'aguardando__retirada' => 'aguardando_retirada',

        'retirada'             => 'aguardando_retirada',

        'orcamento'            => 'orcamento',
        'orçamento'            => 'orcamento',

        'concluido'            => 'concluido',
        'concluído'            => 'concluido',

        'pendente'             => 'pendente',
    ];

    return $alias[$s] ?? $s;
}

/* ───────── Templates por loja ───────── */
function ensure_shop_templates_table(mysqli $conn): void {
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
          `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`tenant_id`,`shop_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function ensure_shop_templates_row(mysqli $conn, int $tenant_id, int $shop_id): void {
    ensure_shop_templates_table($conn);

    $q = $conn->prepare("SELECT 1 FROM shop_msg_templates WHERE tenant_id=? AND shop_id=?");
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

function load_shop_templates(mysqli $conn, int $tenant_id, int $shop_id): array {
    ensure_shop_templates_row($conn, $tenant_id, $shop_id);

    $q = $conn->prepare("
      SELECT
        COALESCE(pendente,''),
        COALESCE(em_andamento,''),
        COALESCE(orcamento,''),
        COALESCE(aguardando_retirada,''),
        COALESCE(concluido,''),
        COALESCE(notify_auto,1)
      FROM shop_msg_templates
      WHERE tenant_id=? AND shop_id=?
      LIMIT 1
    ");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $q->bind_result($p,$e,$o,$ar,$c,$na);
    $q->fetch();
    $q->close();

    return [
        'templates' => [
            'pendente'            => (string)($p ?? ''),
            'em_andamento'        => (string)($e ?? ''),
            'orcamento'           => (string)($o ?? ''),
            'aguardando_retirada' => (string)($ar ?? ''),
            'concluido'           => (string)($c ?? ''),
        ],
        'notify_auto' => (int)($na ?? 1),
    ];
}

/* ───────── WA Devices (garantia de tabela + default) ───────── */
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
          UNIQUE KEY `u_tenant_shop_key` (`tenant_id`,`shop_id`,`device_key`),
          KEY `idx_tenant_shop_active` (`tenant_id`,`shop_id`,`active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

/**
 * Força existir 1 device default ativo por loja.
 * Retorna device_key/base_url/active
 */
function ensure_default_device(mysqli $conn, int $tenant_id, int $shop_id, string $baseDefault): array {
    ensure_wa_devices($conn);

    $q = $conn->prepare("
        SELECT device_key, COALESCE(base_url,'') as base_url, active
          FROM wa_devices
         WHERE tenant_id=? AND shop_id=? AND active=1
         ORDER BY id ASC
         LIMIT 1
    ");
    $q->bind_param('ii', $tenant_id, $shop_id);
    $q->execute();
    $r = $q->get_result()->fetch_assoc() ?: null;
    $q->close();

    if ($r) {
        return [
            'device_key' => $r['device_key'],
            'base_url'   => $r['base_url'] ?: $baseDefault,
            'active'     => (int)$r['active'],
        ];
    }

    $defaultKey = "e{$tenant_id}-l{$shop_id}";
    $st = $conn->prepare("
        INSERT IGNORE INTO wa_devices (tenant_id, shop_id, device_key, base_url, active)
        VALUES (?,?,?,?,1)
    ");
    $st->bind_param('iiss', $tenant_id, $shop_id, $defaultKey, $baseDefault);
    $st->execute();
    $st->close();

    return [
        'device_key' => $defaultKey,
        'base_url'   => $baseDefault,
        'active'     => 1,
    ];
}

function get_shop_device(mysqli $conn, int $tenant_id, int $shop_id): array {
    try {
        ensure_wa_devices($conn);

        $q = $conn->prepare("
          SELECT device_key, base_url, COALESCE(active,1) AS active
          FROM wa_devices
          WHERE tenant_id=? AND shop_id=? AND COALESCE(active,1)=1
          ORDER BY id ASC
          LIMIT 1
        ");
        $q->bind_param('ii', $tenant_id, $shop_id);
        $q->execute();
        $r = $q->get_result()->fetch_assoc() ?: [];
        $q->close();

        if (!empty($r['device_key'])) {
            return [
                'device_key' => $r['device_key'],
                'base_url'   => $r['base_url'] ?? null,
                'active'     => (int)($r['active'] ?? 0),
            ];
        }

        // fallback: cria default
        return ensure_default_device($conn, $tenant_id, $shop_id, WA_BASE_DEFAULT);
    } catch (Throwable $e) {
        return ['device_key'=>null,'base_url'=>null,'active'=>0];
    }
}

/* ───────── HTTP helpers WA ───────── */
function wa_get_json_scoped(string $base, ?string $deviceKey, string $path, int $timeoutMs = 3500): ?array {
    $url = rtrim($base, '/') . $path;
    if ($deviceKey) {
        $url .= (strpos($url,'?') === false ? '?' : '&') . 'device=' . rawurlencode($deviceKey);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT_MS     => $timeoutMs,
    ]);
    $out  = curl_exec($ch);
    $err  = curl_errno($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err || $out === false || $code >= 400) return null;
    $j = json_decode($out, true);
    return is_array($j) ? $j : null;
}

function wa_post_json_scoped(string $base, ?string $deviceKey, string $path, array $payload = [], int $timeoutMs = 5000): array {
    $url = rtrim($base, '/') . $path;
    if ($deviceKey) {
        $url .= (strpos($url,'?') === false ? '?' : '&') . 'device=' . rawurlencode($deviceKey);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT_MS     => $timeoutMs,
    ]);
    $out  = curl_exec($ch);
    $err  = curl_errno($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $j = [];
    if (is_string($out) && $out !== '') {
        $tmp = json_decode($out, true);
        if (is_array($tmp)) $j = $tmp;
    }

    return [
        'ok_http' => ($err === 0 && $out !== false && $code < 400),
        'err'     => $err,
        'code'    => $code,
        'raw'     => is_string($out) ? $out : '',
        'json'    => $j,
        'url'     => $url,
    ];
}

function normalize_phone(?string $raw): ?string {
    $d = preg_replace('/\D+/', '', (string)$raw);
    if (!$d) return null;
    if (strpos($d, '55') === 0) return $d;
    return '55' . $d;
}

/**
 * Envia WA com checagem de conexão + log opcional
 */
function notificar_whatsapp_loja(
    mysqli $conn,
    int $tenant_id,
    int $shop_id,
    ?string $telefone,
    string $mensagem,
    bool $debug = false
): void {
    $norm = normalize_phone($telefone);
    if (!$norm || trim($mensagem) === '') return;

    if ($shop_id <= 0) {
        if ($debug) wa_log("[WA][$tenant_id] shop_id inválido para envio.");
        return;
    }

    $dev  = get_shop_device($conn, $tenant_id, $shop_id);
    $base = $dev['base_url'] ?: WA_BASE_DEFAULT;

    if (!$dev['active'] || empty($dev['device_key'])) {
        if ($debug) wa_log("[WA][$tenant_id/$shop_id] Sem device ativo.");
        return;
    }

    // checa status antes
    $st = wa_get_json_scoped($base, $dev['device_key'], '/status', 3000);
    if (!$st || empty($st['connected'])) {
        if ($debug) {
            $hasQR = !empty($st['hasQR']) ? '1' : '0';
            wa_log("[WA][$tenant_id/$shop_id] NÃO conectado. device={$dev['device_key']} base={$base} hasQR={$hasQR}");
        }
        return;
    }

    $resp = wa_post_json_scoped($base, $dev['device_key'], '/send', [
        'phone'   => $norm,
        'message' => $mensagem,
    ], 6000);

    if ($debug) {
        if ($resp['ok_http'] && (($resp['json']['ok'] ?? true) !== false)) {
            wa_log("[WA][$tenant_id/$shop_id] OK envio → $norm device={$dev['device_key']}");
        } else {
            wa_log("[WA][$tenant_id/$shop_id] FALHA envio → $norm code={$resp['code']} err={$resp['err']} url={$resp['url']} raw=" . substr($resp['raw'], 0, 200));
        }
    }
}

/* Carrega OS no escopo do tenant (e loja, se houver) */
function carregar_os(mysqli $conn, int $id, int $tenant_id, ?int $shop_id): ?array {
    $sql = "
      SELECT
        id,
        tenant_id,
        shop_id,
        responsavel_id,
        nome,
        telefone,
        modelo,
        servico,
        status,
        COALESCE(pago, 0)             AS pago, -- ✅ IMPORTANTE
        COALESCE(valor_total,0)       AS valor_total,
        COALESCE(metodo_pagamento,'') AS metodo_pagamento
      FROM ordens_servico
      WHERE id = ? AND tenant_id = ?
    ";
    $types  = 'ii';
    $params = [$id, $tenant_id];

    if (!empty($shop_id)) {
        $sql .= " AND shop_id = ?";
        $types .= 'i';
        $params[] = $shop_id;
    }

    $sql .= " LIMIT 1";

    $st = $conn->prepare($sql);
    $st->bind_param($types, ...$params);
    $st->execute();
    $r = $st->get_result()->fetch_assoc() ?: null;
    $st->close();

    return $r;
}

/* Template vars */
function fill_template(string $tpl, array $ctx): string {
    $map = [
        '{NOME}'   => (string)($ctx['NOME']   ?? ''),
        '{MODELO}' => (string)($ctx['MODELO'] ?? ''),
        '{VALOR}'  => (string)($ctx['VALOR']  ?? ''),
        '{ID}'     => (string)($ctx['ID']     ?? ''),
        '{HORA}'   => (string)($ctx['HORA']   ?? ''),
    ];
    return strtr($tpl, $map);
}

/* ===== LOG de alterações de OS ===== */
function insert_os_log(mysqli $conn, array $log): void {
    try {
        $r = $conn->query("SHOW TABLES LIKE 'ordens_servico_logs'");
        if (!$r || $r->num_rows === 0) return;
        $r->free();
    } catch (Throwable $e) {
        return;
    }

    $tenant_id  = (int)($log['tenant_id'] ?? 0);
    $shop_id    = isset($log['shop_id']) && $log['shop_id'] !== null ? (int)$log['shop_id'] : 0;
    $os_id      = (int)($log['os_id'] ?? 0);
    $user_id    = (int)($log['user_id'] ?? 0);
    $acao       = (string)($log['acao'] ?? 'atualizar_status');
    $st_antigo  = (string)($log['status_antigo'] ?? '');
    $st_novo    = (string)($log['status_novo'] ?? '');
    $metodo_pg  = (string)($log['metodo_pagamento'] ?? '');
    $valor_tot  = ($log['valor_total'] !== null) ? (float)$log['valor_total'] : 0.0;

    if ($os_id <= 0 || $tenant_id <= 0) return;

    $sql = "
      INSERT INTO ordens_servico_logs
        (tenant_id, shop_id, os_id, user_id, acao,
         status_antigo, status_novo, metodo_pagamento, valor_total, criado_em)
      VALUES (?,?,?,?,?,?,?,?,?, NOW())
    ";

    $st = $conn->prepare($sql);
    $st->bind_param(
        'iiiissssd',
        $tenant_id,
        $shop_id,
        $os_id,
        $user_id,
        $acao,
        $st_antigo,
        $st_novo,
        $metodo_pg,
        $valor_tot
    );
    $st->execute();
    $st->close();
}

/* Helper para cláusula opcional de shop */
function shop_clause(?int $shop_id, string &$types, array &$params): string {
    if (!empty($shop_id)) {
        $types  .= 'i';
        $params[] = $shop_id;
        return " AND shop_id = ?";
    }
    return "";
}

/* ───────── Entrada ───────── */
$id       = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$status   = normalize_status((string)($_POST['status'] ?? ''));
$metodo   = strtolower(trim((string)($_POST['tipo_pagamento'] ?? '')));
$debugWA  = (isset($_POST['debug_wa']) && (string)$_POST['debug_wa'] === '1');

// --- NOVAS VARIÁVEIS EXPLÍCITAS (JS novo) ---
$post_v_pix    = isset($_POST['valor_pix']) ? to_num($_POST['valor_pix']) : null;
$post_v_din    = isset($_POST['valor_dinheiro']) ? to_num($_POST['valor_dinheiro']) : null;
$post_v_cred   = isset($_POST['valor_credito']) ? to_num($_POST['valor_credito']) : null;
$post_v_deb    = isset($_POST['valor_debito']) ? to_num($_POST['valor_debito']) : null;
$post_total    = isset($_POST['valor_total']) ? to_num($_POST['valor_total']) : null;
$post_pago     = isset($_POST['pago']) ? (int)$_POST['pago'] : null;

// --- VARIÁVEIS ANTIGAS (Compatibilidade) ---
$pixPost  = $_POST['pix']      ?? '0';
$dinPost  = $_POST['dinheiro'] ?? '0';
$crePost  = $_POST['credito']  ?? '0';
$debPost  = $_POST['debito']   ?? '0';

if ($id <= 0 || $status === '') {
    http_response_code(400);
    echo 'ERRO: Parâmetros inválidos.';
    exit;
}

/* Carrega OS atual (para validar + log) */
$os_row = carregar_os($conn, $id, $tenant_id, $shop_id);
if (!$os_row) {
    http_response_code(404);
    echo 'ERRO: OS não encontrada neste tenant/loja.';
    exit;
}

$resp_id    = (int)($os_row['responsavel_id'] ?? 0);
$old_status = (string)($os_row['status'] ?? '');
// ✅ Verifica no banco se já estava pago
$db_ja_pago = (isset($os_row['pago']) && (int)$os_row['pago'] === 1);

/* ───────── Normalização de Valores (Lógica de decisão) ───────── */
$usar_explicito = ($post_total !== null);

if ($usar_explicito) {
    $v_pix  = (float)$post_v_pix;
    $v_din  = (float)$post_v_din;
    $v_cred = (float)$post_v_cred;
    $v_deb  = (float)$post_v_deb;
    $valor_confirmado = (float)$post_total;
    if ($metodo === 'misto' || $metodo === '') {
        $metodo = $_POST['metodo_pagamento'] ?? $metodo; 
    }
} else {
    $pix  = to_num($pixPost);
    $din  = to_num($dinPost);
    $cred = to_num($crePost);
    $deb  = to_num($debPost);
    $temMisto = ($pix + $din + $cred + $deb) > 0;
    $valor_confirmado = $temMisto
        ? round($pix + $din + $cred + $deb, 2)
        : to_num($_POST['valor_confirmado'] ?? 0);
    
    $v_pix = 0.0; $v_din = 0.0; $v_cred = 0.0; $v_deb = 0.0;

    if ($temMisto) {
        $v_pix = $pix; $v_din = $din; $v_cred = $cred; $v_deb = $deb;
    } else {
        if ($metodo === 'pix') $v_pix = $valor_confirmado;
        elseif ($metodo === 'dinheiro') $v_din = $valor_confirmado;
        elseif ($metodo === 'credito') $v_cred = $valor_confirmado;
        elseif ($metodo === 'debito') $v_deb = $valor_confirmado;
    }
}

// Soma combinados
$v_din_pix = $v_pix + $v_din;
$v_cartao  = $v_cred + $v_deb;

/* ───────── Colunas disponíveis (cache da request) ───────── */
$colsOS = get_table_columns($conn, 'ordens_servico');

$has_pix   = has_col($colsOS, 'valor_pix');
$has_din   = has_col($colsOS, 'valor_dinheiro');
$has_cred  = has_col($colsOS, 'valor_credito');
$has_deb   = has_col($colsOS, 'valor_debito');

$has_vdp   = has_col($colsOS, 'valor_dinheiro_pix');
$has_vc    = has_col($colsOS, 'valor_cartao');

$has_total = has_col($colsOS, 'valor_total');
$has_resp  = has_col($colsOS, 'responsavel_id');
$has_pago  = has_col($colsOS, 'pago');
$has_met   = has_col($colsOS, 'metodo_pagamento');
$has_dc    = has_col($colsOS, 'data_conclusao');
$has_ae    = has_col($colsOS, 'atualizado_em');

/* ───────── Atualização principal ───────── */
try {
    $conn->begin_transaction();

    $claim_responsavel = ($status !== 'pendente' && $has_resp && ($resp_id === 0));

    // ====================================================================
    // ✅ LÓGICA DE MANUTENÇÃO DE PAGAMENTO
    // ====================================================================
    // 1. Se veio explícito no JS (pago=1 ou pago=0)
    // 2. OU se é 'concluido' (sempre força pago)
    // 3. OU se já estava pago no banco ($db_ja_pago) e não foi pedido estorno
    // ====================================================================
    $val_pago_final = 0;
    
    if ($post_pago !== null) {
        $val_pago_final = $post_pago;
    } elseif ($status === 'concluido') {
        $val_pago_final = 1;
    } elseif ($db_ja_pago) {
        $val_pago_final = 1; // ✅ Preserva pagamento
    } else {
        $val_pago_final = 0;
    }

    // Devemos gravar/manter valores se o pagamento for 1
    $gravar_valores = ($val_pago_final === 1);

    // Devemos ZERAR valores se o pagamento for 0 (E se antes era 1 ou se estamos limpando)
    $zerar_valores = ($val_pago_final === 0);

    // --- MONTAGEM DO SQL ---
    $sets   = [];
    $types  = '';
    $vals   = [];

    $sets[] = "status=?";
    $types .= 's';
    $vals[] = $status;

    if ($has_pago) {
        $sets[] = "pago=?";
        $types .= 'i';
        $vals[] = $val_pago_final;
    }

    // Se estiver pago (ou pagando agora), salva os valores
    if ($gravar_valores) {
        // Só atualiza os valores se eles vierem > 0 (Novo pagamento ou Correção)
        // Se vier 0, assume que mantém o que está no banco (Pagamento antigo)
        if ($valor_confirmado > 0) {
            if ($has_met) {
                $sets[] = "metodo_pagamento=?"; $types .= 's'; $vals[] = $metodo;
            }
            if ($has_total) {
                $sets[] = "valor_total=?"; $types .= 'd'; $vals[] = $valor_confirmado;
            }
            if ($has_pix) {
                $sets[] = "valor_pix=?"; $types .= 'd'; $vals[] = $v_pix;
            }
            if ($has_din) {
                $sets[] = "valor_dinheiro=?"; $types .= 'd'; $vals[] = $v_din;
            }
            if ($has_cred) {
                $sets[] = "valor_credito=?"; $types .= 'd'; $vals[] = $v_cred;
            }
            if ($has_deb) {
                $sets[] = "valor_debito=?"; $types .= 'd'; $vals[] = $v_deb;
            }
            if ($has_vdp) {
                $sets[] = "valor_dinheiro_pix=?"; $types .= 'd'; $vals[] = $v_din_pix;
            }
            if ($has_vc) {
                $sets[] = "valor_cartao=?"; $types .= 'd'; $vals[] = $v_cartao;
            }
        }
    } 
    // Se NÃO estiver pago (Cancelado/Orçamento sem pgto), zera tudo
    elseif ($zerar_valores) {
        if ($has_met) { $sets[] = "metodo_pagamento=NULL"; }
        if ($has_pix) { $sets[] = "valor_pix=0"; }
        if ($has_din) { $sets[] = "valor_dinheiro=0"; }
        if ($has_cred) { $sets[] = "valor_credito=0"; }
        if ($has_deb) { $sets[] = "valor_debito=0"; }
        if ($has_total) { $sets[] = "valor_total=0"; }
    }

    // Datas e Responsável
    if ($status === 'concluido' && $has_dc) {
        $sets[] = "data_conclusao=NOW()";
    } elseif ($has_dc && $val_pago_final === 0) {
        $sets[] = "data_conclusao=NULL"; // Limpa data se não pago
    }

    if ($claim_responsavel) {
        $sets[] = "responsavel_id = IF(responsavel_id IS NULL OR responsavel_id=0, {$user_id}, responsavel_id)";
    }

    if ($has_ae) {
        $sets[] = "atualizado_em=NOW()";
    }

    $types .= 'ii';
    $vals[] = $id;
    $vals[] = $tenant_id;

    $shopSql = shop_clause($shop_id, $types, $vals);

    $sql = "UPDATE ordens_servico SET " . implode(", ", $sets) . " WHERE id=? AND tenant_id=?{$shopSql}";
    $st = $conn->prepare($sql);
    $st->bind_param($types, ...$vals);
    $st->execute();

    // affected_rows pode ser 0 se nada mudou, mas tudo bem.
    $st->close();

    // ===== LOG da alteração =====
    insert_os_log($conn, [
        'tenant_id'        => $os_row['tenant_id'],
        'shop_id'          => $os_row['shop_id'] ?? null,
        'os_id'            => $os_row['id'],
        'user_id'          => $user_id,
        'acao'             => 'atualizar_status',
        'status_antigo'    => $old_status,
        'status_novo'      => $status,
        'valor_total'      => ($gravar_valores && $valor_confirmado > 0 ? $valor_confirmado : null),
        'metodo_pagamento' => ($gravar_valores && $valor_confirmado > 0 ? $metodo : null),
    ]);

    // ===== 🔔 Notificação do site =====
    try {
        $titulo = "OS #{$id} → " . strtoupper(str_replace('_',' ', $status));
        $sub    = trim(($os_row['nome'] ?? '') . " • " . ($os_row['modelo'] ?? ''));
        $tipo   = ($status === 'concluido') ? 'os_done' : 'os_status';

        notif_create(
            $conn,
            $tenant_id,
            $os_row['shop_id'] ?? $shop_id,
            null,
            $tipo,
            $titulo,
            $sub,
            "os.php?open=".$id,
            [
                'os_id'   => (int)$id,
                'status'  => $status,
                'old'     => $old_status,
                'valor'   => ($status === 'concluido' ? $valor_confirmado : null),
                'metodo'  => ($status === 'concluido' ? $metodo : null),
            ]
        );
    } catch (Throwable $ignore) {}

    $conn->commit();

} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo 'ERRO: ' . $e->getMessage();
    $conn->close();
    exit;
}

/* ───────── Notificação WhatsApp ───────── */
try {
    // ✅ PRIORIDADE total: loja da própria OS
    $shop_os = isset($os_row['shop_id']) ? (int)$os_row['shop_id'] : 0;
    $shop_for_tpl = $shop_os > 0 ? $shop_os : ((int)($shop_id ?? 0));

    if ($shop_for_tpl > 0) {
        // garante que exista device default
        ensure_default_device($conn, $tenant_id, $shop_for_tpl, WA_BASE_DEFAULT);
    }

    $conf = load_shop_templates($conn, $tenant_id, $shop_for_tpl);
    $notify_auto = (int)($conf['notify_auto'] ?? 1) === 1;

    if ($debugWA) {
        wa_log("[WA] Trigger status={$status} old={$old_status} os={$id} tenant={$tenant_id} shop_tpl={$shop_for_tpl} notify_auto=" . ($notify_auto ? '1':'0'));
    }

    if ($notify_auto) {
        $os = carregar_os($conn, $id, $tenant_id, $shop_id);
        if ($os) {
            $nomeC   = trim((string)($os['nome'] ?? ''));
            $telC    = trim((string)($os['telefone'] ?? ''));
            $modeloC = trim((string)($os['modelo'] ?? ''));
            $valorC  = (float)($os['valor_total'] ?? 0);

            if ($telC !== '') {
                $keyByStatus = [
                    'pendente'            => 'pendente',
                    'em_andamento'        => 'em_andamento',
                    'orcamento'           => 'orcamento',
                    'aguardando_retirada' => 'aguardando_retirada',
                    'concluido'           => 'concluido',
                ];
                $k = $keyByStatus[$status] ?? null;

                if ($k && !empty($conf['templates'][$k])) {
                    $tpl = (string)$conf['templates'][$k];

$msg = fill_template($tpl, [
    'NOME'   => $nomeC,        // <--- Chaves removidas
    'MODELO' => $modeloC,
    'VALOR'  => fmt_brl($valorC),
    'ID'     => (string)$id,
    'HORA'   => date('H:i'),
]);

                    notificar_whatsapp_loja($conn, $tenant_id, $shop_for_tpl, $telC, $msg, $debugWA);
                } else {
                    if ($debugWA) {
                        wa_log("[WA][$tenant_id/$shop_for_tpl] Sem template para status={$status} (campo vazio ou inexistente).");
                    }
                }
            } else {
                if ($debugWA) {
                    wa_log("[WA][$tenant_id/$shop_for_tpl] Cliente sem telefone na OS #{$id}.");
                }
            }
        } else {
            if ($debugWA) {
                wa_log("[WA] Não foi possível recarregar OS após update. os={$id}");
            }
        }
    }
} catch (Throwable $e) {
    if ($debugWA) {
        wa_log("[WA] Erro no bloco de notificação: " . $e->getMessage());
    }
}

$conn->close();
echo 'OK';