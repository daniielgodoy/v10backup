<?php
// api/bolsas_estoque.php

header('Content-Type: application/json; charset=utf-8');

// CONFIGURAÇÃO DO BANCO DE DADOS
$host = 'localhost';
$db   = 'vitrine_kids';
$user = 'root';      // Seu usuário do banco
$pass = '';          // Sua senha do banco

$mysqli = new mysqli($host, $user, $pass, $db);

if ($mysqli->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Erro de conexão SQL: ' . $mysqli->connect_error]);
    exit;
}

$mysqli->set_charset("utf8mb4");

// Busca ordenada
$sql = "SELECT * FROM bolsas ORDER BY destaque DESC, id DESC";
$result = $mysqli->query($sql);

$data = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
$row['id'] = (int)$row['id'];
    $row['valor'] = (float)$row['valor'];
    
    // NOVOS CAMPOS
    $row['valor_parcelado'] = (float)$row['valor_parcelado'];
    $row['parcelas'] = (int)$row['parcelas'];
    
// ... linhas existentes ...
    $row['cor_1'] = $row['cor_1'] ?? ''; 
    $row['cor_2'] = $row['cor_2'] ?? null;

    // --- ADICIONE ESTA LINHA ---
    $row['classificacao'] = $row['classificacao'] ?? ''; 
    // ---------------------------

    // Se o título vier vazio do banco...
    $row['titulo'] = $row['titulo'] ?? '';
    // ... restante do código ...

        $row['quantidade'] = (int)$row['quantidade'];
        $row['destaque'] = (bool)$row['destaque'];
        
        $data[] = $row;
    }
}

echo json_encode(['success' => true, 'data' => $data]);

$mysqli->close();
?>