<?php
// api/salvar_produto.php
session_start();

// 1. VERIFICAÇÃO DE SEGURANÇA
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acesso negado.']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

// 2. CONFIGURAÇÃO DO BANCO
$host = 'localhost';
$db   = 'vitrine_kids';
$user = 'root'; 
$pass = ''; 

$mysqli = new mysqli($host, $user, $pass, $db);
$mysqli->set_charset("utf8mb4");

if ($mysqli->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Erro DB: ' . $mysqli->connect_error]);
    exit;
}

// 3. CONFIGURAÇÃO DOS CAMINHOS DE IMAGEM
$pastaRaiz = dirname(__DIR__); 
$pastaFisica = $pastaRaiz . '/images/'; 
$caminhoVisual = 'images/';            

if (!is_dir($pastaFisica)) {
    mkdir($pastaFisica, 0777, true);
}

// 4. FUNÇÃO DE UPLOAD
function uploadFoto($fileInputName, $pastaFisica, $caminhoVisual) {
    if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES[$fileInputName]['name'], PATHINFO_EXTENSION);
        $novoNome = uniqid('img_') . '.' . $ext;
        
        if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $pastaFisica . $novoNome)) {
            return $caminhoVisual . $novoNome; 
        }
    }
    return null;
}

// Processa Uploads
$f1 = uploadFoto('foto1', $pastaFisica, $caminhoVisual);
$f2 = uploadFoto('foto2', $pastaFisica, $caminhoVisual);
$f3 = uploadFoto('foto3', $pastaFisica, $caminhoVisual);
$f4 = uploadFoto('foto4', $pastaFisica, $caminhoVisual);

// 5. RECEBE E TRATA DADOS (COM PROTEÇÃO TRIM)
// O trim() remove espaços do início e do fim antes de salvar
$titulo          = trim($_POST['titulo'] ?? ''); 
$personagem      = trim($_POST['personagem'] ?? 'Genérico');
$modelo          = trim($_POST['modelo'] ?? 'Modelo Padrão');
$tipo            = trim($_POST['tipo'] ?? 'avulso');
$estilo          = trim($_POST['estilo'] ?? 'outros');

// --- LÓGICA DE CORES ---
$inputCor1 = $_POST['cor_1'] ?? '';
$inputCor2 = $_POST['cor_2'] ?? '';

// Função para padronizar (Primeira letra Maiúscula)
function padronizarCor($c) {
    $c = trim($c); // Remove espaços aqui também
    if(empty($c)) return null;
    return ucfirst(strtolower($c));
}

$cor_1 = padronizarCor($inputCor1);
$cor_2 = padronizarCor($inputCor2);

// Monta a string "cor" antiga para manter compatibilidade no banco
$corLegado = $cor_1;
if ($cor_1 && $cor_2) {
    $corLegado .= " e " . $cor_2;
} elseif (!$cor_1 && $cor_2) {
    // Caso raro onde preencheu só a cor 2
    $corLegado = $cor_2;
}
// ------------------------------

$valor           = floatval(str_replace(',', '.', $_POST['valor'] ?? '0'));
$valor_parcelado = floatval(str_replace(',', '.', $_POST['valor_parcelado'] ?? '0'));
$parcelas        = intval($_POST['parcelas'] ?? 1);

$qtd             = intval($_POST['quantidade'] ?? 1);
$destaque        = intval($_POST['destaque'] ?? 0);
$descricao       = trim($_POST['descricao'] ?? ''); // Trim adicionado aqui também

// 6. INSERE NO BANCO DE DADOS
$sql = "INSERT INTO bolsas (
            titulo, personagem, modelo, tipo, estilo, 
            cor, cor_1, cor_2, 
            valor, valor_parcelado, parcelas, 
            quantidade, destaque, descricao, 
            foto1, foto2, foto3, foto4, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'error' => 'Erro na preparação SQL: ' . $mysqli->error]);
    exit;
}

// Bind Param:
// 8 strings (tit, per, mod, tip, est, corLegado, c1, c2)
// 2 doubles (val, val_parc)
// 3 ints (parc, qtd, dest)
// 5 strings (desc, f1, f2, f3, f4)
$stmt->bind_param("ssssssssddiiisssss", 
    $titulo, $personagem, $modelo, $tipo, $estilo, 
    $corLegado, $cor_1, $cor_2, 
    $valor, $valor_parcelado, $parcelas, 
    $qtd, $destaque, $descricao,
    $f1, $f2, $f3, $f4
);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true, 
        'msg' => 'Produto cadastrado com sucesso!', 
        'id' => $stmt->insert_id
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Erro ao salvar: ' . $stmt->error]);
}

$stmt->close();
$mysqli->close();
?>