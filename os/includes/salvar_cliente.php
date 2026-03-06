<?php
declare(strict_types=1);

/**
 * includes/salvar_cliente.php
 * Entrada: POST com campos de cliente.
 * Saída: JSON { ok: bool, id?: int, msg?: string }
 */

header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';
require_once __DIR__ . '/notify_lib.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

date_default_timezone_set('America/Sao_Paulo');

/* limpa buffers antes de responder JSON */
if (function_exists('ob_get_level') && ob_get_level()) { @ob_clean(); }

/* ========= Helpers ========= */
function json_exit(array $payload, int $http = 200): void {
  http_response_code($http);
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  exit;
}
function only_digits(string $s): string {
  $r = preg_replace('/\D+/', '', $s);
  return $r === null ? '' : $r;
}
function null_if_empty($s): ?string {
  $s = trim((string)($s ?? ''));
  return ($s === '') ? null : $s;
}
function hasTable(mysqli $c, string $tab): bool {
  $tabEsc = $c->real_escape_string($tab);
  $r = $c->query("SHOW TABLES LIKE '{$tabEsc}'");
  return $r && $r->num_rows > 0;
}
function hasCol(mysqli $c, string $tab, string $col): bool {
  $tabEsc = $c->real_escape_string($tab);
  $colEsc = $c->real_escape_string($col);
  $r = $c->query("SHOW COLUMNS FROM `{$tabEsc}` LIKE '{$colEsc}'");
  return $r && $r->num_rows > 0;
}

try {
  /* ===== Contexto do tenant/loja ===== */
  $tenant_id = require_tenant();          // obrigatório
  $shop_id   = current_shop_id();         // pode ser null

  $TAB = 'clientes';
  if (!hasTable($conn, $TAB)) {
    json_exit(['ok'=>false,'msg'=>"Tabela '{$TAB}' não encontrada."], 500);
  }

  $has_tenant = hasCol($conn, $TAB, 'tenant_id');
  $has_shop   = hasCol($conn, $TAB, 'shop_id');

  /* ===== Captura & normalização ===== */
  $nome       = trim((string)($_POST['nome'] ?? ''));
  $cpf_raw    = trim((string)($_POST['cpf'] ?? ''));
  $tel_raw    = trim((string)($_POST['telefone'] ?? ''));
  $email      = trim((string)($_POST['email'] ?? ''));
  $cep_raw    = trim((string)($_POST['cep'] ?? ''));
  $logradouro = trim((string)($_POST['logradouro'] ?? ''));
  $numero     = trim((string)($_POST['numero'] ?? ''));
  $bairro     = trim((string)($_POST['bairro'] ?? ''));
  $cidade     = trim((string)($_POST['cidade'] ?? ''));
  $uf         = strtoupper(trim((string)($_POST['uf'] ?? '')));

  $complemento = null_if_empty($_POST['complemento'] ?? null);
  $observacao  = null_if_empty($_POST['observacao']  ?? null);

  if ($nome === '') {
    json_exit(['ok'=>false, 'msg'=>'Nome é obrigatório.'], 400);
  }

  $cpf      = only_digits($cpf_raw);     // pode ficar vazio
  $telefone = only_digits($tel_raw);
  $cep      = only_digits($cep_raw);
  $uf       = $uf !== '' ? $uf : null;

  /* ===== Pré-checagem de duplicidade CPF no escopo ===== */
  if ($cpf !== '' && hasCol($conn, $TAB, 'cpf')) {
    $where = "cpf = ?";
    $types = "s";
    $vals  = [$cpf];

    if ($has_tenant) { $where .= " AND tenant_id = ?"; $types .= "i"; $vals[] = (int)$tenant_id; }

    if ($has_shop) {
      if ($shop_id === null) {
        $where .= " AND shop_id IS NULL";
      } else {
        $where .= " AND shop_id = ?";
        $types .= "i";
        $vals[] = (int)$shop_id;
      }
    }

    $sqlDup = "SELECT id FROM `{$TAB}` WHERE {$where} LIMIT 1";
    $stDup  = $conn->prepare($sqlDup);
    $stDup->bind_param($types, ...$vals);
    $stDup->execute();
    $stDup->bind_result($foundId);
    if ($stDup->fetch()) {
      $stDup->close();
      json_exit([
        'ok'  => false,
        'msg' => 'Já existe um cliente com esse CPF nesta loja.',
        'id'  => (int)$foundId
      ], 409);
    }
    $stDup->close();
  }

  /* ===== INSERT dinâmico ===== */
  $cols = []; $ph = []; $typesI = ''; $valsI = [];

  if ($has_tenant) { $cols[]='`tenant_id`'; $ph[]='?'; $typesI.='i'; $valsI[]=(int)$tenant_id; }
  if ($has_shop)   { $cols[]='`shop_id`';   $ph[]='?'; $typesI.='i'; $valsI[]=$shop_id !== null ? (int)$shop_id : null; }

  $map = [
    'nome'        => $nome,
    'cpf'         => $cpf !== '' ? $cpf : null,
    'telefone'    => $telefone !== '' ? $telefone : null,
    'email'       => $email !== '' ? $email : null,
    'cep'         => $cep !== '' ? $cep : null,
    'logradouro'  => $logradouro !== '' ? $logradouro : null,
    'numero'      => $numero !== '' ? $numero : null,
    'complemento' => $complemento,
    'bairro'      => $bairro !== '' ? $bairro : null,
    'cidade'      => $cidade !== '' ? $cidade : null,
    'uf'          => $uf,
    'observacao'  => $observacao,
    'data_cadastro' => date('Y-m-d H:i:s'),
  ];

  foreach ($map as $col => $val) {
    if (!hasCol($conn, $TAB, $col)) continue;

    $cols[] = "`{$col}`";
    if ($val === null) {
      $ph[] = "NULL";
      continue;
    }

    // quase tudo string
    $ph[] = "?";
    $typesI .= "s";
    $valsI[] = (string)$val;
  }

  if (!$cols) {
    throw new RuntimeException("Nenhuma coluna válida para inserir em '{$TAB}'.");
  }

  $sql = "INSERT INTO `{$TAB}` (".implode(',', $cols).") VALUES (".implode(',', $ph).")";
  $st  = $conn->prepare($sql);

  if ($typesI !== '') {
    $st->bind_param($typesI, ...$valsI);
  }

  $st->execute();
  $novo_id = (int)$st->insert_id;
  $st->close();

  /* ===== 🔔 Notificação do site ===== */
  try {
    $titulo = "Novo cliente cadastrado";
    $sub    = $nome . ($telefone ? " • {$telefone}" : "");
    notif_create(
      $conn,
      (int)$tenant_id,
      $shop_id !== null ? (int)$shop_id : null,
      null, // broadcast
      'cliente_new',
      $titulo,
      $sub,
      "clientes.php?open=".$novo_id,
      [
        'cliente_id' => $novo_id,
        'nome'       => $nome,
        'cpf'        => $cpf ?: null,
      ]
    );
  } catch (Throwable $ignore) {}

  json_exit(['ok'=>true, 'id'=>$novo_id]);

} catch (Throwable $e) {
  // duplicidade (1062)
  if ((int)$e->getCode() === 1062) {
    json_exit([
      'ok'=>false,
      'msg'=>'CPF já cadastrado (conflito de índice). Recomendo UNIQUE por (tenant_id, shop_id, cpf).'
    ], 409);
  }

  json_exit(['ok'=>false, 'msg'=>'Erro ao salvar cliente: '.$e->getMessage()], 500);

} finally {
  if (isset($conn) && $conn instanceof mysqli) $conn->close();
}
