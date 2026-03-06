<?php
// includes/salvar_assinatura_os.php
declare(strict_types=1);

require_once __DIR__ . '/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

// Alinha timezone do MySQL com seu ambiente
$conn->query("SET time_zone = '-03:00'");
date_default_timezone_set('America/Sao_Paulo');

header('Content-Type: application/json; charset=utf-8');

/* =========================
   Helpers de schema
   ========================= */
function table_has_col(mysqli $conn, string $table, string $col): bool {
    static $cache = [];
    $k = $table.'|'.$col;
    if (isset($cache[$k])) return $cache[$k];

    $q = $conn->prepare("
        SELECT 1
          FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?
         LIMIT 1
    ");
    $q->bind_param('ss', $table, $col);
    $q->execute();
    $q->store_result();
    $ok = $q->num_rows > 0;
    $q->close();

    return $cache[$k] = $ok;
}

function table_exists(mysqli $conn, string $table): bool {
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeEsc = $conn->real_escape_string($safe);
    $res = $conn->query("SHOW TABLES LIKE '{$safeEsc}'");
    return $res && $res->num_rows > 0;
}

/* =========================
   Entrada
   ========================= */
$os_id = (int)($_POST['os_id'] ?? $_POST['id'] ?? 0);
$token = trim((string)($_POST['token'] ?? ''));
$role  = trim((string)($_POST['role'] ?? 'client')); // 'client' ou 'tech'

$tipo = (string)($_POST['tipo'] ?? 'os');
$tipo = $tipo === 'garantia' ? 'garantia' : 'os';

// aceita vários nomes que você já usa no JS
$data = (string)(
    $_POST['data']
    ?? $_POST['assinatura']
    ?? $_POST['data_url']
    ?? $_POST['assinatura_base64']
    ?? ''
);

if ($os_id <= 0) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'msg'=>'OS inválida.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($data === '' || stripos($data, 'data:image/') !== 0) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'msg'=>'Assinatura inválida.'], JSON_UNESCAPED_UNICODE);
    exit;
}

/* =========================
   Resolução de contexto:
   - com token: público
   - sem token: sessão normal
   ========================= */
$tenant_id = null;
$shop_id   = null;
$user_id   = 0;

// Variável para controlar se devemos finalizar o link no final
$enableTechSig = 0; 

if ($token !== '') {

    // tabela correta do seu projeto
    if (!table_exists($conn, 'os_signature_links')) {
        http_response_code(500);
        echo json_encode(['ok'=>false,'msg'=>'Tabela os_signature_links não existe.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ✅ validação de expiração + usado DIRETO no MySQL
    $st = $conn->prepare("
        SELECT tenant_id, shop_id
          FROM os_signature_links
         WHERE token = ?
           AND os_id = ?
           AND tipo = ?
           AND used_at IS NULL
           AND (expires_at IS NULL OR expires_at >= NOW())
         LIMIT 1
    ");
    $st->bind_param('sis', $token, $os_id, $tipo);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$row) {
        http_response_code(403);
        echo json_encode(['ok'=>false,'msg'=>'Link inválido, expirado ou já utilizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $tenant_id = (int)$row['tenant_id'];
    $shop_id   = ($row['shop_id'] !== null && $row['shop_id'] !== '') ? (int)$row['shop_id'] : null;

    // --- Verifica se a assinatura técnica está ativa para este tenant/shop ---
    if (table_exists($conn, 'shop_ui_prefs') && table_has_col($conn, 'shop_ui_prefs', 'enable_tech_signature')) {
        $qPref = $conn->prepare("SELECT enable_tech_signature FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
        $qPref->bind_param('ii', $tenant_id, $shop_id);
        $qPref->execute();
        $qPref->bind_result($ets);
        if ($qPref->fetch()) {
            $enableTechSig = (int)$ets;
        }
        $qPref->close();
    }

} else {

    // modo normal do painel
    require_once __DIR__ . '/auth_guard.php';

    if (function_exists('init_session')) {
        init_session();
    } else {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    }

    $tenant_id = require_tenant();
    $shop_id   = current_shop_id();

    $user_id = (int)($_SESSION['user_id'] ?? 0);
    if ($user_id <= 0) {
        http_response_code(401);
        echo json_encode(['ok'=>false,'msg'=>'Sessão expirada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/* =========================
   WHERE multi-tenant
   ========================= */
$where  = "id = ?";
$types  = "i";
$params = [$os_id];

if ($tenant_id !== null && table_has_col($conn, 'ordens_servico', 'tenant_id')) {
    $where .= " AND tenant_id = ?";
    $types .= "i";
    $params[] = $tenant_id;
}
if ($shop_id !== null && table_has_col($conn, 'ordens_servico', 'shop_id')) {
    $where .= " AND shop_id = ?";
    $types .= "i";
    $params[] = $shop_id;
}

/* =========================
   Confirma existência
   ========================= */
$chk = $conn->prepare("SELECT 1 FROM ordens_servico WHERE $where LIMIT 1");
$chk->bind_param($types, ...$params);
$chk->execute();
$chk->store_result();

if ($chk->num_rows === 0) {
    $chk->close();
    http_response_code(404);
    echo json_encode(['ok'=>false,'msg'=>'OS não encontrada.'], JSON_UNESCAPED_UNICODE);
    exit;
}
$chk->close();

/* =========================
   Decodifica base64
   ========================= */
$parts = explode(',', $data, 2);
$b64 = $parts[1] ?? '';

if ($b64 === '') {
    http_response_code(400);
    echo json_encode(['ok'=>false,'msg'=>'Assinatura malformada.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$bin = base64_decode($b64, true);
if ($bin === false) {
    http_response_code(400);
    echo json_encode(['ok'=>false,'msg'=>'Base64 inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

/* =========================
   Pasta e Nome do Arquivo
   ========================= */
$dir = dirname(__DIR__) . '/uploads/assinaturas';
if (!is_dir($dir)) @mkdir($dir, 0777, true);

if (!is_dir($dir) || !is_writable($dir)) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Pasta de assinaturas não é gravável.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Sufixo para técnico
$suffix = ($role === 'tech') ? '_tech' : '';
$fname  = $tipo . '_' . $os_id . $suffix . '_' . date('Ymd_His') . '.png';
$full   = $dir . '/' . $fname;

if (@file_put_contents($full, $bin) === false) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Falha ao gravar arquivo da assinatura.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ajuste conforme seu root real do projeto
$publicPath = '/os/uploads/assinaturas/' . $fname;

/* =========================
   Atualiza OS (Coluna Dinâmica)
   ========================= */

// Define qual coluna atualizar baseado no role
$targetColumn = ($role === 'tech') ? 'assinatura_tecnico_path' : 'assinatura_path';

// Verifica se a coluna alvo existe
$hasTarget = table_has_col($conn, 'ordens_servico', $targetColumn);

// Colunas auxiliares (apenas se for cliente ou se quiser duplicar log)
$hasAt   = table_has_col($conn, 'ordens_servico', 'assinatura_saved_at');
$hasData = table_has_col($conn, 'ordens_servico', 'assinatura_dataurl'); // Opcional, geralmente não usado se salva arquivo

$sets = [];

if ($hasTarget) {
    $sets[] = "$targetColumn = ?";
} else {
    // Fallback: se for técnico e não tiver a coluna, erro ou salva na do cliente (perigoso, melhor erro)
    if ($role === 'tech') {
        http_response_code(500);
        echo json_encode(['ok'=>false,'msg'=>'Coluna assinatura_tecnico_path não existe no banco.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    // Se for cliente e não achou a coluna normal (muito raro), tenta fallback legacy se houver
    if ($role === 'client') {
         // Tenta colunas antigas se existirem, senão erro
         if (table_has_col($conn, 'ordens_servico', 'assinatura_img')) {
             $sets[] = "assinatura_img = ?";
         } elseif (table_has_col($conn, 'ordens_servico', 'assinatura_url')) {
             $sets[] = "assinatura_url = ?";
         }
    }
}

// Atualiza data apenas na primeira assinatura ou cria coluna especifica para data tecnico se quiser
if ($role === 'client' && $hasAt) {
    $sets[] = "assinatura_saved_at = NOW()";
}

if (empty($sets)) {
    // Se não conseguiu definir onde salvar
    http_response_code(500);
    echo json_encode(['ok'=>false,'msg'=>'Erro de esquema: nenhuma coluna de assinatura encontrada.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = "UPDATE ordens_servico SET " . implode(', ', $sets) . " WHERE $where LIMIT 1";
$up  = $conn->prepare($sql);

$bindTypes = '';
$bindVals  = [];

// O valor principal é o caminho público
$bindTypes .= 's'; 
$bindVals[] = $publicPath;

// Adiciona os parametros do WHERE
$bindTypes .= $types;
$bindVals   = array_merge($bindVals, $params);

$up->bind_param($bindTypes, ...$bindVals);
$up->execute();
$up->close();

/* =========================
   Marca token como usado (LÓGICA CONDICIONAL)
   ========================= */
if ($token !== '') {
    $shouldClose = false;

    if ($role === 'tech') {
        // Se técnico assinou, fim do processo
        $shouldClose = true;
    } elseif ($role === 'client') {
        // Se cliente assinou...
        if ($enableTechSig === 1) {
            // ...e TEM etapa técnica, NÃO fecha.
            $shouldClose = false;
        } else {
            // ...e NÃO tem etapa técnica, fecha agora.
            $shouldClose = true;
        }
    }

    if ($shouldClose) {
        $st = $conn->prepare("
            UPDATE os_signature_links
               SET used_at = NOW()
             WHERE token = ?
               AND os_id  = ?
               AND tipo   = ?
             LIMIT 1
        ");
        $st->bind_param('sis', $token, $os_id, $tipo);
        $st->execute();
        $st->close();
    }
}

echo json_encode([
    'ok' => true,
    'tipo' => $tipo,
    'role' => $role,
    'closed' => $token !== '' ? ($shouldClose ?? false) : false,
    'assinatura_path' => $publicPath
], JSON_UNESCAPED_UNICODE);