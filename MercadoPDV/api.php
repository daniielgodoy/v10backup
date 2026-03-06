<?php
// api.php
header('Content-Type: application/json');
require_once 'db.php'; // Inclui a conexão com o MariaDB via PDO

$action = $_GET['action'] ?? '';

// ==========================================
// REQUISIÇÕES POST (Salvar, Atualizar, Cancelar)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // 1. FINALIZAR VENDA (Carrinho de Compras)
    if ($action === 'create_sale') {
        if (!$data || empty($data['items'])) {
            echo json_encode(['success' => false, 'message' => 'A venda está vazia.']);
            exit;
        }
        
        $items = $data['items'];
        $payment_method = $data['payment_method'] ?? 'Dinheiro';
        $global_discount = (float)($data['global_discount'] ?? 0.0);

        // Recalcula totais no backend por segurança (evita adulteração no JS do celular)
        $subtotal = 0; 
        $items_count = 0;
        foreach ($items as $item) {
            $subtotal += ($item['qty'] * $item['price']);
            $items_count += $item['qty'];
        }
        $total = max(0, $subtotal - $global_discount);
        $now = date('Y-m-d H:i:s');

        try {
            $pdo->beginTransaction();
            
            // Grava a venda na tabela 'sales'
            $stmt = $pdo->prepare("INSERT INTO sales (created_at, total, items_count, status, payment_method, discount) VALUES (?, ?, ?, 'ATIVA', ?, ?)");
            $stmt->execute([$now, $total, $items_count, $payment_method, $global_discount]);
            $sale_id = $pdo->lastInsertId();

            // Grava os produtos na tabela 'sale_items'
            $stmtItem = $pdo->prepare("INSERT INTO sale_items (sale_id, barcode, product_name, qty, unit_price, line_total, original_price) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($items as $item) {
                $line_total = $item['qty'] * $item['price'];
                $orig_price = $item['original_price'] ?? $item['price'];
                $stmtItem->execute([
                    $sale_id, 
                    $item['barcode'], 
                    $item['name'], 
                    $item['qty'], 
                    $item['price'], 
                    $line_total, 
                    $orig_price
                ]);
            }
            
            $pdo->commit();
            
            // Retorna o sucesso imediato para o celular. 
            // O arquivo robo_impressora.py fará a impressão lendo o banco de dados localmente.
            echo json_encode([
                'success' => true, 
                'sale_id' => $sale_id, 
                'total' => $total, 
                'created_at' => $now
            ]);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Erro ao salvar no banco de dados: ' . $e->getMessage()]);
        }
        exit;
    }

    // 2. CADASTRAR OU ATUALIZAR PRODUTO
    if ($action === 'upsert_product') {
        try {
            // Se o código já existir, ele apenas atualiza o nome e preço
            $stmt = $pdo->prepare("INSERT INTO products (barcode, name, price, active) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE name = VALUES(name), price = VALUES(price), active = 1");
            $stmt->execute([$data['barcode'], $data['name'], $data['price']]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) { 
            echo json_encode(['success' => false, 'message' => $e->getMessage()]); 
        }
        exit;
    }

    // 3. CANCELAR OU REABRIR VENDA (Gestão)
    if ($action === 'toggle_status') {
        try {
            $newStatus = $data['status'] === 'ATIVA' ? 'CANCELADA' : 'ATIVA';
            $stmt = $pdo->prepare("UPDATE sales SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $data['id']]);
            echo json_encode(['success' => true, 'new_status' => $newStatus]);
        } catch (Exception $e) { 
            echo json_encode(['success' => false, 'message' => $e->getMessage()]); 
        }
        exit;
    }
}

// ==========================================
// REQUISIÇÕES GET (Consultas de Dados)
// ==========================================

// 4. BUSCAR PRODUTO PELO CÓDIGO DE BARRAS (Scanner)
if ($action === 'get_product') {
    $barcode = $_GET['barcode'] ?? '';
    $stmt = $pdo->prepare("SELECT barcode, name, price FROM products WHERE barcode = ? AND active = 1 LIMIT 1");
    $stmt->execute([$barcode]);
    $product = $stmt->fetch();
    
    if ($product) {
        echo json_encode(['success' => true, 'product' => $product]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

// 5. CARREGAR DADOS DO DASHBOARD DE VENDAS
if ($action === 'get_dashboard') {
    $ini = !empty($_GET['ini']) ? $_GET['ini'] : date('Y-m-d', strtotime('-30 days'));
    $fim = !empty($_GET['fim']) ? $_GET['fim'] : date('Y-m-d');

    // Consulta de faturamento agrupado por dia
    $stmt = $pdo->prepare("SELECT DATE(created_at) AS day, SUM(total) AS total_day, COUNT(*) AS sales_count FROM sales WHERE (status = 'ATIVA' OR status IS NULL) AND DATE(created_at) >= ? AND DATE(created_at) <= ? GROUP BY DATE(created_at) ORDER BY day DESC");
    $stmt->execute([$ini, $fim]);
    $daily = $stmt->fetchAll();

    // Consulta dos 20 produtos que mais geraram receita
    $stmt2 = $pdo->prepare("SELECT i.barcode, i.product_name AS name, SUM(i.qty) AS qty_sum, SUM(i.line_total) AS revenue FROM sale_items i JOIN sales s ON i.sale_id = s.id WHERE (s.status = 'ATIVA' OR s.status IS NULL) AND DATE(s.created_at) >= ? AND DATE(s.created_at) <= ? GROUP BY i.barcode, i.product_name ORDER BY revenue DESC LIMIT 20");
    $stmt2->execute([$ini, $fim]);
    $top = $stmt2->fetchAll();

    echo json_encode(['success' => true, 'daily' => $daily, 'top' => $top]);
    exit;
}

// 6. BUSCAR HISTÓRICO DE VENDAS (Filtros de data e status)
if ($action === 'search_sales') {
    $ini = !empty($_GET['ini']) ? $_GET['ini'] : '2000-01-01';
    $fim = !empty($_GET['fim']) ? $_GET['fim'] : '2100-01-01';
    $status = $_GET['status'] ?? 'TODAS';
    
    $sql = "SELECT id, created_at, total, IFNULL(status, 'ATIVA') as status, IFNULL(payment_method, 'Dinheiro') as payment_method FROM sales WHERE DATE(created_at) >= ? AND DATE(created_at) <= ?";
    $params = [$ini, $fim];

    if ($status !== 'TODAS') {
        $sql .= " AND IFNULL(status, 'ATIVA') = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY id DESC LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode(['success' => true, 'sales' => $stmt->fetchAll()]);
    exit;
}

// 7. DETALHES DE UMA VENDA ESPECÍFICA (Itens do cupom antigo)
if ($action === 'get_sale_details') {
    $id = $_GET['id'] ?? 0;
    
    // Cabeçalho da venda
    $stmt = $pdo->prepare("SELECT id, created_at, total, IFNULL(status, 'ATIVA') as status, IFNULL(payment_method, 'Dinheiro') as payment_method, IFNULL(discount, 0.0) as discount FROM sales WHERE id = ?");
    $stmt->execute([$id]);
    $sale = $stmt->fetch();

    // Itens da venda
    $stmt2 = $pdo->prepare("SELECT barcode, product_name AS name, qty, unit_price AS price, line_total FROM sale_items WHERE sale_id = ?");
    $stmt2->execute([$id]);
    $items = $stmt2->fetchAll();

    echo json_encode(['success' => true, 'sale' => $sale, 'items' => $items]);
    exit;
}

// Retorno padrão caso enviem uma 'action' inexistente
echo json_encode(['success' => false, 'message' => 'Ação inválida ou não especificada na API.']);
?>