<?php
// includes/atualizar_os.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');

date_default_timezone_set('America/Sao_Paulo');

try {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['ok'=>false,'msg'=>'Método inválido.']);
    exit;
  }

  /* ================== Sessão / Auth contexto ================== */
  if (session_status() !== PHP_SESSION_ACTIVE) session_start();

  $tenant_id = null;
  $shop_id   = null;
  $user_id   = (int)($_SESSION['user_id'] ?? 0);
  $role      = (string)($_SESSION['role'] ?? 'member');

  if (is_file(__DIR__ . '/auth_guard.php')) {
    require_once __DIR__ . '/auth_guard.php';
    if (function_exists('require_tenant')) $tenant_id = require_tenant();
    if (function_exists('current_shop_id')) $shop_id = current_shop_id();
  }

  require_once __DIR__ . '/mysqli.php';
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  $conn->set_charset('utf8mb4');
  $conn->query("SET time_zone = '-03:00'");

  $dbg = isset($_GET['dbg']) ? 1 : 0;

  $id    = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  $campo = (string)($_POST['campo'] ?? '');
  $valor = $_POST['valor'] ?? '';

  if ($id <= 0 || $campo === '') {
    echo json_encode(['ok'=>false,'msg'=>'Parâmetros inválidos (id/campo).']);
    exit;
  }

  /* ================== Helpers schema ================== */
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

  /* ================== Whitelist ================== */
  $permitidos = [
    'nome','cpf','telefone','endereco','modelo','servico','observacao',
    'data_entrada','hora_entrada','status','senha_padrao','senha_escrita',
    
    // CORRIGIDO: Nome exato da coluna no banco
    'pagamento_momento', 

    // valores
    'valor_total','valor_dinheiro_pix','valor_cartao',
    'valor_pix','valor_dinheiro','valor_credito','valor_debito',

    // pagamento/resumo
    'metodo_pagamento','pago',

    // outros
    'pdf_path'
  ];

  if (!in_array($campo, $permitidos, true)) {
    echo json_encode(['ok'=>false,'msg'=>'Campo não permitido.']);
    exit;
  }

  /* ================== Utilidades ================== */
  $tbl = 'ordens_servico';
  if (!hasTable($conn, $tbl)) {
    echo json_encode(['ok'=>false,'msg'=>"Tabela '{$tbl}' não encontrada."]);
    exit;
  }

  $hasTenant   = hasCol($conn, $tbl, 'tenant_id');
  $hasShop     = hasCol($conn, $tbl, 'shop_id');
  $hasAtualiza = hasCol($conn, $tbl, 'atualizado_em');

  $status_validos  = ['pendente','em_andamento','concluido','cancelado','aguardando_retirada','orcamento'];
  $metodos_validos = ['pix','dinheiro','credito','debito','outro','desconhecido','misto',''];

  $normaliza_brl = static function($txt): string {
    if ($txt === '' || $txt === null) return '0.00';
    $txt = trim((string)$txt);
    $txt = preg_replace('/[^0-9,\.\-]/', '', $txt);

    $temVirg  = strpos($txt, ',') !== false;
    $temPonto = strpos($txt, '.') !== false;

    if ($temVirg && $temPonto) {
      $txt = str_replace('.', '', $txt);
      $txt = str_replace(',', '.', $txt);
    } elseif ($temVirg) {
      $txt = str_replace(',', '.', $txt);
    }

    $num = (float)$txt;
    return number_format($num, 2, '.', '');
  };

  $norm_status = static function($s) use ($status_validos): string {
    $s = strtolower(trim((string)$s));
    return in_array($s, $status_validos, true) ? $s : 'pendente';
  };

  $norm_metodo = static function($m) use ($metodos_validos): string {
    $m = strtolower(trim((string)$m));
    $aliases = [
      'cartao de credito' => 'credito',
      'cartao credito'    => 'credito',
      'cartao de débito'  => 'debito',
      'cartao debito'     => 'debito',
      'cartao'            => 'credito'
    ];
    $m = $aliases[$m] ?? $m;
    return in_array($m, $metodos_validos, true) ? $m : '';
  };

  $money_fields = [
    'valor_total','valor_dinheiro_pix','valor_cartao',
    'valor_pix','valor_dinheiro','valor_credito','valor_debito',
    'pago'
  ];

  /* ================== WHERE dinâmico (id + tenant/shop) ================== */
  $where = "id = ?";
  $typesWhere = 'i';
  $argsWhere  = [$id];

  if ($hasTenant && $tenant_id !== null) {
    $where .= " AND tenant_id = ?";
    $typesWhere .= 'i';
    $argsWhere[] = (int)$tenant_id;
  }
  if ($hasShop && $shop_id !== null) {
    $where .= " AND shop_id = ?";
    $typesWhere .= 'i';
    $argsWhere[] = (int)$shop_id;
  }

  /* ================== Carrega snapshot ANTES ================== */
  $selOld = "SELECT
               id, nome, telefone, modelo, servico, status,
               COALESCE(valor_total,0) AS valor_total,
               COALESCE(metodo_pagamento,'') AS metodo_pagamento,
               COALESCE(pago,0) AS pago,
               `$campo` AS campo_val
             FROM {$tbl}
             WHERE {$where}
             LIMIT 1";

  $stOld = $conn->prepare($selOld);
  $stOld->bind_param($typesWhere, ...$argsWhere);
  $stOld->execute();
  $oldRow = $stOld->get_result()->fetch_assoc();
  $stOld->close();

  if (!$oldRow) {
    echo json_encode(['ok'=>false,'msg'=>'OS não encontrada neste tenant/loja.'], JSON_UNESCAPED_UNICODE);
    exit;
  }

  $oldCampoVal = $oldRow['campo_val'];

  /* ================== Bind do valor novo ================== */
  $bindType = null;
  $bindVal  = null;
  $retornoValor = null;

  if (in_array($campo, $money_fields, true)) {
    $valorNorm = $normaliza_brl($valor);
    $bindType = 'd';
    $bindVal  = (float)$valorNorm;
    $retornoValor = $valorNorm;

  } elseif ($campo === 'status') {
    $v = $norm_status($valor);
    $bindType = 's';
    $bindVal  = $v;
    $retornoValor = $v;

  } elseif ($campo === 'metodo_pagamento') {
    $v = $norm_metodo($valor);
    if ($v === '') {
      $bindType = null;
      $bindVal = null;
      $retornoValor = null;
    } else {
      $bindType = 's';
      $bindVal  = $v;
      $retornoValor = $v;
    }

  } else {
    // CORRIGIDO: Nome exato na lista de nullables
    $nullable_fields = ['observacao','pdf_path','senha_escrita','senha_padrao','endereco','pagamento_momento'];
    $v = trim((string)$valor);

    if (in_array($campo, $nullable_fields, true) && $v === '') {
      $bindType = null;
      $bindVal = null;
      $retornoValor = null;
    } else {
      $bindType = 's';
      $bindVal  = $v;
      $retornoValor = $v;
    }
  }

  /* ================== Executa UPDATE ================== */
  if ($bindType === null) {
    $sql = "UPDATE {$tbl} SET `{$campo}` = NULL"
         . ($hasAtualiza ? ", atualizado_em = NOW()" : "")
         . " WHERE {$where}";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($typesWhere, ...$argsWhere);
  } else {
    $sql = "UPDATE {$tbl} SET `{$campo}` = ?"
         . ($hasAtualiza ? ", atualizado_em = NOW()" : "")
         . " WHERE {$where}";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($bindType . $typesWhere, $bindVal, ...$argsWhere);
  }

  $okExec = $stmt->execute();
  $errNo  = $stmt->errno;
  $errStr = $stmt->error;
  $aff    = $stmt->affected_rows;
  $stmt->close();

  if (!$okExec || $errNo) {
    echo json_encode(['ok'=>false,'msg'=>'Falha no UPDATE','sql_error'=>$errStr], JSON_UNESCAPED_UNICODE);
    exit;
  }

  /* ================== Snapshot atualizado ================== */
  // CORRIGIDO: Coluna pagamento_momento adicionada ao SELECT
  $sel = "SELECT 
            id, nome, telefone, modelo, servico, status, pago, metodo_pagamento, pagamento_momento,
            COALESCE(valor_total,0)          AS valor_total,
            COALESCE(valor_pix,0)            AS valor_pix,
            COALESCE(valor_dinheiro,0)       AS valor_dinheiro,
            COALESCE(valor_credito,0)        AS valor_credito,
            COALESCE(valor_debito,0)         AS valor_debito,
            COALESCE(valor_dinheiro_pix,0)   AS valor_dinheiro_pix,
            COALESCE(valor_cartao,0)         AS valor_cartao,
            COALESCE(pdf_path,'')            AS pdf_path"
         . ($hasAtualiza ? ", atualizado_em" : "")
         . " FROM {$tbl} WHERE {$where} LIMIT 1";

  $stmt2 = $conn->prepare($sel);
  $stmt2->bind_param($typesWhere, ...$argsWhere);
  $stmt2->execute();
  $row = $stmt2->get_result()->fetch_assoc() ?: [];
  $stmt2->close();

  // normaliza saída numérica
  foreach ([
    'valor_total','valor_pix','valor_dinheiro','valor_credito','valor_debito',
    'valor_dinheiro_pix','valor_cartao','pago'
  ] as $k) {
    if (array_key_exists($k, $row)) {
      $row[$k] = number_format((float)$row[$k], 2, '.', '');
    }
  }

  /* ================== NOTIFICAÇÕES (só se mudou algo importante) ================== */
  function insert_notification(mysqli $conn, array $data): void {
    if (!hasTable($conn, 'notifications')) return;

    $cols = []; $ph = []; $types = ''; $vals = [];

    $map = [
      'tenant_id' => $data['tenant_id'] ?? null,
      'shop_id'   => $data['shop_id']   ?? null,
      'user_id'   => $data['user_id']   ?? null,
      'type'      => $data['type']      ?? 'generic',
      'title'     => $data['title']     ?? '',
      'message'   => $data['message']   ?? '',
      'url'       => $data['url']       ?? null,
      'is_read'   => $data['is_read']   ?? 0,
      'created_at'=> $data['created_at']?? date('Y-m-d H:i:s'),
      'meta_json' => $data['meta_json'] ?? null,
    ];

    foreach ($map as $col => $val) {
      if (!hasCol($conn, 'notifications', $col)) continue;
      $cols[] = "`{$col}`";

      if ($val === null) {
        $ph[] = "NULL";
        continue;
      }

      if (in_array($col, ['tenant_id','shop_id','user_id','is_read'], true)) {
        $ph[]='?'; $types.='i'; $vals[]=(int)$val;
      } else {
        $ph[]='?'; $types.='s'; $vals[]=(string)$val;
      }
    }

    if (!$cols) return;

    $sql = "INSERT INTO notifications (".implode(',', $cols).") VALUES (".implode(',', $ph).")";
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$vals);
    $st->execute();
    $st->close();
  }

  function should_notify(string $campo): bool {
    return in_array($campo, [
      'status','valor_total','metodo_pagamento','pago',
      'modelo','servico','telefone','nome',
      'valor_dinheiro_pix','valor_cartao'
    ], true);
  }

  $newCampoVal = $row[$campo] ?? $retornoValor;

  $changed = false;
  if (in_array($campo, ['valor_total','valor_dinheiro_pix','valor_cartao','pago'], true)) {
    $changed = (float)$oldCampoVal !== (float)$newCampoVal;
  } else {
    $changed = (string)$oldCampoVal !== (string)$newCampoVal;
  }

  if ($changed && should_notify($campo)) {
    $osId   = (int)($row['id'] ?? $id);
    $nomeC  = (string)($row['nome'] ?? '');
    $modelo = (string)($row['modelo'] ?? '');
    $serv   = (string)($row['servico'] ?? '');

    $title = '';
    $msg   = '';
    $type  = 'os_update';

    switch ($campo) {
      case 'status':
        $type  = 'os_status';
        $title = "Status da OS #{$osId}";
        $msg   = "OS #{$osId} mudou de '{$oldCampoVal}' para '{$newCampoVal}'.";
        break;

      case 'valor_total':
        $type  = 'os_value';
        $title = "Valor da OS #{$osId}";
        $msg   = "OS #{$osId} teve valor alterado de R$ "
               . number_format((float)$oldCampoVal,2,',','.')
               . " para R$ "
               . number_format((float)$newCampoVal,2,',','.');
        break;

      case 'valor_dinheiro_pix':
      case 'valor_cartao':
        $type  = 'os_value';
        $title = "Valores da OS #{$osId}";
        $msg   = "OS #{$osId} teve '{$campo}' atualizado.";
        break;

      case 'metodo_pagamento':
        $type  = 'os_payment';
        $title = "Pagamento da OS #{$osId}";
        $msg   = "Método de pagamento da OS #{$osId} mudou: '{$oldCampoVal}' → '{$newCampoVal}'.";
        break;

      case 'pago':
        $type  = 'os_payment';
        $title = "Pago da OS #{$osId}";
        $msg   = "Valor pago da OS #{$osId} atualizado para R$ "
               . number_format((float)$newCampoVal,2,',','.');
        break;

      case 'modelo':
      case 'servico':
      case 'telefone':
      case 'nome':
        $type  = 'os_update';
        $title = "OS #{$osId} atualizada";
        $msg   = "OS #{$osId} ({$modelo} / {$serv}) teve '{$campo}' atualizado.";
        break;

      default:
        $type  = 'os_update';
        $title = "OS #{$osId} atualizada";
        $msg   = "Campo '{$campo}' foi atualizado na OS #{$osId}.";
    }

    insert_notification($conn, [
      'tenant_id' => $tenant_id,
      'shop_id'   => $shop_id,
      'user_id'   => $user_id ?: null,
      'type'      => $type,
      'title'     => $title,
      'message'   => $msg,
      'url'       => "os.php?id={$osId}",
      'is_read'   => 0,
      'meta_json' => json_encode([
        'os_id'   => $osId,
        'campo'   => $campo,
        'old'     => $oldCampoVal,
        'new'     => $newCampoVal,
        'modelo'  => $modelo,
        'servico' => $serv,
        'nome'    => $nomeC
      ], JSON_UNESCAPED_UNICODE),
    ]);
  }

  $conn->close();

  $resp = [
    'ok'    => true,
    'campo' => $campo,
    'valor' => $retornoValor,
    'data'  => $row
  ];

  if ($dbg) {
    $resp['debug'] = [
      'id'=>$id,'campo'=>$campo,'posted_val'=>$valor,
      'old_val'=>$oldCampoVal,'new_val'=>$newCampoVal,'changed'=>$changed,
      'where'=>$where,'where_types'=>$typesWhere,'where_args'=>$argsWhere,
      'hasTenant'=>$hasTenant,'hasShop'=>$hasShop,'hasAtualizadoEm'=>$hasAtualiza,
      'affected_rows'=>$aff,
      'money_fields'=>$money_fields
    ];
  }

  echo json_encode($resp, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  echo json_encode(['ok'=>false,'msg'=>'Erro: '.$e->getMessage()], JSON_UNESCAPED_UNICODE);
}