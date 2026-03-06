<?php
session_start();

// Se não houver sessão, tenta restaurar pelo cookie
if (!isset($_SESSION['usuario_logado'])) {
    if (!empty($_COOKIE['usuario_logado']) && !empty($_COOKIE['usuario_id'])) {
        $_SESSION['usuario_logado'] = $_COOKIE['usuario_logado'];
        $_SESSION['id']             = $_COOKIE['usuario_id'];
    } else {
        header("Location: index.php");
        exit();
    }
}

include "navbar.php";

// ===== Conexão v10 =====
$conn = new mysqli("localhost", "root", "", "v10");
if ($conn->connect_error) die("Erro: " . $conn->connect_error);

// ===== Helpers =====
function h($s) {
    return htmlspecialchars($s ?? "", ENT_QUOTES, 'UTF-8');
}

// normaliza preço BRL "1.234,56" → float
function precoNormalize($v) {
    $v = trim((string)$v);
    if ($v === "") return 0.0;

    // tira separador de milhar "." e troca "," por "."
    $v = str_replace('.', '', $v);
    $v = str_replace(',', '.', $v);
    return floatval($v);
}

function condicaoSanitize($v) {
    $v = strtolower(trim((string)$v));
    return ($v === "novo") ? "novo" : "usado"; // qualquer coisa diferente vira "usado"
}

// ===== UPLOAD DE FOTOS =====
// >>> agora usando a pasta /v10/images <<<
$uploadSubdir  = "images"; // pasta pública: http://localhost/v10/images
$uploadDir     = __DIR__ . "/" . $uploadSubdir . "/";
$uploadBaseUrl = "http://localhost/v10/" . $uploadSubdir . "/";

if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}
function salvarUploadFoto($fieldName, $modelo, $uploadDir, $uploadBaseUrl) {
    if (empty($_FILES[$fieldName]['name']) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $tmp  = $_FILES[$fieldName]['tmp_name'];
    $name = $_FILES[$fieldName]['name'];
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    // extensões permitidas
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        return null;
    }

    // base do nome: modelo "limpo"
    $base = preg_replace('/[^a-z0-9]+/i', '_', $modelo ?: 'celular');
    $base = trim($base, '_');
    if ($base === '') $base = 'celular';

    // gera sufixo único:
    // - inclui o nome do campo (foto / foto2)
    // - data/hora
    // - pedaço de um uniqid
    $unique = $fieldName . '_' . date('Ymd_His') . '_' . substr(uniqid('', true), -5);

    $file = $base . '_' . $unique . '.' . $ext;

    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $dest = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $file;

    if (move_uploaded_file($tmp, $dest)) {
        return rtrim($uploadBaseUrl, '/') . '/' . $file;
    }

    return null;
}

function formatGbField($v) {
    $v = trim((string)$v);
    if ($v === '') return '';

    // remove espaços pra facilitar
    $semEspaco = str_replace(' ', '', $v);

    // casa: 128, 128GB, 128gb
    if (preg_match('/^(\d+)(gb)?$/i', $semEspaco, $m)) {
        return $m[1] . 'GB';
    }

    // se vier com "gb" no final com espaço, força "GB"
    $v = preg_replace('/\s*gb$/i', 'GB', $v);

    return $v;
}

/**
 * Primeira letra maiúscula (UTF-8)
 */
function ucfirst_br($v) {
    $v = trim((string)$v);
    if ($v === '') return '';
    return mb_strtoupper(mb_substr($v, 0, 1, 'UTF-8'), 'UTF-8')
         . mb_substr($v, 1, null, 'UTF-8');
}

/**
 * Normaliza saúde da bateria: tira espaços e "%"
 * Ex.: "100%" → "100", " 94 % " → "94"
 */
function normalizeSaudeBateria($v) {
    $v = trim((string)$v);
    if ($v === '') return '';
    $v = str_replace([' ', '%'], '', $v);
    return $v;
}

// ====== Ações (add / update / delete) ======
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"])) {
    $acao = $_POST["acao"];

    // -------- ADICIONAR NOVO CELULAR --------
    if ($acao === "add") {
        $marca         = trim($_POST["marca"] ?? "");
        $modelo        = trim($_POST["modelo"] ?? "");
        $imei          = trim($_POST["imei"]  ?? "");

        // formata armazenamento e RAM → "128" / "128 gb" / "128gb" / "128 GB" → "128GB"
        $armazenamento = formatGbField($_POST["armazenamento"] ?? "");
        $ram           = formatGbField($_POST["ram"] ?? "");

        // cor e descrição: primeira letra maiúscula
        $cor           = ucfirst_br($_POST["cor"] ?? "");
        $descricao     = ucfirst_br($_POST["descricao"] ?? "");

        // condição, quantidade, valor
        $condicao      = condicaoSanitize($_POST["condicao"] ?? "usado");
        $quantidade    = max(0, intval($_POST["quantidade"] ?? 0));
        $valor         = precoNormalize($_POST["valor"] ?? "0");

        // saúde da bateria: remove "%"
        $saude         = normalizeSaudeBateria($_POST["saude_bateria"] ?? "");

        // lojista (emprestado) e status
        $emprestadoId = !empty($_POST["emprestado_para_cliente_id"])
            ? (int)$_POST["emprestado_para_cliente_id"]
            : null;

        $status = $emprestadoId ? 'emprestado' : 'em_estoque';

        // upload das fotos (opcionais)
        $foto_url   = salvarUploadFoto('foto',  $modelo, $uploadDir, $uploadBaseUrl);
        $foto_url_2 = salvarUploadFoto('foto2', $modelo, $uploadDir, $uploadBaseUrl);


        if ($modelo !== "" && $valor > 0) {
            $sql = "
                INSERT INTO celulares_estoque
                  (marca, modelo, imei, armazenamento, ram, cor, condicao,
                   quantidade, valor, descricao, saude_bateria, foto_url, foto_url_2,
                   status, emprestado_para_cliente_id)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ";
            $stmt = $conn->prepare($sql);
            // 15 parâmetros
            $stmt->bind_param(
                "sssssssssssssss",
                $marca,
                $modelo,
                $imei,
                $armazenamento,
                $ram,
                $cor,
                $condicao,
                $quantidade,
                $valor,
                $descricao,
                $saude,
                $foto_url,
                $foto_url_2,
                $status,
                $emprestadoId
            );

            $stmt->execute();
            $stmt->close();
        }


        header("Location: celulares.php?" . $_SERVER['QUERY_STRING']);
        exit;
    }

    // -------- EXCLUIR CELULAR --------
    if ($acao === "delete") {
        $id = intval($_POST["id"] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM celulares_estoque WHERE id = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: celulares.php?" . $_SERVER['QUERY_STRING']);
        exit;
    }

    // -------- ATUALIZAR CELULAR --------
    if ($acao === "update") {
        $id = intval($_POST["id"] ?? 0);
        if ($id > 0) {
            $marca         = trim($_POST["marca"] ?? "");
            $modelo        = trim($_POST["modelo"] ?? "");
            $imei          = trim($_POST["imei"]  ?? "");

            // normalizações iguais às do ADD
            $armazenamento = formatGbField($_POST["armazenamento"] ?? "");
            $ram           = formatGbField($_POST["ram"] ?? "");
            $cor           = ucfirst_br($_POST["cor"] ?? "");
            $descricao     = ucfirst_br($_POST["descricao"] ?? "");

            $condicao      = condicaoSanitize($_POST["condicao"] ?? "usado");
            $quantidade    = max(0, intval($_POST["quantidade"] ?? 0));
            $valor         = precoNormalize($_POST["valor"] ?? "0");
            // saúde da bateria sem "%"
            $saude         = normalizeSaudeBateria($_POST["saude_bateria"] ?? "");

            // lojista selecionado na linha + status
            $emprestadoId = !empty($_POST["emprestado_para_cliente_id"])
                ? (int)$_POST["emprestado_para_cliente_id"]
                : null;

            $statusAtual = $_POST["status_atual"] ?? 'em_estoque';

            if ($statusAtual === 'vendido') {
                // se já estiver vendido, não mexe
                $status = 'vendido';
            } else {
                $status = $emprestadoId ? 'emprestado' : 'em_estoque';
            }

            // começa com as fotos atuais
            $foto_url   = trim($_POST["foto_url_atual"] ?? "");
            $foto_url_2 = trim($_POST["foto2_url_atual"] ?? "");


            // se enviar novas fotos, substitui
            $novaFoto1 = salvarUploadFoto('foto',  $modelo, $uploadDir, $uploadBaseUrl);
            if ($novaFoto1 !== null) {
                $foto_url = $novaFoto1;
            }

            $novaFoto2 = salvarUploadFoto('foto2', $modelo, $uploadDir, $uploadBaseUrl);
            if ($novaFoto2 !== null) {
                $foto_url_2 = $novaFoto2;
            }

            if ($modelo !== "" && $valor > 0) {
                $sql = "
                    UPDATE celulares_estoque
                       SET marca         = ?,
                           modelo        = ?,
                           imei          = ?,
                           armazenamento = ?,
                           ram           = ?,
                           cor           = ?,
                           condicao      = ?,
                           quantidade    = ?,
                           valor         = ?,
                           descricao     = ?,
                           saude_bateria = ?,
                           foto_url      = ?,
                           foto_url_2    = ?,
                           status        = ?,
                           emprestado_para_cliente_id = ?
                     WHERE id = ?
                ";
                $stmt = $conn->prepare($sql);
                // 16 parâmetros
                $stmt->bind_param(
                    "ssssssssssssssss",
                    $marca,
                    $modelo,
                    $imei,
                    $armazenamento,
                    $ram,
                    $cor,
                    $condicao,
                    $quantidade,
                    $valor,
                    $descricao,
                    $saude,
                    $foto_url,
                    $foto_url_2,
                    $status,
                    $emprestadoId,
                    $id
                );

                $stmt->execute();
                $stmt->close();
            }

        }
        header("Location: celulares.php?" . $_SERVER['QUERY_STRING']);
        exit;
    }
}
// ====== Lojistas (clientes parceiros) ======
$lojistas = [];
$resCli = $conn->query("SELECT id, nome FROM clientes ORDER BY nome ASC");
while ($c = $resCli->fetch_assoc()) {
    $lojistas[] = $c;
}

// ====== Filtros ======
$busca     = isset($_GET["busca"]) ? trim($_GET["busca"]) : "";

// ====== Filtros ======
$busca     = isset($_GET["busca"]) ? trim($_GET["busca"]) : "";
$condicaoF = isset($_GET["condicao"]) ? strtolower(trim($_GET["condicao"])) : "";

// Monta where dinâmico
$whereParts = [];
$params     = [];
$types      = "";

// filtro condicao (novo / usado)
if ($condicaoF === "novo" || $condicaoF === "usado") {
    $whereParts[] = "LOWER(condicao) = ?";
    $params[] = $condicaoF;
    $types   .= "s";
}

// busca por marca / modelo / variante / armazenamento / cor / descricao
$tokens = array_values(array_filter(preg_split('/\s+/', $busca)));
if (count($tokens) > 0) {
    foreach ($tokens as $tk) {
        $re = '[[:<:]]' . preg_quote($tk, '/') . '[[:>:]]';
        $whereParts[] = "(
            marca REGEXP ? OR 
            modelo REGEXP ? OR 
            armazenamento REGEXP ? OR
            cor REGEXP ? OR
            descricao REGEXP ?
        )";
        $params[] = $re;
        $params[] = $re;
        $params[] = $re;
        $params[] = $re;
        $params[] = $re;
        $types   .= "sssss";
    }
}

$where = "";
if ($whereParts) {
    $where = "WHERE " . implode(" AND ", $whereParts);
}

$sql = "
SELECT
  c.id,
  c.marca,
  c.modelo,
  c.imei,
  c.armazenamento,
  c.ram,
  c.cor,
  c.condicao,
  c.quantidade,
  c.valor,
  c.descricao,
  c.saude_bateria,
  c.foto_url,
  c.foto_url_2,
  c.status,
  c.emprestado_para_cliente_id,
  cli.nome AS lojista_nome
FROM celulares_estoque c
LEFT JOIN clientes cli
       ON cli.id = c.emprestado_para_cliente_id
$where
ORDER BY c.condicao ASC, c.marca ASC, c.modelo ASC, c.armazenamento ASC, c.ram ASC, c.cor ASC, c.id ASC
";



$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

$celulares = [];
while ($row = $res->fetch_assoc()) {
    $celulares[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gerenciar Celulares</title>
<style>
* {
  box-sizing: border-box;
}
body {
  font-family: "Segoe UI", Tahoma, sans-serif;
  background: #add8ec;
  margin: 20px 0;
}

/* Título alinhado com o restante do conteúdo */
h1 {
  text-align: center;
  margin-bottom: 20px;
  font-weight: 600;
  color: #333;
  max-width: 1500px;
  margin-left: auto;
  margin-right: auto;
}

/* ============ CARD ADD ============ */
.card-add {
  max-width: 1500px;
  margin: 0 auto 25px auto;
  background: #fff;
  padding: 20px 20px 15px;
  border-radius: 10px;
  box-shadow: 0 4px 10px rgba(0,0,0,0.08);
}
.card-add h2 {
  margin-top: 0;
  margin-bottom: 15px;
  font-size: 20px;
  font-weight: 500;
  color: #444;
  text-align: center;
}
.card-add form {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  column-gap: 15px;
  row-gap: 10px;
  align-items: flex-end;
}
.card-add label {
  font-weight: 500;
  color: #555;
  margin-bottom: 4px;
  display: block;
  font-size: 13px;
}
.card-add input,
.card-add select {
  width: 100%;
  padding: 8px 10px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 13px;
  height: 36px;
}
.card-add .full {
  grid-column: 1 / 5;
}
.card-add .actions-add {
  grid-column: 1 / 5;
  display: flex;
  justify-content: flex-end;
  margin-top: 5px;
}
.card-add .actions-add button {
  padding: 8px 16px;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  cursor: pointer;
  background: #28a745;
  color: #fff;
  transition: background 0.3s, transform 0.1s;
}
.card-add .actions-add button:hover {
  background: #1e7e34;
  transform: translateY(-1px);
}

/* ============ FILTRO ============ */
.filtro {
  max-width: 1500px;
  margin: 0 auto 20px auto;
  background: #fff;
  padding: 12px 15px;
  border-radius: 8px;
  box-shadow: 0 3px 6px rgba(0,0,0,0.1);
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
}
.filtro input[type="text"] {
  flex: 1 1 350px;
  padding: 8px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 13px;
  height: 36px;
}
.filtro select {
  padding: 8px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 13px;
  height: 36px;
}
.filtro button {
  padding: 8px 14px;
  border: none;
  background: #007bff;
  color: white;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  height: 36px;
}
.btn-limpar {
  display: inline-block;
  padding: 8px 14px;
  background: #6c757d;
  color: white;
  text-decoration: none;
  border-radius: 6px;
  font-size: 13px;
  height: 36px;
  line-height: 20px;
}

/* ============ TABELA ============ */
.tabela-wrapper {
  max-width: 1500px;
  margin: 0 auto;
  width: 100%;
  overflow-x: auto;
}
.tabela-celulares {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 30px;
  box-shadow: 0 3px 8px rgba(0,0,0,0.1);
  border-radius: 8px;
  overflow: hidden;
  min-width: 1350px;
  background: #fff;
}
.tabela-celulares th {
  background: #007bff;
  color: white;
  padding: 8px;
  text-align: left;
  font-size: 13px;
  white-space: nowrap;
}
.tabela-celulares td {
  padding: 6px;
  font-size: 12px;
  vertical-align: middle;
}

.tabela-celulares td {
  padding: 6px;
  font-size: 12px;
  vertical-align: middle;
  background: transparent; /* td não pinta nada, só a linha */
}

/* linha ímpar: branco (linha inteira) */
.tabela-celulares tr:nth-child(odd) {
  background-color: #ffffff;
}

/* linha par: azul bem clarinho (linha inteira) */
.tabela-celulares tr:nth-child(even) {
  background-color: #e8f2ff; /* pode deixar mais forte se quiser */
}


.tabela-celulares input[type="text"],
.tabela-celulares input[type="number"],
.tabela-celulares select,
.tabela-celulares input[type="file"] {
  width: 100%;
  padding: 5px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 12px;
  height: 32px;
}

/* Larguras específicas para Foto e Ações (ajustadas) */
.tabela-celulares th:nth-child(13),
.tabela-celulares td:nth-child(13) {
  width: 230px;   /* Foto(s) */
}
.tabela-celulares th:nth-child(14),
.tabela-celulares td:nth-child(14) {
  width: 130px;   /* Ações */
  text-align: center;
}


/* célula de foto */
.foto-cell a {
  display: block;
  font-size: 11px;
  margin-top: 2px;
}

/* Ações */
.acoes {
  display: flex;
  gap: 6px;
  justify-content: center;
  align-items: center;
}
.acoes form {
  margin: 0;
}
.btn-salvar, .btn-deletar {
  border: none;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  cursor: pointer;
  font-size: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform 0.2s, opacity 0.2s;
}
.btn-salvar {
  background: #28a745;
  color: white;
}
.btn-salvar:hover { transform: scale(1.05); opacity: 0.9; }
.btn-deletar {
  background: #dc3545;
  color: white;
}
.btn-deletar:hover { transform: scale(1.05); opacity: 0.9; }

/* ======== RESPONSIVO ======== */
/* ============ RESPONSIVO (MOBILE) ============ */
@media (max-width: 768px) {
  body {
    margin: 0;
    padding: 10px 0;
    background: #add8ec;
  }

  h1 {
    max-width: 100%;
    padding: 0 10px;
    font-size: 20px;
    margin-bottom: 15px;
  }

  /* ---------- CARD ADD (formulário de cadastro) ---------- */
/* ---------- CARD ADD (formulário de cadastro) ---------- */
.card-add {
  max-width: 100%;
  width: calc(100% - 20px);   /* mesma largura visual dos outros cards */
  margin: 0 10px 20px 10px;   /* 10px de azul em cada lateral */
  padding: 15px 12px;
  border-radius: 10px;
  box-sizing: border-box;
}

.card-add h2 {
  font-size: 18px;
}

.card-add form {
  display: grid;
  grid-template-columns: 1fr;
  column-gap: 10px;
  row-gap: 8px;
  align-items: flex-end;
}

.card-add .full {
  grid-column: 1 / 2;
}

.card-add label {
  font-size: 12px;
}

.card-add input,
.card-add select {
  font-size: 13px;
  height: 34px;
  padding: 7px 9px;
}

.card-add .actions-add {
  grid-column: 1 / 2;
  justify-content: flex-end;
  margin-top: 10px;
}

.card-add .actions-add button {
  font-size: 13px;
  padding: 7px 14px;
}

  /* ---------- FILTRO ---------- */
  .filtro {
    max-width: 100%;
    width: calc(100% - 20px); /* mesma largura visual dos cards */
    margin: 0 10px 20px 10px; /* 10px de cada lado = borda azul igual */
    flex-direction: column;
    align-items: stretch;
    padding: 12px 12px;
    gap: 8px;
    box-sizing: border-box;
  }

  .filtro input[type="text"] {
    width: 100%;
    font-size: 13px;
    height: 38px;
    flex: 0 0 auto;   /* não esticar demais */
  }

  .filtro select,
  .filtro button,
  .btn-limpar {
    width: 100%;
    font-size: 13px;
    height: 38px;
    text-align: center;
  }



  /* ---------- WRAPPER DA TABELA (centralizado) ---------- */
  .tabela-wrapper {
    max-width: 100%;
    width: 100%;
    margin: 0 auto 10px auto; /* centraliza */
    padding: 0 10px;          /* azul igual dos dois lados */
    overflow-x: visible;
    box-sizing: border-box;
  }

  /* ---------- TABELA → CARDS ---------- */
  .tabela-celulares {
    border: none;
    box-shadow: none;
    background: transparent;
    min-width: 0;
    width: 100%;
  }

  .tabela-celulares thead {
    display: none; /* esconde cabeçalho no mobile */
  }

  /* Cada linha vira um card com grid e áreas fixas */
  .tabela-celulares tr {
    display: grid;
    grid-template-columns: 1fr 1fr;
    grid-template-areas:
      "marca modelo"
      "imei armazenamento"
      "ram cor"
      "condicao quantidade"
      "saude valor"
      "descricao descricao"
      "fotos acoes";
    gap: 6px 10px;
    margin-bottom: 10px;
    background: #ffffff;
    border-radius: 10px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    padding: 8px 10px;
    width: 100%;
    box-sizing: border-box;
  }

.tabela-celulares td {
  padding: 6px;
  font-size: 12px;
  vertical-align: middle;
  background: transparent;
}
/* linha ímpar: branco */
.tabela-celulares tr:nth-child(odd) {
  background-color: #ffffff;
}

/* linha par: azul bem clarinho */
.tabela-celulares tr:nth-child(even) {
  background-color: #e8f2ff; /* pode trocar por mais forte se quiser */
}


  .tabela-celulares td::before {
    content: attr(data-label);
    font-weight: 600;
    font-size: 10px;
    color: #666;
    margin-bottom: 2px;
  }

  .tabela-celulares input[type="text"],
  .tabela-celulares input[type="number"],
  .tabela-celulares select,
  .tabela-celulares input[type="file"] {
    font-size: 11px;
    height: 30px;
    padding: 3px 5px;
  }

  /* ---------- MAPEIA CADA CAMPO PARA UMA ÁREA ---------- */
  td[data-label="Marca"]          { grid-area: marca; }
  td[data-label="Modelo"]         { grid-area: modelo; }
  td[data-label="IMEI"]           { grid-area: imei; }
  td[data-label="Armazenamento"]  { grid-area: armazenamento; }
  td[data-label="RAM"]            { grid-area: ram; }
  td[data-label="Cor"]            { grid-area: cor; }
  td[data-label="Condição"]       { grid-area: condicao; }
  td[data-label="Quantidade"]     { grid-area: quantidade; }
  td[data-label="Saúde bat."]     { grid-area: saude; }
  td[data-label="Valor"]          { grid-area: valor; }
  td[data-label="Descrição"]      { grid-area: descricao; }
  td[data-label="Foto(s)"]        { grid-area: fotos; }
  td[data-label="Ações"]          { grid-area: acoes; }

  /* Fotos e ações lado a lado */
  .foto-cell {
    align-self: flex-start;
  }

  .acoes {
    display: flex;
    flex-direction: row;   /* botões lado a lado */
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-top: 0;
  }

  .foto-cell small {
    font-size: 11px;
  }

  .foto-cell a {
    font-size: 11px;
  }

  .btn-salvar,
  .btn-deletar {
    width: 30px;
    height: 30px;
    font-size: 15px;
  }

  /* Se quiser esconder algum campo no mobile:
  td[data-label="IMEI"] { display: none; }
  */
}

</style>

</head>
<body>

<h1>Gerenciar Celulares em Estoque</h1>

<!-- Card de cadastro de novo celular -->
<div class="card-add">
  <h2>Adicionar novo celular ao estoque</h2>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="acao" value="add">

    <div>
      <label>Marca</label>
      <input type="text" name="marca" placeholder="Ex.: Samsung, Apple, Xiaomi">
    </div>

    <div>
      <label>Modelo</label>
      <input type="text" name="modelo" required placeholder="Ex.: S24, iPhone 13, Redmi Note 14">
    </div>

    <div>
      <label>IMEI</label>
      <input type="text" name="imei" placeholder="Ex.: 123456789012345">
    </div>
    <div>
      <label>Armazenamento</label>
      <input type="text" name="armazenamento" placeholder="Ex.: 128GB, 256GB">
    </div>

    <div>
      <label>RAM</label>
      <input type="text" name="ram" placeholder="Ex.: 6GB, 8GB">
    </div>

    <div>
      <label>Cor</label>
      <input type="text" name="cor" placeholder="Ex.: Preto, Azul, Creme">
    </div>

    <div>
      <label>Condição</label>
      <select name="condicao">
        <option value="usado">Usado</option>
        <option value="novo">Novo</option>
      </select>
    </div>

    <div>
      <label>Quantidade em estoque</label>
      <input type="number" name="quantidade" min="0" value="1">
    </div>

    <div>
      <label>Aparelho está com:</label>
      <select name="emprestado_para_cliente_id">
        <option value="">Loja principal</option>
        <?php foreach ($lojistas as $cli): ?>
          <option value="<?= (int)$cli['id'] ?>"><?= h($cli['nome']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label>Valor (unitário)</label>
      <input type="text" name="valor" required placeholder="Ex.: 1499,90" oninput="this.value=this.value.replace(/[^0-9.,]/g,'')">
    </div>


    <div>
      <label>Saúde da bateria</label>
      <input type="text" name="saude_bateria" placeholder="Ex.: 100%, 94%">
    </div>

    <div class="full">
      <label>Descrição (opcional)</label>
      <input type="text" name="descricao" placeholder="Ex.: Acompanha nota, sem marcas, garantia 3 meses">
    </div>

    <div class="full">
      <label>Foto principal (opcional)</label>
      <input type="file" name="foto" accept="image/*">
    </div>

    <div class="full">
      <label>Foto secundária (opcional)</label>
      <input type="file" name="foto2" accept="image/*">
    </div>

    <div class="actions-add">
      <button type="submit">Salvar celular</button>
    </div>
  </form>
</div>

<!-- Filtros -->
<form method="get" class="filtro">
  <input type="text" name="busca" placeholder="🔎 Buscar (marca, modelo, cor, descrição...)" value="<?= h($busca) ?>">
  <select name="condicao">
    <option value="">Todos (novo e usado)</option>
    <option value="novo"  <?= $condicaoF === "novo"  ? "selected" : "" ?>>Somente novos</option>
    <option value="usado" <?= $condicaoF === "usado" ? "selected" : "" ?>>Somente usados</option>
  </select>
  <button type="submit">Filtrar</button>
  <a href="celulares.php" class="btn-limpar">Limpar</a>
</form>

<div class="tabela-wrapper">
<?php if (empty($celulares)): ?>
  <p><em>Nenhum celular encontrado.</em></p>
<?php else: ?>
  <table class="tabela-celulares">
    <thead>
    <tr>
<th>Marca</th>
<th>Modelo</th>
<th>IMEI</th>
<th>Armazenamento</th>
<th>RAM</th>
<th>Cor</th>
<th>Condição</th>
<th>Qtd</th>
<th>Saúde bat.</th>
<th>Valor</th>
<th>Descrição</th>
<th>Local</th>      <!-- NOVO -->
<th>Foto(s)</th>
<th>Ações</th>

    </tr>
    </thead>

    <tbody>
    <?php foreach ($celulares as $row):
      $cond = strtolower($row['condicao'] ?? '');
      $cond = ($cond === 'novo') ? 'novo' : 'usado';
    ?>
      <tr>
        <form method="post" enctype="multipart/form-data">
          <td data-label="Marca"><input type="text" name="marca" value="<?= h($row['marca']) ?>"></td>
          <td data-label="Modelo"><input type="text" name="modelo" value="<?= h($row['modelo']) ?>"></td>
          <td data-label="IMEI"><input type="text" name="imei"   value="<?= h($row['imei'])   ?>"></td>
          <td data-label="Armazenamento"><input type="text" name="armazenamento" value="<?= h($row['armazenamento']) ?>"></td>
          <td data-label="RAM"><input type="text" name="ram" value="<?= h($row['ram']) ?>"></td>
          <td data-label="Cor"><input type="text" name="cor" value="<?= h($row['cor']) ?>"></td>
          <td data-label="Condição">
            <select name="condicao">
              <option value="usado" <?= $cond === 'usado' ? 'selected' : '' ?>>Usado</option>
              <option value="novo"  <?= $cond === 'novo'  ? 'selected' : '' ?>>Novo</option>
            </select>
          </td>
          <td data-label="Qtd"><input type="number" name="quantidade" min="0" value="<?= (int)$row['quantidade'] ?>"></td>
          <td data-label="Saúde bat."><input type="text" name="saude_bateria" value="<?= h($row['saude_bateria']) ?>"></td>
          <td data-label="Valor"><input type="text" name="valor" value="<?= h(number_format((float)$row['valor'], 2, ',', '')) ?>" oninput="this.value=this.value.replace(/[^0-9.,]/g,'')"></td>
          <td data-label="Descrição"><input type="text" name="descricao" value="<?= h($row['descricao']) ?>"></td>
          <td data-label="Local">
            <?php
              $statusRow   = strtolower($row['status'] ?? 'em_estoque');
              $lojistaNome = trim($row['lojista_nome'] ?? '');
              $lojistaId   = (int)($row['emprestado_para_cliente_id'] ?? 0);
            ?>
            <select name="emprestado_para_cliente_id">
              <option value="">Loja principal</option>
              <?php foreach ($lojistas as $cli): ?>
                <option value="<?= (int)$cli['id'] ?>"
                  <?= $lojistaId === (int)$cli['id'] ? 'selected' : '' ?>>
                  <?= h($cli['nome']) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <small style="font-size:11px;display:block;margin-top:2px;">
              <?php
                if ($statusRow === 'vendido') {
                    echo 'Status: vendido';
                } elseif ($lojistaId > 0 && $lojistaNome !== '') {
                    echo 'Aparelho está com: ' . h($lojistaNome);
                } else {
                    echo 'Na loja principal';
                }
              ?>
            </small>

            <!-- manda o status atual pro PHP decidir o que fazer -->
            <input type="hidden" name="status_atual" value="<?= h($row['status'] ?? 'em_estoque') ?>">
          </td>

          <td data-label="Foto(s)" class="foto-cell">
            <!-- FOTO PRINCIPAL -->
            <small>Principal:</small>
            <input type="hidden" name="foto_url_atual" value="<?= h($row['foto_url']) ?>">
            <input type="file" name="foto" accept="image/*">
            <?php if (!empty($row['foto_url'])): ?>
              <a href="<?= h($row['foto_url']) ?>" target="_blank">Ver atual</a>
            <?php endif; ?>

            <!-- FOTO SECUNDÁRIA -->
            <small style="margin-top:4px;display:block;">Secundária:</small>
            <input type="hidden" name="foto2_url_atual" value="<?= h($row['foto_url_2']) ?>">
            <input type="file" name="foto2" accept="image/*">
            <?php if (!empty($row['foto_url_2'])): ?>
              <a href="<?= h($row['foto_url_2']) ?>" target="_blank">Ver atual 2</a>
            <?php endif; ?>
          </td>
          <td data-label="Ações" class="acoes">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <input type="hidden" name="acao" value="update">
            <button type="submit" class="btn-salvar">💾</button>
        </form>
        <form method="post" onsubmit="return confirm('Excluir este celular do estoque?')">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <input type="hidden" name="acao" value="delete">
            <button type="submit" class="btn-deletar">🗑️</button>
        </form>
          </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>

</body>
</html>
<?php
$conn->close();
?>
