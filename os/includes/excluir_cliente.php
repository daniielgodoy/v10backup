<?php
/* includes/excluir_cliente.php */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');

/* Zera buffers pra garantir JSON puro */
if (function_exists('ob_get_level')) {
  while (ob_get_level() > 0) { @ob_end_clean(); }
}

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
function hasTable(mysqli $c, string $tab): bool {
  $t = $c->real_escape_string($tab);
  $r = $c->query("SHOW TABLES LIKE '{$t}'");
  return ($r && $r->num_rows > 0);
}
function hasCol(mysqli $c, string $tab, string $col): bool {
  $t = $c->real_escape_string($tab);
  $c2 = $c->real_escape_string($col);
  $r = $c->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c2}'");
  return ($r && $r->num_rows > 0);
}
/* cláusula opcional tenant/shop */
function scope_clause(bool $hasTenant, bool $hasShop, int $tenant_id, ?int $shop_id, string &$types, array &$params): string {
  $sql = "";
  if ($hasTenant) { $sql .= " AND tenant_id=?"; $types.='i'; $params[]=$tenant_id; }
  if ($hasShop) {
    if ($shop_id === null) {
      $sql .= " AND shop_id IS NULL";
    } else {
      $sql .= " AND shop_id=?"; $types.='i'; $params[]=$shop_id;
    }
  }
  return $sql;
}

/* ========= Contexto ========= */
$tenant_id = require_tenant();
$shop_id   = current_shop_id(); // pode ser null

$TAB = 'clientes';
if (!hasTable($conn, $TAB)) {
  json_exit(['ok'=>false,'msg'=>"Tabela '{$TAB}' não encontrada."], 500);
}

$hasTenant = hasCol($conn, $TAB, 'tenant_id');
$hasShop   = hasCol($conn, $TAB, 'shop_id');

/**
 * Modo:
 * - delete (padrão)
 * - anonymize (se FK travar, anonimiza)
 */
$mode = strtolower(trim((string)($_POST['mode'] ?? 'delete'))); // delete|anonymize

/* aceita id por POST (preferido) ou GET */
$id = 0;
if (isset($_POST['id'])) $id = (int)$_POST['id'];
elseif (isset($_GET['id'])) $id = (int)$_GET['id'];

if ($id <= 0) {
  json_exit(['ok'=>false,'msg'=>'ID inválido.'], 400);
}

try {
  /* ====== 1) Confere se existe no escopo ====== */
  $types = "i";
  $params = [$id];
  $scope = scope_clause($hasTenant, $hasShop, (int)$tenant_id, $shop_id, $types, $params);

  $sqlCheck = "SELECT id, nome, telefone, cpf FROM `{$TAB}` WHERE id=? {$scope} LIMIT 1";
  $st = $conn->prepare($sqlCheck);
  $st->bind_param($types, ...$params);
  $st->execute();
  $cli = $st->get_result()->fetch_assoc();
  $st->close();

  if (!$cli) {
    json_exit(['ok'=>false,'msg'=>'Cliente não encontrado para esta loja/empresa.'], 404);
  }

  $cli_nome = (string)($cli['nome'] ?? '');
  $cli_tel  = (string)($cli['telefone'] ?? '');
  $cli_cpf  = (string)($cli['cpf'] ?? '');

  /* ====== 2) Tenta excluir ====== */
  $typesD = "i";
  $paramsD = [$id];
  $scopeD = scope_clause($hasTenant, $hasShop, (int)$tenant_id, $shop_id, $typesD, $paramsD);

  $sqlDel = "DELETE FROM `{$TAB}` WHERE id=? {$scopeD}";
  $stDel = $conn->prepare($sqlDel);

  try {
    $stDel->bind_param($typesD, ...$paramsD);
    $stDel->execute();
    $aff = (int)($stDel->affected_rows ?? 0);
    $stDel->close();

    if ($aff > 0) {
      /* 🔔 Notificação site */
      try {
        notif_create(
          $conn,
          (int)$tenant_id,
          $shop_id !== null ? (int)$shop_id : null,
          null,
          'cliente_delete',
          'Cliente excluído',
          $cli_nome . ($cli_tel ? " • {$cli_tel}" : ""),
          'clientes.php',
          ['cliente_id'=>$id,'nome'=>$cli_nome,'cpf'=>$cli_cpf ?: null]
        );
      } catch (Throwable $ignore) {}

      json_exit(['ok'=>true]);
    }

    json_exit(['ok'=>false,'msg'=>'Nada para excluir (escopo diferente).']);

  } catch (mysqli_sql_exception $e) {
    $stDel->close();

    /* FK 1451 */
    if ((int)$e->getCode() === 1451 || stripos($e->getMessage(), 'foreign key constraint') !== false) {

      if ($mode !== 'anonymize') {
        json_exit([
          'ok'=>false,
          'msg'=>'Cliente possui vínculos (ex.: OS). Não é possível excluir. Envie mode=anonymize para anonimizar.'
        ], 409);
      }

      /* ====== 3) Anonimiza ====== */
      $conn->begin_transaction();

      $sets = [];
      if (hasCol($conn,$TAB,'nome'))        $sets[] = "nome = CONCAT('[EXCLUIDO #', id, ']')";
      if (hasCol($conn,$TAB,'cpf'))         $sets[] = "cpf = NULL";
      if (hasCol($conn,$TAB,'telefone'))    $sets[] = "telefone = NULL";
      if (hasCol($conn,$TAB,'email'))       $sets[] = "email = NULL";
      if (hasCol($conn,$TAB,'cep'))         $sets[] = "cep = NULL";
      if (hasCol($conn,$TAB,'logradouro'))  $sets[] = "logradouro = NULL";
      if (hasCol($conn,$TAB,'numero'))      $sets[] = "numero = NULL";
      if (hasCol($conn,$TAB,'complemento')) $sets[] = "complemento = NULL";
      if (hasCol($conn,$TAB,'bairro'))      $sets[] = "bairro = NULL";
      if (hasCol($conn,$TAB,'cidade'))      $sets[] = "cidade = NULL";
      if (hasCol($conn,$TAB,'uf'))          $sets[] = "uf = NULL";
      if (hasCol($conn,$TAB,'observacao'))  $sets[] = "observacao = CONCAT(COALESCE(observacao,''),' [anonimizado em ', NOW(), ']')";

      if (!$sets) {
        $conn->rollback();
        json_exit(['ok'=>false,'msg'=>'Nenhuma coluna válida para anonimizar.'], 500);
      }

      $typesA = "i";
      $paramsA = [$id];
      $scopeA = scope_clause($hasTenant, $hasShop, (int)$tenant_id, $shop_id, $typesA, $paramsA);

      $sqlAnon = "UPDATE `{$TAB}` SET ".implode(', ', $sets)." WHERE id=? {$scopeA} LIMIT 1";
      $stA = $conn->prepare($sqlAnon);
      $stA->bind_param($typesA, ...$paramsA);
      $stA->execute();
      $affA = (int)($stA->affected_rows ?? 0);
      $stA->close();

      if ($affA <= 0) {
        $conn->rollback();
        json_exit(['ok'=>false,'msg'=>'Não foi possível anonimizar o cliente.'], 500);
      }

      $conn->commit();

      /* 🔔 Notificação site */
      try {
        notif_create(
          $conn,
          (int)$tenant_id,
          $shop_id !== null ? (int)$shop_id : null,
          null,
          'cliente_anonymize',
          'Cliente anonimizado',
          $cli_nome . ' (tinha vínculos)',
          'clientes.php',
          ['cliente_id'=>$id,'nome_old'=>$cli_nome,'cpf_old'=>$cli_cpf ?: null]
        );
      } catch (Throwable $ignore) {}

      json_exit(['ok'=>true,'anonymized'=>true]);
    }

    throw $e; // erro SQL não-FK
  }

} catch (Throwable $e) {
  json_exit(['ok'=>false,'msg'=>$e->getMessage()], 500);
} finally {
  if (isset($conn) && $conn instanceof mysqli) { @$conn->close(); }
}
