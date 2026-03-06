<?php
// api/editar_produto.php
session_start();

// Verifica login
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    echo json_encode(['success' => false, 'error' => 'Acesso negado']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$host = 'localhost'; $db = 'vitrine_kids'; $user = 'root'; $pass = ''; 
$mysqli = new mysqli($host, $user, $pass, $db);
$mysqli->set_charset("utf8mb4");

if ($mysqli->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Erro Conexão']);
    exit;
}

$id = intval($_POST['id']);
if(!$id) { echo json_encode(['success'=>false,'error'=>'ID Inválido']); exit; }

// Recebe dados
$titulo = $_POST['titulo'] ?? '';
$personagem = $_POST['personagem'] ?? '';
$modelo = $_POST['modelo'] ?? '';
$tipo = $_POST['tipo'] ?? 'avulso';
$estilo = $_POST['estilo'] ?? 'outros';

// Padroniza Cores
function padronizarCor($c) { return ucfirst(strtolower(trim($c))); }
$cor_1 = padronizarCor($_POST['cor_1'] ?? '');
$cor_2 = padronizarCor($_POST['cor_2'] ?? '');

// Remonta a string legado
$corLegado = $cor_1;
if ($cor_1 && $cor_2) $corLegado .= " e " . $cor_2;
elseif (!$cor_1 && $cor_2) $corLegado = $cor_2;

$valor = floatval($_POST['valor']);
$valor_parcelado = floatval($_POST['valor_parcelado']);
$parcelas = intval($_POST['parcelas']);
$qtd = intval($_POST['quantidade']);
$destaque = intval($_POST['destaque']);
$descricao = $_POST['descricao'] ?? '';

$sql = "UPDATE bolsas SET 
        titulo=?, personagem=?, modelo=?, tipo=?, estilo=?, 
        cor=?, cor_1=?, cor_2=?, 
        valor=?, valor_parcelado=?, parcelas=?, 
        quantidade=?, destaque=?, descricao=? 
        WHERE id=?";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param("ssssssssddiiisi", 
    $titulo, $personagem, $modelo, $tipo, $estilo,
    $corLegado, $cor_1, $cor_2,
    $valor, $valor_parcelado, $parcelas,
    $qtd, $destaque, $descricao,
    $id
);

if($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}
$mysqli->close();
?>