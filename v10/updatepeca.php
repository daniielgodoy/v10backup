<?php
// updatepeca.php — v10 (itens + categorias)
$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "v10";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// ----- Entrada (GET/POST) -----
$method = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;

$id            = isset($method["id"]) ? intval($method["id"]) : 0;
$marca         = isset($method["marca"]) ? trim($method["marca"]) : "";
$modelo        = isset($method["modelo"]) ? trim($method["modelo"]) : "";
$qualidade     = isset($method["qualidade"]) ? trim($method["qualidade"]) : "";
$preco         = isset($method["preco"]) ? (string)$method["preco"] : "0";
$categoria_id  = isset($method["categoria_id"]) ? intval($method["categoria_id"]) : 0;
$categoria_nome= isset($method["categoria"]) ? trim($method["categoria"]) : "";

// Normaliza preço "99,90" -> 99.90
$preco = preg_replace("/[^0-9.,]/", "", $preco);
$preco = str_replace(",", ".", $preco);
$preco = floatval($preco);

// Validações básicas
if ($id <= 0) {
    echo "<script>alert('ID inválido.'); window.location.href='pecas.php';</script>";
    exit;
}
if ($modelo === "" || $preco <= 0) {
    echo "<script>alert('Modelo e preço são obrigatórios.'); window.location.href='pecas.php';</script>";
    exit;
}

// Resolve categoria_id se vier por nome
if ($categoria_id <= 0 && $categoria_nome !== "") {
    $stmt = $conn->prepare("SELECT id FROM categorias WHERE nome = ?");
    $stmt->bind_param("s", $categoria_nome);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$r) {
        echo "<script>alert('Categoria não encontrada: ".htmlspecialchars($categoria_nome, ENT_QUOTES)."'); window.location.href='pecas.php';</script>";
        exit;
    }
    $categoria_id = intval($r["id"]);
}

// Monta SQL dinamicamente (só altera a categoria se enviada)
if ($categoria_id > 0) {
    $sql  = "UPDATE itens SET categoria_id=?, marca=?, modelo=?, qualidade=?, preco=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo "<script>alert('Erro na preparação: ".$conn->error."'); window.location.href='pecas.php';</script>";
        exit;
    }
    $stmt->bind_param("isssdi", $categoria_id, $marca, $modelo, $qualidade, $preco, $id);
} else {
    $sql  = "UPDATE itens SET marca=?, modelo=?, qualidade=?, preco=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo "<script>alert('Erro na preparação: ".$conn->error."'); window.location.href='pecas.php';</script>";
        exit;
    }
    $stmt->bind_param("sssdi", $marca, $modelo, $qualidade, $preco, $id);
}

if ($stmt->execute()) {
    echo "<script>alert('Peça atualizada com sucesso!'); window.location.href='pecas.php';</script>";
} else {
    echo "<script>alert('Erro ao atualizar peça: ".htmlspecialchars($stmt->error, ENT_QUOTES)."'); window.location.href='pecas.php';</script>";
}

$stmt->close();
$conn->close();
