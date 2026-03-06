<?php
/* includes/atualizar_cliente.php */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

/* Zera QUALQUER buffer para garantir JSON puro */
if (function_exists('ob_get_level')) {
  while (ob_get_level() > 0) { @ob_end_clean(); }
}
@ini_set('display_errors', '0');

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/mysqli.php';
require_once __DIR__ . '/notify_lib.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

date_default_timezone_set('America/Sao_Paulo');

/* ========= Helpers ========= */
function json_exit(array $payload, int $http = 200): void {
  http_response_code($http);
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  exit;
}
function v($s): ?string {
  if ($s === null) return null;
  $s = trim((string)$s);
  return ($s === '') ? null : $s;
}
function only_digits($s): ?string {
  $s = v($s);
  if ($s === null) return null;
  $r = preg_replace('/\D+/', '', $s);
  return ($r === null || $r === '') ? null : $r;
}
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

try {
  /* ===== Contexto tenant/loja ===== */
  $tenant_id = require_tenant();     // obrigatório
  $shop_id   = current_shop_id();    // pode ser null

  $TAB = 'clientes';
  if (!hasTable($conn, $TAB)) {
    json_exit(['ok'=>false,'msg'=>"Tabela '{$TAB}' não encontrada."], 500);
  }

  $has_tenant = hasCol($conn, $TAB, 'tenant_id');
  $has_shop   = hasCol($conn, $TAB, 'shop_id');

  /* ===== Entrada ===== */
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  if ($id <= 0) json_exit(['ok'=>false,'msg'=>'ID inválido.'], 400);

  /* ===== Carrega cliente atual (escopo) ===== */
  $typesChk = 'i';
  $paramsChk = [$id];
  $whereChk = "id=?";

  if ($has_tenant) { $whereChk .= " AND tenant_id=?"; $typesChk.='i'; $paramsChk[]=(int)$tenant_id; }
  if ($has_shop) {
    if ($shop_id === null) $whereChk .= " AND shop_id IS NULL";
    else { $whereChk .= " AND shop_id=?"; $typesChk.='i'; $paramsChk[]=(int)$shop_id; }
  }

  $stChk = $conn->prepare("SELECT id, nome, cpf FROM `{$TAB}` WHERE {$whereChk} LIMIT 1");
  $stChk->bind_param($typesChk, ...$paramsChk);
  $stChk->execute();
  $cur = $stChk->get_result()->fetch_assoc();
  $stChk->close();

  if (!$cur) {
    json_exit(['ok'=>false,'msg'=>'Cliente não encontrado neste tenant/loja.'], 404);
  }

  $old_nome = (string)($cur['nome'] ?? '');
  $old_cpf  = (string)($cur['cpf']  ?? '');

  /* ===== Normaliza campos enviados ===== */
  $nome       = v($_POST['nome']       ?? null);
  $cpf        = only_digits($_POST['cpf'] ?? null);
  $telefone   = only_digits($_POST['telefone'] ?? null);
  $email      = v($_POST['email']      ?? null);
  $cep        = only_digits($_POST['cep'] ?? null);
  $logradouro = v($_POST['logradouro'] ?? null);
  $numero     = v($_POST['numero']     ?? null);
  $complemento= v($_POST['complemento']?? null);
  $bairro     = v($_POST['bairro']     ?? null);
  $cidade     = v($_POST['cidade']     ?? null);
  $uf         = v($_POST['uf']         ?? null);
  if ($uf !== null) $uf = strtoupper($uf);
  $observacao = v($_POST['observacao'] ?? null);

  if ($nome === null) {
    json_exit(['ok'=>false,'msg'=>'Nome é obrigatório.'], 400);
  }

  /* ===== Checa CPF duplicado no escopo (exceto ele mesmo) ===== */
  if ($cpf !== null && $cpf !== '' && hasCol($conn, $TAB, 'cpf')) {
    $whereDup = "cpf=? AND id<>?";
    $typesDup = "si";
    $paramsDup = [$cpf, $id];

    if ($has_tenant) { $whereDup .= " AND tenant_id=?"; $typesDup.='i'; $paramsDup[]=(int)$tenant_id; }
    if ($has_shop) {
      if ($shop_id === null) $whereDup .= " AND shop_id IS NULL";
      else { $whereDup .= " AND shop_id=?"; $typesDup.='i'; $paramsDup[]=(int)$shop_id; }
    }

    $stDup = $conn->prepare("SELECT id FROM `{$TAB}` WHERE {$whereDup} LIMIT 1");
    $stDup->bind_param($typesDup, ...$paramsDup);
    $stDup->execute();
    $dup = $stDup->get_result()->fetch_assoc();
    $stDup->close();

    if ($dup) {
      json_exit(['ok'=>false,'msg'=>'CPF já cadastrado nesta loja/empresa.'], 409);
    }
  }

  /* ===== UPDATE dinâmico ===== */
  $sets = [];
  $typesU = '';
  $valsU = [];

  $map = [
    'nome'        => $nome,
    'cpf'         => ($cpf !== null && $cpf !== '') ? $cpf : null,
    'telefone'    => ($telefone !== null && $telefone !== '') ? $telefone : null,
    'email'       => $email,
    'cep'         => ($cep !== null && $cep !== '') ? $cep : null,
    'logradouro'  => $logradouro,
    'numero'      => $numero,
    'complemento' => $complemento,
    'bairro'      => $bairro,
    'cidade'      => $cidade,
    'uf'          => $uf,
    'observacao'  => $observacao,
  ];

  foreach ($map as $col => $val) {
    if (!hasCol($conn, $TAB, $col)) continue;
    $sets[] = "`{$col}`=?";
    $typesU .= 's';
    $valsU[] = $val; // pode ser null (mysqli manda NULL)
  }

  // se tiver atualizado_em/updated_at, atualiza
  if (hasCol($conn, $TAB, 'updated_at')) {
    $sets[] = "`updated_at`=NOW()";
  } elseif (hasCol($conn, $TAB, 'atualizado_em')) {
    $sets[] = "`atualizado_em`=NOW()";
  }

  if (!$sets) {
    json_exit(['ok'=>false,'msg'=>'Nenhuma coluna válida para atualizar.'], 400);
  }

  $whereUp = "id=?";
  $typesU .= 'i';
  $valsU[] = $id;

  if ($has_tenant) { $whereUp .= " AND tenant_id=?"; $typesU.='i'; $valsU[]=(int)$tenant_id; }
  if ($has_shop) {
    if ($shop_id === null) $whereUp .= " AND shop_id IS NULL";
    else { $whereUp .= " AND shop_id=?"; $typesU.='i'; $valsU[]=(int)$shop_id; }
  }

  $sqlUp = "UPDATE `{$TAB}` SET ".implode(', ', $sets)." WHERE {$whereUp} LIMIT 1";
  $stUp = $conn->prepare($sqlUp);
  $stUp->bind_param($typesU, ...$valsU);
  $stUp->execute();
  $aff = $stUp->affected_rows;
  $stUp->close();

  /* ===== 🔔 Notificação do site ===== */
  try {
    $titulo = "Cliente atualizado";
    $sub    = $nome . ($telefone ? " • {$telefone}" : "");
    notif_create(
      $conn,
      (int)$tenant_id,
      $shop_id !== null ? (int)$shop_id : null,
      null, // broadcast
      'cliente_update',
      $titulo,
      $sub,
      "clientes.php?open=".$id,
      [
        'cliente_id' => $id,
        'nome_old'   => $old_nome,
        'nome_new'   => $nome,
        'cpf_old'    => $old_cpf ?: null,
        'cpf_new'    => $cpf ?: null,
      ]
    );
  } catch (Throwable $ignore) {}

  json_exit(['ok'=>true, 'affected'=>$aff]);

} catch (mysqli_sql_exception $e) {
  if ((int)$e->getCode() === 1062) {
    json_exit(['ok'=>false,'msg'=>'CPF já cadastrado nesta loja/empresa.'], 409);
  }
  json_exit(['ok'=>false,'msg'=>$e->getMessage()], 500);

} catch (Throwable $e) {
  json_exit(['ok'=>false,'msg'=>$e->getMessage()], 500);

} finally {
  if (isset($conn) && $conn instanceof mysqli) { @$conn->close(); }
}
