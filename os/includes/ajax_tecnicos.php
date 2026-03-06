<?php
// includes/ajax_tecnicos.php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php'; 
require_once __DIR__ . '/mysqli.php';

header('Content-Type: application/json');

$tenant_id = require_tenant(); 
$action = $_REQUEST['action'] ?? '';

// Função para limpar acentos e caixa alta (para comparação)
function normalizar_nome($str) {
    $str = mb_strtolower(trim($str), 'UTF-8');
    $str = preg_replace('/[áàãâä]/u', 'a', $str);
    $str = preg_replace('/[éèêë]/u', 'e', $str);
    $str = preg_replace('/[íìîï]/u', 'i', $str);
    $str = preg_replace('/[óòõôö]/u', 'o', $str);
    $str = preg_replace('/[úùûü]/u', 'u', $str);
    $str = preg_replace('/[ç]/u', 'c', $str);
    return $str;
}

// 1. Listar Técnicos
if ($action === 'listar') {
    $stmt = $conn->prepare("SELECT id, nome FROM tecnicos WHERE tenant_id = ? AND ativo = 1 ORDER BY nome ASC");
    $stmt->bind_param('i', $tenant_id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    $lista = [];
    while ($row = $res->fetch_assoc()) {
        $lista[] = $row;
    }
    
    echo json_encode(['ok' => true, 'data' => $lista]);
    exit;
}

// 2. Criar ou Recuperar Técnico (Inteligente)
if ($action === 'criar') {
    $nomeRaw = trim($_POST['nome'] ?? '');
    
    if (empty($nomeRaw)) {
        echo json_encode(['ok' => false, 'msg' => 'Nome vazio']);
        exit;
    }

    // Busca todos para comparar nomes normalizados (evita "Joao" vs "João")
    $stmt = $conn->prepare("SELECT id, nome FROM tecnicos WHERE tenant_id = ?");
    $stmt->bind_param('i', $tenant_id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    $normNovo = normalizar_nome($nomeRaw);
    $existenteId = 0;

    while($row = $res->fetch_assoc()) {
        if (normalizar_nome($row['nome']) === $normNovo) {
            $existenteId = $row['id'];
            // Garante que está ativo
            $conn->query("UPDATE tecnicos SET ativo = 1 WHERE id = $existenteId");
            break;
        }
    }

    if ($existenteId > 0) {
        // Já existe, retorna o ID dele
        echo json_encode(['ok' => true, 'id' => $existenteId, 'novo' => false]);
        exit;
    }

    // Se não existe, cria
    $stmtIns = $conn->prepare("INSERT INTO tecnicos (tenant_id, nome, ativo) VALUES (?, ?, 1)");
    $stmtIns->bind_param('is', $tenant_id, $nomeRaw);
    
    if ($stmtIns->execute()) {
        echo json_encode(['ok' => true, 'id' => $stmtIns->insert_id, 'novo' => true]);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'Erro ao criar técnico']);
    }
    exit;
}

// 3. Salvar Vínculo na OS
if ($action === 'salvar') {
    $os_id = (int)($_POST['os_id'] ?? 0);
    $tecnico_id = (int)($_POST['tecnico_id'] ?? 0);

    if ($os_id <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'ID OS inválido']);
        exit;
    }

    $techVal = ($tecnico_id > 0) ? $tecnico_id : null;

    $stmt = $conn->prepare("UPDATE ordens_servico SET tecnico_id = ? WHERE id = ? AND tenant_id = ?");
    $stmt->bind_param('iii', $techVal, $os_id, $tenant_id);
    
    if ($stmt->execute()) {
        echo json_encode(['ok' => true]);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'Erro ao atualizar OS']);
    }
    exit;
}

echo json_encode(['ok' => false, 'msg' => 'Ação inválida']);