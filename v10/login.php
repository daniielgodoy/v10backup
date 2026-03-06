<?php
// Iniciar a sessão
session_start();

// Incluir o arquivo de conexão ao banco de dados
require('mysqli.php');

// Verificar se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = $_POST['usuario'];
    $senha = $_POST['senha'];

    // Query SQL para verificar se o usuário e a senha existem
    $sql = "SELECT * FROM `login` WHERE `user` = ? AND `senha` = ?";
    $stmt = $conn->prepare($sql);

    // Verificar se a preparação da consulta foi bem-sucedida
    if ($stmt === false) {
        die("Erro na preparação da consulta: " . $conn->error);
    }

    // Associar os parâmetros da consulta
    $stmt->bind_param("ss", $usuario, $senha);
    $stmt->execute();
    $result = $stmt->get_result();

    // Verificar se o usuário foi encontrado
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // Armazenar informações na sessão
        $_SESSION['usuario_logado'] = $row['user'];  
        $_SESSION['id'] = $row['id']; 

        // 🔹 Criar cookie automático válido por 30 dias
        setcookie("usuario_logado", $row['user'], time() + (86400 * 30), "/");
        setcookie("usuario_id", $row['id'], time() + (86400 * 30), "/");

        // Redirecionar para pedidos.php
        header("Location: pedidos.php");
        exit();

    } else {
        // Mostrar mensagem de erro e redirecionar para a página de login
        echo "<script>alert('Usuário ou senha incorretos.'); window.location.href = 'index.php';</script>";
    }
}
$conn->close();
?>
