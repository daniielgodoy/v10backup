<?php
// includes/auth_api.php
declare(strict_types=1);

/*
  ✅ Auth API (login/register) com "Manter conectado" SIMPLES (30 dias)
  - Sem tabela/token extra (usa cookie auxiliar v10_keep + cookie da sessão persistente)
  - Mantém compatibilidade com seu auth_guard (establish_session, init_session)
*/

header_remove('Content-Type');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/mysqli.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

require_once __DIR__ . '/auth_guard.php'; // establish_session(...)

/* ───── Helpers ───── */
function read_json_or_form(): array {
  $ct = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
  if (stripos($ct, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $j = json_decode($raw ?? '', true);
    return is_array($j) ? $j : [];
  }
  return $_POST ? (array)$_POST : [];
}

function norm_handle(string $s): string {
  $s = trim(ltrim($s, '@'));
  return preg_replace('~[^a-zA-Z0-9_.]+~', '', $s) ?? '';
}

function slugify(string $s): string {
  $s = strtolower(trim($s));
  $s = preg_replace('~[^\pL\d]+~u', '-', $s);
  $s = trim($s, '-');
  $s = preg_replace('~[^-\w]+~', '', $s);
  return $s === '' ? 'tenant' : substr($s, 0, 60);
}

/** Retorna um set (array flipado) das colunas existentes em uma tabela. Cache simples por request. */
function table_columns(mysqli $conn, string $table): array {
  static $cache = [];
  if (isset($cache[$table])) return $cache[$table];
  $cols = [];
  $rs = $conn->query("SHOW COLUMNS FROM `$table`");
  while ($row = $rs->fetch_assoc()) $cols[$row['Field']] = true;
  return $cache[$table] = $cols;
}
function has_col(mysqli $conn, string $table, string $col): bool {
  $cols = table_columns($conn, $table);
  return isset($cols[$col]);
}

/* ───── "Manter conectado" (simples) ───── */
function cookie_secure(): bool {
  return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}
function set_keep_cookie(bool $on): void {
  $ttl = 60 * 60 * 24 * 30; // 30 dias
  if ($on) {
    setcookie('v10_keep', '1', [
      'expires'  => time() + $ttl,
      'path'     => '/',
      'domain'   => '',
      'secure'   => cookie_secure(),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
  } else {
    setcookie('v10_keep', '', [
      'expires'  => time() - 3600,
      'path'     => '/',
      'domain'   => '',
      'secure'   => cookie_secure(),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
  }
}

/**
 * Torna o cookie da sessão persistente por 30 dias (quando keep=true).
 * Se keep=false, remove expiração e volta a ser cookie de sessão.
 */
function persist_session_cookie(bool $keep): void {
  if (session_status() !== PHP_SESSION_ACTIVE) return;
  $ttl = 60 * 60 * 24 * 30;
  $p = session_get_cookie_params();

  if ($keep) {
    setcookie(session_name(), session_id(), [
      'expires'  => time() + $ttl,
      'path'     => $p['path'] ?? '/',
      'domain'   => $p['domain'] ?? '',
      'secure'   => cookie_secure(),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
  } else {
    // volta a ser cookie de sessão
    setcookie(session_name(), session_id(), [
      'expires'  => 0,
      'path'     => $p['path'] ?? '/',
      'domain'   => $p['domain'] ?? '',
      'secure'   => cookie_secure(),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
  }
}

$action = $_GET['action'] ?? '';

try {
  if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok'=>false,'error'=>'Método não permitido. Esperado POST.'], JSON_UNESCAPED_UNICODE);
    exit;
  }

  $body = read_json_or_form();

  /* ─────────────────────────────
     LOGIN
     ───────────────────────────── */
  if ($action === 'login') {
    $identifier = trim((string)($body['identifier'] ?? '')); // email ou usuário
    $password   = (string)($body['password'] ?? '');
    $remember   = (int)($body['remember'] ?? 0);

    if ($identifier === '' || $password === '') {
      http_response_code(400);
      echo json_encode(['ok'=>false,'error'=>'Informe usuário/e-mail e senha.'], JSON_UNESCAPED_UNICODE);
      exit;
    }

    // Monta SELECT dinâmico para só pegar colunas que existem
    $loginCols = table_columns($conn, 'login');
    $selectFields = ['id','tenant_id','shop_id','email','handle','password_hash','nome'];
    $maybe = ['tema','idioma','role','is_active']; // opcionais
    foreach ($maybe as $c) if (isset($loginCols[$c])) $selectFields[] = $c;

    $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
    $where = $isEmail ? 'email = ?' : 'handle = ?';
    $value = $isEmail ? $identifier : norm_handle($identifier);

    $sql = "SELECT ".implode(', ', $selectFields)." FROM login WHERE $where LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $value);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $hash = (string)($user['password_hash'] ?? '');
    if (!$user || $hash === '' || !password_verify($password, $hash)) {
      http_response_code(401);
      echo json_encode(['ok'=>false,'error'=>'Credenciais inválidas.'], JSON_UNESCAPED_UNICODE);
      exit;
    }

    if (isset($loginCols['is_active']) && (int)($user['is_active'] ?? 1) !== 1) {
      http_response_code(403);
      echo json_encode(['ok'=>false,'error'=>'Usuário inativo.'], JSON_UNESCAPED_UNICODE);
      exit;
    }

    // Atualiza last_login_* somente se as colunas existirem
    if (has_col($conn,'login','last_login_at') || has_col($conn,'login','last_login_ip')) {
      $sets = []; $types=''; $vals=[];
      if (has_col($conn,'login','last_login_at')) { $sets[]='last_login_at = NOW()'; }
      if (has_col($conn,'login','last_login_ip')) { $sets[]='last_login_ip = ?'; $types.='s'; $vals[] = ($_SERVER['REMOTE_ADDR'] ?? ''); }
      if ($sets) {
        $sqlU = "UPDATE login SET ".implode(', ',$sets)." WHERE id = ?";
        $types.='i'; $vals[] = (int)$user['id'];
        $upd = $conn->prepare($sqlU);
        $upd->bind_param($types, ...$vals);
        $upd->execute();
        $upd->close();
      }
    }

    $tenant_id = (int)($user['tenant_id'] ?? 0);
    $shop_id   = array_key_exists('shop_id', $user) ? ($user['shop_id'] !== null ? (int)$user['shop_id'] : null) : null;

    if ($tenant_id <= 0) {
      http_response_code(409);
      echo json_encode(['ok'=>false,'error'=>'Usuário sem tenant vinculado.'], JSON_UNESCAPED_UNICODE);
      exit;
    }

    // Sessão
    establish_session(
      (int)$user['id'],
      $tenant_id,
      $shop_id,
      [
        'nome'   => $user['nome']   ?? null,
        'email'  => $user['email']  ?? null,
        'tema'   => $user['tema']   ?? 'dark',
        'idioma' => $user['idioma'] ?? 'pt-BR',
        'role'   => $user['role']   ?? null,
      ]
    );

    // ✅ Manter conectado (30 dias) - forma simples
    $keep = ($remember === 1);
    set_keep_cookie($keep);
    persist_session_cookie($keep);

    echo json_encode(['ok'=>true,'user'=>[
      'id'=>(int)$user['id'],
      'tenant_id'=>$tenant_id,
      'shop_id'=>$shop_id,
      'nome'=>$user['nome'] ?? null,
      'email'=>$user['email'] ?? null,
      'handle'=>$user['handle'] ?? null,
    ]], JSON_UNESCAPED_UNICODE);
    exit;
  }

  /* ─────────────────────────────
     REGISTER
     ───────────────────────────── */
  if ($action === 'register') {
    $nome     = trim((string)($body['nome'] ?? ''));
    $handleIn = trim((string)($body['handle'] ?? ''));
    $email    = trim((string)($body['email'] ?? ''));
    $password = (string)($body['password'] ?? '');

    if ($nome === '' || $email === '' || $password === '') {
      http_response_code(400);
      echo json_encode(['ok'=>false,'error'=>'Preencha nome, e-mail e senha.'], JSON_UNESCAPED_UNICODE);
      exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      http_response_code(400);
      echo json_encode(['ok'=>false,'error'=>'E-mail inválido.'], JSON_UNESCAPED_UNICODE);
      exit;
    }
    if (strlen($password) < 6) {
      http_response_code(400);
      echo json_encode(['ok'=>false,'error'=>'A senha deve ter pelo menos 6 caracteres.'], JSON_UNESCAPED_UNICODE);
      exit;
    }

    $handle = norm_handle($handleIn !== '' ? $handleIn : strtok($email, '@'));
    if (strlen($handle) < 3) $handle .= substr(sha1((string)mt_rand()), 0, 4);

    // Evita duplicidade
    $stmt = $conn->prepare("SELECT 1 FROM login WHERE email = ? OR handle = ? LIMIT 1");
    $stmt->bind_param('ss', $email, $handle);
    $stmt->execute();
    $dup = $stmt->get_result()->fetch_row();
    $stmt->close();

    if ($dup) {
      http_response_code(409);
      echo json_encode(['ok'=>false,'error'=>'E-mail ou usuário já cadastrados.'], JSON_UNESCAPED_UNICODE);
      exit;
    }

    $conn->begin_transaction();
    try {
      // tenants
      $tenant_name = $nome !== '' ? $nome : 'Minha Empresa';
      $slug = slugify($tenant_name);

      // resolve slug duplicado simples
      $try = $slug; $n=1;
      while (true) {
        $q = $conn->prepare("SELECT 1 FROM tenants WHERE slug = ? LIMIT 1");
        $q->bind_param('s', $try);
        $q->execute();
        $exists = $q->get_result()->fetch_row();
        $q->close();
        if (!$exists) { $slug = $try; break; }
        $n++; $try = $slug . '-' . $n;
        if ($n > 50) { $slug .= '-' . substr(sha1(uniqid('', true)),0,4); break; }
      }

      $insT = $conn->prepare("INSERT INTO tenants (nome, slug, status, created_at, updated_at) VALUES (?, ?, 'ativo', NOW(), NOW())");
      $insT->bind_param('ss', $tenant_name, $slug);
      $insT->execute();
      $tenant_id = (int)$insT->insert_id;
      $insT->close();

      // shops (loja padrão)
      $shop_name = 'Loja 1';
      $insS = $conn->prepare("INSERT INTO shops (tenant_id, nome, status, created_at, updated_at) VALUES (?, ?, 'ativa', NOW(), NOW())");
      $insS->bind_param('is', $tenant_id, $shop_name);
      $insS->execute();
      $shop_id = (int)$insS->insert_id;
      $insS->close();

      // login (usuário)
      $loginCols = table_columns($conn, 'login');

      $cols = ['tenant_id','shop_id','email','password_hash','nome','handle'];
      $place = ['?','?','?','?','?','?'];
      $types = 'iissss';
      $vals  = [
        $tenant_id,
        $shop_id,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $nome,
        $handle
      ];

      // opcionais
      if (isset($loginCols['tema']))   { $cols[]='tema';   $place[]='?'; $types.='s'; $vals[]='dark'; }
      if (isset($loginCols['idioma'])) { $cols[]='idioma'; $place[]='?'; $types.='s'; $vals[]='pt-BR'; }
      if (isset($loginCols['moeda']))  { $cols[]='moeda';  $place[]='?'; $types.='s'; $vals[]='BRL'; }

      if (isset($loginCols['notify_auto']))  { $cols[]='notify_auto';  $place[]='?'; $types.='i'; $vals[]=1; }
      if (isset($loginCols['notify_email'])) { $cols[]='notify_email'; $place[]='?'; $types.='i'; $vals[]=1; }
      if (isset($loginCols['notify_push']))  { $cols[]='notify_push';  $place[]='?'; $types.='i'; $vals[]=0; }
      if (isset($loginCols['notify_sms']))   { $cols[]='notify_sms';   $place[]='?'; $types.='i'; $vals[]=0; }

      if (isset($loginCols['role']))      { $cols[]='role';      $place[]='?'; $types.='s'; $vals[]='admin'; }
      if (isset($loginCols['is_active'])) { $cols[]='is_active'; $place[]='?'; $types.='i'; $vals[]=1; }

      if (isset($loginCols['created_at'])) { $cols[]='created_at'; $place[]='NOW()'; }
      if (isset($loginCols['updated_at'])) { $cols[]='updated_at'; $place[]='NOW()'; }

      $sqlU = "INSERT INTO login (".implode(',', $cols).") VALUES (".implode(',', $place).")";
      $insU = $conn->prepare($sqlU);

      // bind só dos ? (NOW() não entra)
      $bindVals = [];
      foreach ($place as $idx => $p) {
        if ($p === '?') $bindVals[] = $vals[count($bindVals)];
      }
      if ($types !== '') $insU->bind_param($types, ...$bindVals);

      $insU->execute();
      $user_id = (int)$insU->insert_id;
      $insU->close();

      $conn->commit();
    } catch (\Throwable $e) {
      $conn->rollback();
      throw $e;
    }

    // abre sessão (register não marca keep por padrão)
    establish_session($user_id, $tenant_id, $shop_id, [
      'nome'=>$nome, 'email'=>$email, 'tema'=>'dark', 'idioma'=>'pt-BR'
    ]);
    set_keep_cookie(false);
    persist_session_cookie(false);

    echo json_encode(['ok'=>true,'user'=>[
      'id'=>$user_id, 'tenant_id'=>$tenant_id, 'shop_id'=>$shop_id,
      'email'=>$email, 'handle'=>$handle, 'nome'=>$nome
    ]], JSON_UNESCAPED_UNICODE);
    exit;
  }

  http_response_code(404);
  echo json_encode(['ok'=>false,'error'=>'Ação não encontrada.'], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Erro interno','detail'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
