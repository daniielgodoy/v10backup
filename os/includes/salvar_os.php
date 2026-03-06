<?php
// includes/salvar_os.php  (COM NOTIFICAÇÃO + PAGAMENTO MOMENTO)
// Cria OS + (opcional) auto-cria cliente + grava notificação "Nova OS"
//
// REGRA NOVA:
// 1) Obrigatórios: Nome, Modelo, Serviço, Data e Hora
// 2) SEM CPF => NUNCA inserir cliente (em hipótese nenhuma)
//
// SUPORTE ADICIONADO:
// - Campo pagamento na entrada/retirada
//   • Preferencial: name="pagamento_momento" (radio)
//   • Compat: name="pagamento" (checkbox antigo)
// - Salva em ordens_servico.pagamento_momento se a coluna existir
// - Compat: grava também em pagamento_tipo (se existir) com texto "Pagamento na entrada/retirada"
//
// ✅ NOVA REGRA DE STATUS:
// - Se servico = "Orçamento" => status inicial = "orcamento"
// - Senão => "pendente"
//
// ✅ VALORES NA CRIAÇÃO:
// - Preferência: 2 colunas (valor_dinheiro_pix + valor_cartao)
// - Fallback: 4 colunas (valor_dinheiro + valor_credito)
// - valor_total calculado automaticamente se a coluna existir
//
// OBS:
// - Não marca como pago automaticamente aqui (fluxo de pagamento segue pelo seu endpoint/modal),
//   mas você pode habilitar facilmente no bloco comentado abaixo.

declare(strict_types=1);

// Evita vazamento de avisos no JSON
ini_set('display_errors', '0');
error_reporting(E_ALL);
if (ob_get_level() === 0) {
    ob_start();
}

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Sao_Paulo');

/* ===== Segurança / sessão / contexto ===== */
require_once __DIR__ . '/auth_guard.php';   // sessão + tenant/shop helpers

// garante sessão (via guard ou fallback)
if (function_exists('init_session')) {
    init_session();
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

// Polyfills p/ PHP < 8
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

// usuário logado
if (function_exists('require_auth')) {
    $user_id = (int) require_auth();
} else {
    $user_id = (int)($_SESSION['user_id'] ?? 0);
}

// tenant: obrigatório
if (function_exists('require_tenant')) {
    $tenant_id = (int) require_tenant();
} else {
    $tenant_id = (int)($_SESSION['tenant_id'] ?? 1);
}

// shop: pode ser null no guard → fallback pra loja 1
$shop_raw = function_exists('current_shop_id')
    ? current_shop_id()
    : ($_SESSION['shop_id'] ?? null);

$shop_id = (int)($shop_raw ?: 1);

/* ===== DB ===== */
require_once __DIR__ . '/mysqli.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

/* ===== Notificações ===== */
if (is_file(__DIR__ . '/notify_lib.php')) {
    require_once __DIR__ . '/notify_lib.php';
}

/* ========= Helpers ========= */
function json_exit(array $payload, int $http = 200): void
{
    if (ob_get_level() > 0 && ob_get_length() !== false && ob_get_length() > 0) {
        ob_clean();
    }

    $hasOk      = array_key_exists('ok', $payload);
    $hasSuccess = array_key_exists('success', $payload);

    if ($hasOk && !$hasSuccess) {
        $payload['success'] = (bool)$payload['ok'];
    } elseif ($hasSuccess && !$hasOk) {
        $payload['ok'] = (bool)$payload['success'];
    } elseif (!$hasOk && !$hasSuccess) {
        $payload['ok'] = true;
        $payload['success'] = true;
    }

    http_response_code($http);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function post(string $k, $default = null) {
    return isset($_POST[$k])
        ? (is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k])
        : $default;
}

function onlyDigits(string $s): string {
    return preg_replace('/\D+/', '', $s);
}

function hasTable(mysqli $c, string $tab): bool {
    $tabEsc = $c->real_escape_string($tab);
    $r = $c->query("SHOW TABLES LIKE '{$tabEsc}'");
    return ($r && $r->num_rows > 0);
}

function hasCol(mysqli $c, string $tab, string $col): bool {
    if (!hasTable($c, $tab)) return false;
    $tabEsc = $c->real_escape_string($tab);
    $colEsc = $c->real_escape_string($col);
    $r = $c->query("SHOW COLUMNS FROM `{$tabEsc}` LIKE '{$colEsc}'");
    return ($r && $r->num_rows > 0);
}

// parse monetário/decimal robusto
function to_float($v): float {
    if ($v === null) return 0.0;
    $s = trim((string)$v);
    if ($s === '') return 0.0;

    $s = str_replace(['R$', ' '], '', $s);

    $hasComma = str_contains($s, ',');
    $hasDot   = str_contains($s, '.');

    if ($hasComma && $hasDot) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } elseif ($hasComma) {
        $s = str_replace(',', '.', $s);
    }

    $n = (float)$s;
    return $n < 0 ? 0.0 : $n;
}

/* ✅ Normalização para comparar texto de serviço */
function normaliza_txt(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');

    // remove acentos de forma tolerante
    $conv = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($conv !== false) $s = $conv;

    $s = preg_replace('/[^a-z0-9\s_-]/', '', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}

/* ✅ Preenche apenas campos vazios do cliente (não sobrescreve) */
function preencher_cliente_vazios(
    mysqli $conn,
    string $tab,
    int $client_id,
    ?int $tenant_id,
    ?int $shop_id,
    bool $has_tenant,
    bool $has_shop,
    array $dados_in
): void {
    if ($client_id <= 0) return;
    if (!hasTable($conn, $tab)) return;

    // WHERE seguro por contexto
    $where = "id = ?";
    $types = "i";
    $vals  = [$client_id];

    if ($has_tenant && $tenant_id) {
        $where .= " AND tenant_id = ?";
        $types .= "i";
        $vals[] = $tenant_id;
    }
    if ($has_shop && $shop_id && $shop_id > 0) {
        $where .= " AND shop_id = ?";
        $types .= "i";
        $vals[] = $shop_id;
    }

    $sql = "SELECT * FROM `{$tab}` WHERE {$where} LIMIT 1";
    $st  = $conn->prepare($sql);
    $st->bind_param($types, ...$vals);
    $st->execute();
    $rs = $st->get_result();
    $row = ($rs && $rs->num_rows > 0) ? ($rs->fetch_assoc() ?: []) : [];
    $st->close();

    if (!$row) return;

    $set = [];
    $uTypes = "";
    $uVals  = [];

    foreach ($dados_in as $col => $val) {
        if (!hasCol($conn, $tab, $col)) continue;

        $val = trim((string)$val);
        if ($val === '') continue;

        $atual = trim((string)($row[$col] ?? ''));

        // regra: só preenche quando banco está vazio
        if ($atual === '') {
            $set[] = "`{$col}` = ?";
            $uTypes .= "s";
            $uVals[] = $val;
        }
    }

    if (empty($set)) return;

    $sqlUp = "UPDATE `{$tab}` SET " . implode(", ", $set) . " WHERE {$where}";
    $stUp  = $conn->prepare($sqlUp);

    $bindTypes = $uTypes . $types;
    $bindVals  = array_merge($uVals, $vals);

    $stUp->bind_param($bindTypes, ...$bindVals);
    $stUp->execute();
    $stUp->close();
}

/* ========= Entrada (campos do formulário) ========= */
// Cliente
$client_id   = (int) post('client_id', 0);
$nome        = (string) post('nome', '');
$telefone    = (string) post('telefone', '');
$cpf_raw     = (string) post('cpf', '');
$cpf_digits  = onlyDigits($cpf_raw);
$email       = (string) post('email', '');

// Endereço detalhado
$cep         = (string) post('cep', '');
$logradouro  = (string) post('logradouro', '');
$numero      = (string) post('numero', '');
$complemento = (string) post('complemento', '');
$bairro      = (string) post('bairro', '');
$cidade      = (string) post('cidade', '');
$uf          = strtoupper((string) post('uf', ''));
$endereco    = (string) post('endereco', ''); // montado no front (se vier)

// OS
$modelo        = (string) post('modelo', '');
$observacao    = (string) post('observacao', '');
$senha_padrao  = (string) post('senha_padrao', '');
$senha_escrita = (string) post('senha_escrita', '');
$data          = (string) post('data', ''); // YYYY-MM-DD
$hora          = (string) post('hora', ''); // HH:MM

// Valores do formulário (apenas dois campos na criação)
$valor_dinheiro_pix_form = to_float(post('valor_dinheiro_pix', 0));
$valor_cartao_form       = to_float(post('valor_cartao', 0));

// Serviço: se o hidden não veio, tenta pegar do campo visível
$servico = (string) post('servico', '');
if ($servico === '') {
    $servico = (string) post('servico_fake', '');
}

/* ========= NOVO: pagamento momento ========= */
// Preferencial: pagamento_momento (radio)
// Compat antigo: pagamento (checkbox)
$pagamento_momento = (string) post('pagamento_momento', '');

if ($pagamento_momento === '' && isset($_POST['pagamento'])) {
    $tmp = $_POST['pagamento'];
    if (is_array($tmp)) {
        $pagamento_momento = (string)($tmp[0] ?? '');
    } else {
        $pagamento_momento = (string)$tmp;
    }
    $pagamento_momento = trim($pagamento_momento);
}

if (!in_array($pagamento_momento, ['entrada', 'retirada'], true)) {
    $pagamento_momento = 'retirada'; // default seguro
}

/* ========= Validações mínimas ========= */
// ✅ Obrigatórios SOMENTE:
if ($nome === '' || $modelo === '' || $servico === '' || $data === '' || $hora === '') {
    json_exit([
        'ok'      => false,
        'success' => false,
        'msg'     => 'Campos obrigatórios ausentes. Preencha Nome, Modelo, Serviço, Data e Hora.'
    ], 400);
}

// Monta "endereco" se veio detalhado mas o oculto não
if ($endereco === '' && ($logradouro || $numero || $bairro || $cidade || $uf || $cep || $complemento)) {
    $partes = [
        $logradouro,
        $numero ? ", {$numero}" : "",
        $complemento ? " — {$complemento}" : "",
        $bairro ? " — {$bairro}" : "",
        $cidade ? " — {$cidade}" : "",
        $uf ? "/{$uf}" : "",
        $cep ? " — CEP {$cep}" : "",
    ];
    $endereco = trim(implode('', $partes));
}

/* ========= Tabelas ========= */
$TAB_CLIENTES = 'clientes';
$TAB_OS       = 'ordens_servico';

if (!hasTable($conn, $TAB_OS)) {
    json_exit([
        'ok'      => false,
        'success' => false,
        'msg'     => "Tabela '{$TAB_OS}' não encontrada."
    ], 500);
}

/* ========= Detecta colunas multi-tenant ========= */
$clients_has_tenant = hasCol($conn, $TAB_CLIENTES, 'tenant_id');
$clients_has_shop   = hasCol($conn, $TAB_CLIENTES, 'shop_id');
$os_has_tenant      = hasCol($conn, $TAB_OS, 'tenant_id');
$os_has_shop        = hasCol($conn, $TAB_OS, 'shop_id');

/* ========= Detecta esquema financeiro ========= */
// Prioriza 2 colunas (valor_dinheiro_pix + valor_cartao)
$os_has_vdp    = hasCol($conn, $TAB_OS, 'valor_dinheiro_pix');
$os_has_vc     = hasCol($conn, $TAB_OS, 'valor_cartao');
$prefer_2cols  = $os_has_vdp && $os_has_vc;

// Fallback 4 colunas
$os_has_pix      = hasCol($conn, $TAB_OS, 'valor_pix');
$os_has_dinheiro = hasCol($conn, $TAB_OS, 'valor_dinheiro');
$os_has_credito  = hasCol($conn, $TAB_OS, 'valor_credito');
$os_has_debito   = hasCol($conn, $TAB_OS, 'valor_debito');

$os_has_valor_total = hasCol($conn, $TAB_OS, 'valor_total');

/* ========= coluna pagamento_momento + compat pagamento_tipo ========= */
$os_has_pag_momento = hasCol($conn, $TAB_OS, 'pagamento_momento');
$os_has_pag_tipo    = hasCol($conn, $TAB_OS, 'pagamento_tipo');

/* ========= ✅ Status automático pelo serviço ========= */
$status_inicial = 'pendente';
if (normaliza_txt($servico) === 'orcamento') {
    $status_inicial = 'orcamento';
}

/* ========= Transação ========= */
$conn->begin_transaction();

try {
    /* ------------------------------------------------------------------
       CLIENTE
       REGRA NOVA:
       - só tenta localizar/inserir cliente SE tiver CPF válido
       - sem CPF => NÃO insere cliente em hipótese nenhuma
       - client_id informado continua valendo
    ------------------------------------------------------------------ */
    $cpf_ok = ($cpf_digits !== '' && strlen($cpf_digits) >= 11);

    if (hasTable($conn, $TAB_CLIENTES)) {

        // 1) Se não veio client_id, tenta achar por CPF (somente se CPF ok)
        if ($client_id <= 0 && $cpf_ok) {
            $where = "REPLACE(REPLACE(REPLACE(cpf,'.',''),'-',''),' ','') = ?";
            $types = 's';
            $vals  = [$cpf_digits];

            if ($clients_has_tenant) {
                $where .= " AND tenant_id = ?";
                $types .= 'i';
                $vals[] = $tenant_id;
            }
            if ($clients_has_shop && $shop_id > 0) {
                $where .= " AND shop_id = ?";
                $types .= 'i';
                $vals[] = $shop_id;
            }

            $sql = "SELECT id FROM {$TAB_CLIENTES} WHERE {$where} LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$vals);
            $stmt->execute();
            $stmt->bind_result($foundId);

            if ($stmt->fetch()) {
                $client_id = (int)$foundId;
            }
            $stmt->close();
        }

        // ✅ 1.1) Se encontrou cliente (ou veio client_id),
        // preenche campos vazios do cliente com os dados do formulário.
        if ($client_id > 0) {
            $dados_cli_in = [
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
                'endereco'    => $endereco,
            ];

            // só tenta setar CPF se a coluna existir e se CPF ok
            if ($cpf_ok) {
                $dados_cli_in['cpf'] = $cpf_raw ?: $cpf_digits;
            }

            preencher_cliente_vazios(
                $conn,
                $TAB_CLIENTES,
                $client_id,
                $tenant_id,
                $shop_id,
                $clients_has_tenant,
                $clients_has_shop,
                $dados_cli_in
            );
        }

        // 2) Se ainda não há client_id, INSERE cliente apenas com CPF ok
        if ($client_id <= 0 && $cpf_ok) {

            // checa existência no contexto
            $where = "cpf = ?";
            $types = 's';
            $vals  = [$cpf_raw ?: $cpf_digits];

            if ($clients_has_tenant) {
                $where .= " AND tenant_id = ?";
                $types .= 'i';
                $vals[] = $tenant_id;
            }
            if ($clients_has_shop && $shop_id > 0) {
                $where .= " AND shop_id = ?";
                $types .= 'i';
                $vals[] = $shop_id;
            }

            $stmt = $conn->prepare("SELECT COUNT(*) FROM {$TAB_CLIENTES} WHERE {$where}");
            $stmt->bind_param($types, ...$vals);
            $stmt->execute();
            $stmt->bind_result($jaExiste);
            $stmt->fetch();
            $stmt->close();

            if ((int)$jaExiste === 0) {
                $cliCols = [];
                $ph      = [];
                $typesI  = '';
                $valsI   = [];

                if ($clients_has_tenant) {
                    $cliCols[] = '`tenant_id`';
                    $ph[]      = '?';
                    $typesI   .= 'i';
                    $valsI[]   = $tenant_id;
                }
                if ($clients_has_shop) {
                    $cliCols[] = '`shop_id`';
                    $ph[]      = '?';
                    $typesI   .= 'i';
                    $valsI[]   = $shop_id;
                }

                $map = [
                    'nome'          => $nome,
                    'cpf'           => $cpf_raw ?: $cpf_digits,
                    'telefone'      => $telefone,
                    'email'         => $email,
                    'cep'           => $cep,
                    'logradouro'    => $logradouro,
                    'numero'        => $numero,
                    'complemento'   => $complemento,
                    'bairro'        => $bairro,
                    'cidade'        => $cidade,
                    'uf'            => $uf,
                    'observacao'    => '',
                    'endereco'      => $endereco,
                    'data_cadastro' => date('Y-m-d H:i:s'),
                ];

                foreach ($map as $col => $val) {
                    if (!hasCol($conn, $TAB_CLIENTES, $col)) continue;

                    $cliCols[] = "`{$col}`";
                    $ph[]      = '?';
                    $typesI   .= 's';
                    $valsI[]   = (string)$val;
                }

                if ($cliCols) {
                    $sql = "INSERT INTO `{$TAB_CLIENTES}` (" . implode(',', $cliCols) . ")
                            VALUES (" . implode(',', $ph) . ")";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($typesI, ...$valsI);
                    $stmt->execute();
                    $client_id = (int)$stmt->insert_id;
                    $stmt->close();
                }
            }
        }
        // ✅ Sem CPF e sem client_id: NÃO cria cliente, segue normal.
    }

    /* ----- Conversão de valores para a OS ----- */
    $valor_dinheiro_pix = 0.00;
    $valor_cartao       = 0.00;

    $valor_pix          = 0.00;
    $valor_dinheiro     = 0.00;
    $valor_credito      = 0.00;
    $valor_debito       = 0.00;

    if ($prefer_2cols) {
        $valor_dinheiro_pix = max(0.0, $valor_dinheiro_pix_form);
        $valor_cartao       = max(0.0, $valor_cartao_form);
    } else {
        // fallback simples usando os 2 inputs
        if ($os_has_dinheiro) $valor_dinheiro = max(0.0, $valor_dinheiro_pix_form);
        if ($os_has_credito)  $valor_credito  = max(0.0, $valor_cartao_form);
    }

    // ✅ total calculado
    $valor_total_calc = 0.0;
    if ($prefer_2cols) {
        $valor_total_calc = $valor_dinheiro_pix + $valor_cartao;
    } else {
        $valor_total_calc =
            ($os_has_pix ? $valor_pix : 0) +
            ($os_has_dinheiro ? $valor_dinheiro : 0) +
            ($os_has_credito ? $valor_credito : 0) +
            ($os_has_debito ? $valor_debito : 0);

        if ($valor_total_calc <= 0) {
            $valor_total_calc = $valor_dinheiro + $valor_credito;
        }
    }

    /* ----- Monta INSERT da OS (dinâmico) ----- */
    $osCols = [];
    $ph     = [];
    $typesO = '';
    $valsO  = [];

    if ($os_has_tenant) {
        $osCols[] = '`tenant_id`';
        $ph[]     = '?';
        $typesO  .= 'i';
        $valsO[]  = $tenant_id;
    }
    if ($os_has_shop) {
        $osCols[] = '`shop_id`';
        $ph[]     = '?';
        $typesO  .= 'i';
        $valsO[]  = $shop_id;
    }

    // texto compat p/ checkbox do PDF/legado
    $pagamento_tipo_txt = $pagamento_momento === 'entrada'
        ? 'Pagamento na entrada'
        : 'Pagamento na retirada';

    $mapOS = [
        'client_id'    => ($client_id > 0 ? $client_id : null),

        'nome'         => $nome,
        'telefone'     => $telefone,
        'cpf'          => $cpf_raw,
        'email'        => $email,

        'endereco'     => $endereco,
        'cep'          => $cep,
        'logradouro'   => $logradouro,
        'numero'       => $numero,
        'complemento'  => $complemento,
        'bairro'       => $bairro,
        'cidade'       => $cidade,
        'uf'           => $uf,

        'modelo'       => $modelo,
        'servico'      => $servico,
        'observacao'   => $observacao,

        'data_entrada' => $data,
        'hora_entrada' => $hora,

        // ✅ status automático
        'status'       => $status_inicial,

        // 2 colunas
        'valor_dinheiro_pix' => $valor_dinheiro_pix,
        'valor_cartao'       => $valor_cartao,

        // 4 colunas (fallback)
        'valor_pix'      => $valor_pix,
        'valor_dinheiro' => $valor_dinheiro,
        'valor_credito'  => $valor_credito,
        'valor_debito'   => $valor_debito,

        // ✅ total calculado
        'valor_total'      => $os_has_valor_total ? $valor_total_calc : null,

        // fluxo de pagamento do sistema
        'metodo_pagamento' => null,
        'pago'             => 0,

        'senha_padrao'   => $senha_padrao,
        'senha_escrita'  => $senha_escrita,

        // novo campo
        'pagamento_momento' => $os_has_pag_momento ? $pagamento_momento : null,

        // compat legado
        'pagamento_tipo' => $os_has_pag_tipo ? $pagamento_tipo_txt : null,

        'criado_em'     => date('Y-m-d H:i:s'),
        'atualizado_em' => date('Y-m-d H:i:s'),
        'atualizado_d'  => date('Y-m-d H:i:s'),
    ];

    /* 
    // ✅ Se você quiser que "pagamento na entrada" já marque como pago automaticamente:
    if ($pagamento_momento === 'entrada' && $valor_total_calc > 0 && hasCol($conn, $TAB_OS, 'pago')) {
        $mapOS['pago'] = 1;
        if (hasCol($conn, $TAB_OS, 'metodo_pagamento')) {
            $mapOS['metodo_pagamento'] = 'entrada';
        }
    }
    */

    $numericCols = [
        'valor_pix','valor_dinheiro','valor_credito','valor_debito',
        'valor_dinheiro_pix','valor_cartao','valor_total'
    ];
    $intCols = ['pago','client_id'];

    foreach ($mapOS as $col => $val) {
        if (!hasCol($conn, $TAB_OS, $col)) continue;

        $osCols[] = "`{$col}`";

        if ($val === null) {
            $ph[] = 'NULL';
            continue;
        }

        if (in_array($col, $numericCols, true)) {
            $ph[]    = '?';
            $typesO .= 'd';
            $valsO[] = (float)$val;

        } elseif (in_array($col, $intCols, true)) {
            $ph[]    = '?';
            $typesO .= 'i';
            $valsO[] = (int)$val;

        } else {
            $ph[]    = '?';
            $typesO .= 's';
            $valsO[] = (string)$val;
        }
    }

    if (empty($osCols)) {
        throw new RuntimeException("Nenhuma coluna válida encontrada para inserir na tabela '{$TAB_OS}'.");
    }

    $sql = "INSERT INTO `{$TAB_OS}` (" . implode(',', $osCols) . ")
            VALUES (" . implode(',', $ph) . ")";
    $stmt = $conn->prepare($sql);

    if ($typesO !== '') {
        $stmt->bind_param($typesO, ...$valsO);
    }

    $stmt->execute();
    $newId = (int)$stmt->insert_id;
    $stmt->close();

    /* ----- 🔔 Notificação: Nova OS ----- */
    if (function_exists('notif_create')) {
        try {
            notif_create(
                $conn,
                $tenant_id,
                $os_has_shop ? $shop_id : null,
                $user_id ?: null,
                'os_new',
                "Nova OS #{$newId}",
                "{$nome} • {$modelo}",
                "os.php?open=" . $newId,
                [
                    'os_id'   => $newId,
                    'cliente' => $nome,
                    'modelo'  => $modelo,
                    'status'  => $status_inicial,
                    'pagamento_momento' => $os_has_pag_momento ? $pagamento_momento : null,
                    'valor_total' => $os_has_valor_total ? $valor_total_calc : null,
                ]
            );
        } catch (Throwable $ignore) {
            // não atrapalha salvar a OS
        }
    }

    $conn->commit();

    json_exit([
        'ok'      => true,
        'success' => true,
        'id'      => $newId,
        'client_id'          => $client_id > 0 ? $client_id : null,
        'status_inicial'     => $status_inicial,
        'pagamento_momento'  => $pagamento_momento,
        'pagamento_tipo_txt' => $pagamento_tipo_txt,
        'valor_total'        => $os_has_valor_total ? $valor_total_calc : null
    ]);

} catch (Throwable $e) {
    $conn->rollback();

    json_exit([
        'ok'      => false,
        'success' => false,
        'msg'     => 'Erro ao salvar OS: ' . $e->getMessage()
    ], 500);
}
