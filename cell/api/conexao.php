<?php
// api/conexao.php

$servername = "localhost";
$username   = "root"; // Confirme se seu usuário é root
$password   = "";     // Confirme sua senha
$dbname     = "v10";  // Confirme se o nome do banco é v10 mesmo

// Criar conexão
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexão
if ($conn->connect_error) {
    // Retorna erro JSON se falhar, para o app entender
    die(json_encode(['success' => false, 'error' => 'Falha na conexão DB: ' . $conn->connect_error]));
}

// OBRIGATÓRIO: Define charset para aceitar acentos
$conn->set_charset('utf8mb4');
?>