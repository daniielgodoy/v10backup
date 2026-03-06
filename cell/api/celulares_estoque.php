<?php
// api/celulares_estoque.php
// Endpoint JSON para a vitrine de celulares do sistema V10

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// Permite somente GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error'   => 'Método não permitido. Use GET.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Conexão com o banco v10
// AJUSTE esse caminho conforme sua estrutura
require_once __DIR__ . '/conexao.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

// Helpers
function get_param(string $name, $default = null): ?string {
    if (!isset($_GET[$name])) {
        return $default;
    }
    return trim((string)$_GET[$name]);
}

function parse_list_param(?string $value): array {
    if ($value === null || $value === '') {
        return [];
    }
    $parts = array_map('trim', explode(',', $value));
    $parts = array_filter($parts, fn($v) => $v !== '');
    $parts = array_values(array_unique($parts));
    return $parts;
}

// ========= Parâmetros =========
$q          = get_param('q', '');
$condicao   = get_param('condicao', ''); // novo | usado
$marca      = get_param('marca', '');
$precoMin   = get_param('preco_min', '');
$precoMax   = get_param('preco_max', '');

$armazenamentos = parse_list_param(get_param('armazenamento', ''));
$rams           = parse_list_param(get_param('ram', ''));
$cores          = parse_list_param(get_param('cor', ''));
$estados        = parse_list_param(get_param('estado', '')); // novo,usado

$ordenacao  = get_param('ordenacao', 'relevancia');
$page       = max(1, (int) get_param('page', '1'));
$perPage    = (int) get_param('per_page', '60'); // carrega bastante coisa de uma vez
$perPage    = max(1, min(200, $perPage)); // limite de segurança

// ========= WHERE dinâmico =========
$where  = [];
$params = [];
$types  = '';

// Apenas em_estoque
$where[] = "status = 'em_estoque'";

// Busca por termos (marca + modelo + variante)
if ($q !== '') {
    $terms = preg_split('/\s+/', mb_strtolower($q, 'UTF-8'));
    $terms = array_filter($terms, fn($t) => $t !== '');
    foreach ($terms as $term) {
        $where[] = "(LOWER(marca) LIKE ? OR LOWER(modelo) LIKE ? OR LOWER(COALESCE(variante, '')) LIKE ?)";
        $like = '%' . $term . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types   .= 'sss';
    }
}

// Condição simples (select do topo)
if ($condicao === 'novo' || $condicao === 'usado') {
    $where[]  = "condicao = ?";
    $params[] = $condicao;
    $types   .= 's';
}

// Estado (pílulas da lateral)
if (!empty($estados)) {
    $validEstados = array_values(array_intersect($estados, ['novo', 'usado']));
    if (!empty($validEstados)) {
        $place = implode(',', array_fill(0, count($validEstados), '?'));
        $where[] = "condicao IN ($place)";
        foreach ($validEstados as $e) {
            $params[] = $e;
            $types   .= 's';
        }
    }
}

// Marca
if ($marca !== '') {
    $where[]  = "marca = ?";
    $params[] = $marca;
    $types   .= 's';
}

// Preço mínimo
if ($precoMin !== '') {
    $val = (float) str_replace(',', '.', $precoMin);
    $where[]  = "valor >= ?";
    $params[] = $val;
    $types   .= 'd';
}

// Preço máximo
if ($precoMax !== '') {
    $val = (float) str_replace(',', '.', $precoMax);
    $where[]  = "valor <= ?";
    $params[] = $val;
    $types   .= 'd';
}

// Armazenamento
if (!empty($armazenamentos)) {
    $place = implode(',', array_fill(0, count($armazenamentos), '?'));
    $where[] = "armazenamento IN ($place)";
    foreach ($armazenamentos as $a) {
        $params[] = $a;
        $types   .= 's';
    }
}

// RAM
if (!empty($rams)) {
    $place = implode(',', array_fill(0, count($rams), '?'));
    $where[] = "ram IN ($place)";
    foreach ($rams as $r) {
        $params[] = $r;
        $types   .= 's';
    }
}

// Cor
if (!empty($cores)) {
    $place = implode(',', array_fill(0, count($cores), '?'));
    $where[] = "LOWER(cor) IN ($place)";
    foreach ($cores as $c) {
        $params[] = mb_strtolower($c, 'UTF-8');
        $types   .= 's';
    }
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

// ========= Ordenação =========
$orderSql = 'ORDER BY created_at DESC';

switch ($ordenacao) {
    case 'menor_preco':
        $orderSql = 'ORDER BY valor ASC, created_at DESC';
        break;
    case 'maior_preco':
        $orderSql = 'ORDER BY valor DESC, created_at DESC';
        break;
    case 'mais_recentes':
        $orderSql = 'ORDER BY created_at DESC';
        break;
    case 'relevancia':
    default:
        // Futuro: ORDER BY destaque DESC, created_at DESC
        $orderSql = 'ORDER BY created_at DESC';
        break;
}

// ========= Paginação =========
$offset = ($page - 1) * $perPage;

// ========= Execução =========
try {
    // Total
    $sqlCount = "SELECT COUNT(*) AS total FROM celulares_estoque {$whereSql}";
    $stmtCount = $conn->prepare($sqlCount);
    if ($types !== '') {
        $stmtCount->bind_param($types, ...$params);
    }
    $stmtCount->execute();
    $resCount = $stmtCount->get_result();
    $rowCount = $resCount->fetch_assoc();
    $total    = (int) ($rowCount['total'] ?? 0);
    $stmtCount->close();

    // Dados
$sqlData = "
SELECT
    id,
    marca,
    modelo,
    imei,
    armazenamento,
    ram,
    cor,
    condicao,
    descricao,
    valor,
    foto_url,
    foto_url_2,      -- 👈 ADICIONE ESTA LINHA
    quantidade,
    status,
    cliente_vendido_id,
    data_venda,
    created_at,
    updated_at,
    saude_bateria
FROM celulares_estoque
    {$whereSql}
    {$orderSql}
    LIMIT ? OFFSET ?
";


    $stmtData = $conn->prepare($sqlData);

    $typesData  = $types . 'ii';
    $paramsData = $params;
    $paramsData[] = $perPage;
    $paramsData[] = $offset;

    if ($typesData !== '') {
        $stmtData->bind_param($typesData, ...$paramsData);
    }

    $stmtData->execute();
    $result = $stmtData->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
$items[] = [
    'id'             => (int)$row['id'],
    'marca'          => $row['marca'] ?? '',
    'modelo'         => $row['modelo'] ?? '',
    'variante'       => $row['variante'] ?? '',
    'armazenamento'  => $row['armazenamento'] ?? '',
    'ram'            => $row['ram'] ?? '',
    'cor'            => $row['cor'] ?? '',
    'condicao'       => $row['condicao'] ?? '',
    'descricao'      => $row['descricao'] ?? '',
    'valor'          => isset($row['valor']) ? (float)$row['valor'] : 0.0,
    'foto_url'       => $row['foto_url'] ?? '',
    'foto_url_2'     => $row['foto_url_2'] ?? '',   // 👈 AQUI É A MÁGICA
    'quantidade'     => isset($row['quantidade']) ? (int)$row['quantidade'] : 0,
    'status'         => $row['status'] ?? '',
    'cliente_vendido_id' => $row['cliente_vendido_id'],
    'data_venda'     => $row['data_venda'],
    'created_at'     => $row['created_at'],
    'updated_at'     => $row['updated_at'],
    'saude_bateria'  => $row['saude_bateria'] ?? '',
    'criado_em'      => $row['created_at'],
    'destaque'       => false,
];

    }

    $stmtData->close();

    echo json_encode([
        'success'     => true,
        'page'        => $page,
        'per_page'    => $perPage,
        'total'       => $total,
        'total_pages' => $perPage > 0 ? (int)ceil($total / $perPage) : 1,
        'data'        => $items,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Erro ao consultar celulares_estoque.',
        'details' => $e->getMessage(), // em produção, melhor logar só em arquivo
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
