<?php
// api/excluir_produto.php
session_start();

if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    echo json_encode(['success' => false, 'error' => 'Acesso negado']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$host = 'localhost'; $db = 'vitrine_kids'; $user = 'root'; $pass = ''; 
$mysqli = new mysqli($host, $user, $pass, $db);

if ($mysqli->connect_error) { echo json_encode(['success'=>false]); exit; }

$id = intval($_POST['id']);

if($id > 0) {
    // Deleta do banco
    $sql = "DELETE FROM bolsas WHERE id = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'ID inválido']);
}
$mysqli->close();
?>