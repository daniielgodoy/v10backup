<?php
// includes/deletar_os.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');

/* Zera qualquer buffer pra garantir JSON puro */
if (function_exists('ob_get_level')) {
  while (ob_get_level() > 0) { @ob_end_clean(); }
}

date_default_timezone_set('America/Sao_Paulo');

try {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    throw new Exception('Método inválido.');
  }

  require_once __DIR__ . '/auth_guard.php'; // require_tenant(), current_shop_id()
  require_once __DIR__ . '/mysqli.php';

  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  $conn->set_charset('utf8mb4');
  $conn->query("SET time_zone = '-03:00'");

  if (session_status() !== PHP_SESSION_ACTIVE) session_start();

  $tenant_id = require_tenant();        // obrigatório
  $shop_id   = current_shop_id();       // pode ser null
  $user_id   = (int)($_SESSION['user_id'] ?? 0);

  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) throw new Exception('ID inválido.');

  /* ================= Helpers de schema ================= */
  function hasTable(mysqli $c, string $tab): bool {
    $tabEsc = $c->real_escape_string($tab);
    $r = $c->query("SHOW TABLES LIKE '{$tabEsc}'");
    return ($r && $r->num_rows > 0);
  }
  function hasCol(mysqli $c, string $tab, string $col): bool {
    $tabEsc = $c->real_escape_string($tab);
    $colEsc = $c->real_escape_string($col);
    $r = $c->query("SHOW COLUMNS FROM `{$tabEsc}` LIKE '{$colEsc}'");
    return ($r && $r->num_rows > 0);
  }
  function bind_all(mysqli_stmt $stmt, string $types, array &$args): void {
    if ($types === '' || !$args) return;
    $refs = [];
    foreach ($args as $k => &$v) $refs[$k] = &$v;
    $stmt->bind_param($types, ...$refs);
  }

  $TAB_OS = 'ordens_servico';
  if (!hasTable($conn, $TAB_OS)) {
    throw new Exception("Tabela '{$TAB_OS}' não encontrada.");
  }

  $os_has_tenant = hasCol($conn, $TAB_OS, 'tenant_id');
  $os_has_shop   = hasCol($conn, $TAB_OS, 'shop_id');
  $os_has_pdf    = hasCol($conn, $TAB_OS, 'pdf_path');
  $os_has_nome   = hasCol($conn, $TAB_OS, 'nome');
  $os_has_tel    = hasCol($conn, $TAB_OS, 'telefone');
  $os_has_modelo = hasCol($conn, $TAB_OS, 'modelo');
  $os_has_serv   = hasCol($conn, $TAB_OS, 'servico');
  $os_has_status = hasCol($conn, $TAB_OS, 'status');

  /* ================= WHERE isolado ================= */
  $where = "id = ?";
  $types = "i";
  $args  = [$id];

  if ($os_has_tenant) {
    $where .= " AND tenant_id = ?";
    $types .= "i";
    $args[] = (int)$tenant_id;
  }
  if ($os_has_shop && $shop_id !== null) {
    $where .= " AND shop_id = ?";
    $types .= "i";
    $args[] = (int)$shop_id;
  }

  /* ================= Busca OS para validar + snapshot ================= */
  $colsSel = ["id"];
  if ($os_has_nome)   $colsSel[] = "nome";
  if ($os_has_tel)    $colsSel[] = "telefone";
  if ($os_has_modelo) $colsSel[] = "modelo";
  if ($os_has_serv)   $colsSel[] = "servico";
  if ($os_has_status) $colsSel[] = "status";
  if ($os_has_pdf)    $colsSel[] = "COALESCE(pdf_path,'') AS pdf_path";

  $sqlSel = "SELECT ".implode(",", $colsSel)." FROM {$TAB_OS} WHERE {$where} LIMIT 1";
  $stmtSel = $conn->prepare($sqlSel);
  bind_all($stmtSel, $types, $args);
  $stmtSel->execute();
  $osRow = $stmtSel->get_result()->fetch_assoc() ?: null;
  $stmtSel->close();

  if (!$osRow) {
    throw new Exception('O.S. não encontrada no contexto atual.');
  }

  $pdf_path = trim((string)($osRow['pdf_path'] ?? ''));

  /* ================= Transação DELETE ================= */
  $conn->begin_transaction();

  $sqlDel = "DELETE FROM {$TAB_OS} WHERE {$where}";
  $stmtDel = $conn->prepare($sqlDel);
  bind_all($stmtDel, $types, $args);
  $stmtDel->execute();

  $aff = (int)($stmtDel->affected_rows ?? 0);
  $stmtDel->close();

  if ($aff <= 0) {
    throw new Exception('Nada foi excluído (escopo diferente ou OS já removida).');
  }

  /* ================= Notificação (se tabela existir) ================= */
  if (hasTable($conn, 'notifications')) {
    // reusa helpers hasCol/hasTable daqui
    $meta = [
      'os_id'   => (int)$osRow['id'],
      'nome'    => (string)($osRow['nome'] ?? ''),
      'telefone'=> (string)($osRow['telefone'] ?? ''),
      'modelo'  => (string)($osRow['modelo'] ?? ''),
      'servico' => (string)($osRow['servico'] ?? ''),
      'status'  => (string)($osRow['status'] ?? ''),
    ];

    $title = "OS #{$meta['os_id']} excluída";
    $msg   = "A OS #{$meta['os_id']} foi excluída."
           . ($meta['modelo'] || $meta['servico'] ? " ({$meta['modelo']} / {$meta['servico']})" : "");

    $mapNotif = [
      'tenant_id'  => $tenant_id,
      'shop_id'    => $shop_id,
      'user_id'    => $user_id ?: null,
      'type'       => 'os_delete',
      'title'      => $title,
      'message'    => $msg,
      'url'        => null,
      'is_read'    => 0,
      'created_at' => date('Y-m-d H:i:s'),
      'meta_json'  => json_encode($meta, JSON_UNESCAPED_UNICODE),
    ];

    $colsN=[]; $phN=[]; $typesN=''; $valsN=[];
    foreach ($mapNotif as $col=>$val) {
      if (!hasCol($conn, 'notifications', $col)) continue;
      $colsN[]="`{$col}`";
      if ($val === null) { $phN[]="NULL"; continue; }

      if (in_array($col, ['tenant_id','shop_id','user_id','is_read'], true)) {
        $phN[]='?'; $typesN.='i'; $valsN[]=(int)$val;
      } else {
        $phN[]='?'; $typesN.='s'; $valsN[]=(string)$val;
      }
    }

    if ($colsN) {
      $sqlN="INSERT INTO notifications (".implode(',',$colsN).") VALUES (".implode(',',$phN).")";
      $stN=$conn->prepare($sqlN);
      if ($typesN !== '') $stN->bind_param($typesN, ...$valsN);
      $stN->execute();
      $stN->close();
    }
  }

  $conn->commit();

  /* ================= Tenta apagar PDF (não falha operação) ================= */
  $warn = null;
  if ($pdf_path !== '') {
    try {
      $projectRoot = realpath(dirname(__DIR__)); // pasta raiz do projeto (acima de /includes)
      $full = $pdf_path;

      // Se for relativo, resolve contra raiz
      if (!preg_match('~^(?:[a-zA-Z]:\\\\|/|\\\\)~', $full)) {
        $full = $projectRoot . DIRECTORY_SEPARATOR . ltrim($full, DIRECTORY_SEPARATOR);
      }

      $real = realpath($full);
      $isPdf = $real && preg_match('~\.pdf$~i', $real);
      $insideProject = $real && $projectRoot
        && strncmp($real, $projectRoot, strlen($projectRoot)) === 0;

      if ($real && $isPdf && $insideProject && file_exists($real)) {
        @unlink($real);
      }
    } catch (Throwable $e) {
      $warn = 'PDF não pôde ser removido.';
    }
  }

  $conn->close();

  echo json_encode(['ok' => true, 'warn' => $warn], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  if (isset($conn) && $conn instanceof mysqli) {
    try { $conn->rollback(); } catch (Throwable $_) {}
    try { $conn->close(); } catch (Throwable $_) {}
  }
  http_response_code(200);
  echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
