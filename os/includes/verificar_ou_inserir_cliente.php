<?php
// includes/verificar_ou_inserir_cliente.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/auth_guard.php';   // sessão + helpers

// garante sessão/tenant
init_session();
$tenant_id = require_tenant();

// shop: pode ser null no guard, então aplicamos fallback pra 1
$shop_raw = function_exists('current_shop_id')
    ? current_shop_id()          // pode ser null
    : ($_SESSION['shop_id'] ?? null);

$shop_id = (int)($shop_raw ?: 1); // se vier null/0, força 1

require_once __DIR__ . '/mysqli.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

/* ───────── helpers ───────── */
function onlyDigits(string $s): string {
    return preg_replace('/\D+/', '', $s);
}
function hasTable(mysqli $c, string $tab): bool {
    $t = $c->real_escape_string($tab);
    $r = $c->query("SHOW TABLES LIKE '{$t}'");
    return ($r && $r->num_rows > 0);
}
function hasCol(mysqli $c, string $tab, string $col): bool {
    $t  = $c->real_escape_string($tab);
    $c2 = $c->real_escape_string($col);
    $r  = $c->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c2}'");
    return ($r && $r->num_rows > 0);
}
function json_exit(array $p, int $code=200): never {
    http_response_code($code);
    echo json_encode($p, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ───────── valida método ───────── */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_exit(['success'=>false,'message'=>'Método inválido.'], 405);
}

/* ───────── entrada ───────── */
$nome         = trim($_POST['nome']        ?? '');
$telefone     = trim($_POST['telefone']    ?? '');
$cpf          = onlyDigits((string)($_POST['cpf'] ?? ''));
$email        = trim($_POST['email']       ?? '');
$cep          = trim($_POST['cep']         ?? '');
$logradouro   = trim($_POST['logradouro']  ?? '');
$numero       = trim($_POST['numero']      ?? '');
$complemento  = trim($_POST['complemento'] ?? '');
$bairro       = trim($_POST['bairro']      ?? '');
$cidade       = trim($_POST['cidade']      ?? '');
$uf           = strtoupper(trim($_POST['uf'] ?? ''));
$observacao   = trim($_POST['observacao']  ?? '');
$endereco_in  = trim($_POST['endereco']    ?? ''); // pode vir do hidden

if (!hasTable($conn, 'clientes')) {
    json_exit(['success'=>false,'message'=>"Tabela 'clientes' não encontrada."], 500);
}

if ($cpf === '') {
    json_exit(['success'=>false,'message'=>'CPF obrigatório.'], 400);
}

/* ───────── descobrir colunas multi-tenant ───────── */
$cli_has_tenant = hasCol($conn, 'clientes', 'tenant_id');
$cli_has_shop   = hasCol($conn, 'clientes', 'shop_id');

/* ───────── monta "endereco" (server-side fallback) ───────── */
$endereco = $endereco_in;
if ($endereco === '' && hasCol($conn, 'clientes', 'endereco')) {
    $endereco = trim(implode('', [
        $logradouro,
        $numero ? ", {$numero}" : '',
        $complemento ? " — {$complemento}" : '',
        $bairro ? " — {$bairro}" : '',
        $cidade ? " — {$cidade}" : '',
        $uf ? "/{$uf}" : '',
        $cep ? " — CEP {$cep}" : '',
    ]));
}

/* ───────── contexto WHERE por CPF ───────── */
$where = "cpf = ?";
$types = 's';
$vals  = [$cpf];

if ($cli_has_tenant) {
    $where .= " AND tenant_id = ?";
    $types .= 'i';
    $vals[] = $tenant_id;
}
if ($cli_has_shop && $shop_id > 0) {
    $where .= " AND shop_id = ?";
    $types .= 'i';
    $vals[] = $shop_id;
}

/* ───────── tenta achar cliente no contexto ───────── */
$sqlFind = "SELECT * FROM clientes WHERE {$where} LIMIT 1";
$stmt = $conn->prepare($sqlFind);
$stmt->bind_param($types, ...$vals);
$stmt->execute();
$res = $stmt->get_result();

if ($res && $res->num_rows > 0) {
    $cliente = $res->fetch_assoc() ?: [];
    $stmt->close();

    // ✅ Se existe, vamos atualizar dados faltantes (principalmente endereço)
    $mapIn = [
        'nome'        => $nome,
        'telefone'    => $telefone,
        'email'       => $email,
        'cep'         => $cep,
        'logradouro'  => $logradouro,
        'numero'      => $numero,
        'complemento' => $complemento,
        'bairro'      => $bairro,
        'cidade'      => $cidade,
        'uf'          => $uf,
        'observacao'  => $observacao,
        'endereco'    => $endereco,
    ];

    $set = [];
    $uTypes = '';
    $uVals  = [];

    foreach ($mapIn as $col => $val) {
        if (!hasCol($conn, 'clientes', $col)) continue;

        $val = trim((string)$val);
        if ($val === '') continue;

        $atual = trim((string)($cliente[$col] ?? ''));

        // ✅ regra segura:
        // só preenche quando o banco está vazio
        if ($atual === '') {
            $set[] = "`{$col}` = ?";
            $uTypes .= 's';
            $uVals[] = $val;
        }
    }

    // Se houver algo para atualizar
    if (!empty($set)) {
        $sqlUp = "UPDATE clientes SET " . implode(', ', $set) . " WHERE {$where}";
        $stmtUp = $conn->prepare($sqlUp);

        // bind: primeiro os valores do SET, depois os do WHERE
        $bindTypes = $uTypes . $types;
        $bindVals  = array_merge($uVals, $vals);

        $stmtUp->bind_param($bindTypes, ...$bindVals);
        $stmtUp->execute();
        $stmtUp->close();
    }

    json_exit([
        'success' => true,
        'id'      => (int)($cliente['id'] ?? 0),
        'exists'  => true,
        'updated' => !empty($set)
    ]);
}
$stmt->close();

/* ───────── inserir (no contexto atual) ───────── */
$data_cadastro = date('Y-m-d H:i:s');

// construção dinâmica respeitando colunas existentes
$cols  = [];
$ph    = [];
$iTypes = '';
$iVals  = [];

// multi-tenant primeiro
if ($cli_has_tenant) {
    $cols[] = '`tenant_id`';
    $ph[]   = '?';
    $iTypes .= 'i';
    $iVals[] = $tenant_id;
}
if ($cli_has_shop) {
    $cols[] = '`shop_id`';
    $ph[]   = '?';
    $iTypes .= 'i';
    $iVals[] = $shop_id; // já com fallback >= 1
}

// mapeamento de campos opcionais
$map = [
    'nome'          => $nome,
    'cpf'           => $cpf,
    'telefone'      => $telefone,
    'email'         => $email,
    'cep'           => $cep,
    'logradouro'    => $logradouro,
    'numero'        => $numero,
    'complemento'   => $complemento,
    'bairro'        => $bairro,
    'cidade'        => $cidade,
    'uf'            => $uf,
    'observacao'    => $observacao,
    'endereco'      => $endereco,
    'data_cadastro' => $data_cadastro,
];

foreach ($map as $col => $val) {
    if (!hasCol($conn, 'clientes', $col)) {
        continue;
    }
    $cols[] = "`{$col}`";
    $ph[]   = '?';
    $iTypes .= 's';
    $iVals[] = (string)$val;
}

if (empty($cols)) {
    json_exit([
        'success' => false,
        'message' => "Nenhuma coluna compatível para inserir em 'clientes'."
    ], 500);
}

$sqlIns  = "INSERT INTO `clientes` (" . implode(',', $cols) . ") VALUES (" . implode(',', $ph) . ")";
$stmtIns = $conn->prepare($sqlIns);
$stmtIns->bind_param($iTypes, ...$iVals);

if ($stmtIns->execute()) {
    $id = (int)$stmtIns->insert_id;
    $stmtIns->close();
    json_exit([
        'success' => true,
        'id'      => $id,
        'exists'  => false
    ]);
}

$err = $stmtIns->error;
$stmtIns->close();
json_exit([
    'success' => false,
    'message' => 'Erro ao inserir cliente: ' . $err
], 500);
