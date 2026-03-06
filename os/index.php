<?php
// index.php
declare(strict_types=1);

/* ============================================================
   1) Segurança & sessão (NADA de HTML antes)
   ============================================================ */
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
date_default_timezone_set('America/Sao_Paulo');
$conn->query("SET time_zone = '-03:00'");

// sessão robusta
if (function_exists('init_session')) {
    init_session();
} else {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

// Contexto da sessão
$tenant_id = require_tenant();          // sempre precisa
$shop_id   = current_shop_id();         // pode ser null
$user_id   = (int)($_SESSION['user_id'] ?? 0);
$role      = $_SESSION['role'] ?? 'member';

$isAdmin  = ($role === 'admin');
$isMember = ($role === 'member');

if ($user_id <= 0) {
    header('Location: login.php');
    exit;
}

/**
 * WHERE base para todas as consultas:
 * Agora TODOS veem todas as OS da loja/tenant.
 * Nenhum filtro por usuário, apenas tenant (+ loja se selecionada).
 */
$whereBase  = "tenant_id = ?";
$typesBase  = "i";
$paramsBase = [$tenant_id];

if (!empty($shop_id)) {
    $whereBase   .= " AND shop_id = ?";
    $typesBase   .= "i";
    $paramsBase[] = $shop_id;
}

/* =========================
   Verifica Configuração de Assinatura do Técnico (Para JS)
   ========================= */
$enableTechSig = 0;
if ($tenant_id && $shop_id) {
    // Verifica tabela e coluna para evitar erros em versões antigas
    $checkTable = $conn->query("SHOW TABLES LIKE 'shop_ui_prefs'");
    if ($checkTable && $checkTable->num_rows > 0) {
        $checkCol = $conn->query("SHOW COLUMNS FROM shop_ui_prefs LIKE 'enable_tech_signature'");
        if ($checkCol && $checkCol->num_rows > 0) {
            $q = $conn->prepare("SELECT enable_tech_signature FROM shop_ui_prefs WHERE tenant_id=? AND shop_id=? LIMIT 1");
            $q->bind_param('ii', $tenant_id, $shop_id);
            $q->execute();
            $q->bind_result($ets);
            if ($q->fetch()) {
                $enableTechSig = (int)$ets;
            }
            $q->close();
        }
    }
}

// Helper para bind dinâmico
function stmt_bind(mysqli_stmt $stmt, string $types, array $params): void {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
}

/* =========================
   Helpers de schema
   ========================= */
function table_has_col(mysqli $conn, string $table, string $col): bool {
    static $cache = [];
    $k = $table . '|' . $col;
    if (isset($cache[$k])) return $cache[$k];

    $sql = "
      SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
       WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME = ?
         AND COLUMN_NAME = ?
       LIMIT 1
    ";
    $st = $conn->prepare($sql);
    $st->bind_param('ss', $table, $col);
    $st->execute();
    $st->store_result();
    $ok = $st->num_rows > 0;
    $st->close();

    return $cache[$k] = $ok;
}

function first_existing_col(mysqli $conn, string $table, array $cands): ?string {
    foreach ($cands as $c) {
        if (table_has_col($conn, $table, $c)) return $c;
    }
    return null;
}

// label bonitinho pro status
function status_label(string $s): string {
    $map = [
        'pendente'            => 'Pendente',
        'em_andamento'        => 'Em andamento',
        'concluido'           => 'Concluído',
        'cancelado'           => 'Cancelado',
        'orcamento'           => 'Orçamento',
        'aguardando_retirada' => 'Aguardando retirada',
    ];
    return $map[$s] ?? ucfirst(str_replace('_',' ',$s));
}

/* ============================================================
   2) Contexto da página
   ============================================================ */
$pagina = 'painel';

/* ============================================================
   3) Agora pode emitir HTML
   ============================================================ */
include_once __DIR__ . '/includes/header.php';

/* ============================================================
   4) Datas (range)
   ============================================================ */
$hoje = date('Y-m-d');
$inicioHoje = $hoje . ' 00:00:00';
$fimHoje    = date('Y-m-d', strtotime($hoje . ' +1 day')) . ' 00:00:00';
?>
<body>
<?php include_once __DIR__ . '/includes/navbar.php'; ?>

<div class="content dashboard-page">
  <div class="dashboard-header">
    <h2>Dashboard</h2>
  </div>

  <div class="grid-layout">
    <div class="main-column">
      <div class="cards-grid">
<?php
/*
  Regras dos Cards:
    - andamento, pendente, orcamento → seguem base
    - aguardando & concluidos → apenas se
       (data_entrada dentro de hoje OU atualizado_em dentro de hoje), respeitando base

  ✅ Otimização: sem DATE() no WHERE
*/
// Normalização tolerante de status (igual ao atualizar_cards.php)
$st_raw   = "TRIM(LOWER(COALESCE(`status`,'')))";
$st_clean = "REPLACE(REPLACE(REPLACE($st_raw, '\r', ' '), '\n', ' '), '\t', ' ')";
$st_us    = "REPLACE(REPLACE(REPLACE($st_clean, '  ', ' '), '  ', ' '), ' ', '_')";

$sqlResumo = "
  SELECT
    SUM(CASE
      WHEN ($st_us = 'em_andamento'
        OR $st_clean LIKE 'em andamento%'
        OR $st_clean LIKE 'andamento%'
        OR $st_us LIKE 'em_andamento%')
      THEN 1 ELSE 0 END) AS andamento,

    SUM(CASE
      WHEN ($st_us = 'pendente' OR $st_clean LIKE 'pendente%')
      THEN 1 ELSE 0 END) AS pendente,

    SUM(CASE
      WHEN ($st_us = 'aguardando_retirada'
        OR $st_clean LIKE 'aguardando retirada%'
        OR $st_us LIKE 'aguardando_retirada%')
      THEN 1 ELSE 0 END) AS aguardando,

    -- ✅ se quiser ORÇAMENTO de TODAS as datas: sem filtro
    SUM(CASE
      WHEN ($st_clean LIKE 'orcamento%' OR $st_clean LIKE 'orçamento%')
      THEN 1 ELSE 0 END) AS orcamento,

    -- mantém CONCLUÍDOS diário
    SUM(CASE
      WHEN (($st_clean LIKE 'concluido%' OR $st_clean LIKE 'concluído%')
        AND data_entrada >= ? AND data_entrada < ?)
      THEN 1 ELSE 0 END) AS concluidos,

    COUNT(*) AS total
  FROM ordens_servico
  WHERE $whereBase
";


$typesResumo  = 'ss' . $typesBase;
$paramsResumo = [
  $hoje, date('Y-m-d', strtotime($hoje.' +1 day')), // datas (concluidos)
  ...$paramsBase
];



$stmt = $conn->prepare($sqlResumo);
stmt_bind($stmt, $typesResumo, $paramsResumo);
$stmt->execute();
$resumo = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();


$andamento  = (int)($resumo['andamento']  ?? 0);
$concluidos = (int)($resumo['concluidos'] ?? 0);
$pendente   = (int)($resumo['pendente']   ?? 0);
$orcamento  = (int)($resumo['orcamento']  ?? 0);
$aguardando = (int)($resumo['aguardando'] ?? 0);
$total      = (int)($resumo['total']      ?? 0);
?>
<div class="card yellow card-clickable" id="card-pendente"
     data-go="os.php?status=pendente&todas_datas=1">
          <h4>Serviços</h4>
          <h2><?= $pendente ?></h2>
          <p><?= $isMember ? 'Pendentes' : 'Pendentes' ?></p>
          <img src="images/icons8-pendente-48.png" alt="">
        </div>

<div class="card orange card-clickable" id="card-andamento"
     data-go="os.php?status=em_andamento&todas_datas=1">
          <h4>Serviços</h4>
          <h2><?= $andamento ?></h2>
          <p>Em andamento</p>
          <img src="images/icons8-ampulheta-48c.png" alt="">
        </div>

<div class="card cyan card-clickable" id="card-orcamento"
     data-go="os.php?status=orcamento&todas_datas=1">
          <h4>Aguardando</h4>
          <h2><?= $orcamento ?></h2>
          <p>Orçamento</p>
          <img src="images/icons8-ponto-de-interrogação-100c.png" alt="">
        </div>

<div class="card green card-clickable" id="card-aguardando"
     data-go="os.php?status=aguardando_retirada&todas_datas=1">
          <h4>Serviços</h4>
          <h2><?= $aguardando ?></h2>
          <p>Aguardando retirada</p>
          <img src="images/icons8-aguardando-despacho-24.png" alt="">
        </div>

<div class="card white card-clickable" id="card-concluidos"
     data-go="os.php?status=concluido&data_ini=<?= $hoje ?>&data_fim=<?= $hoje ?>">
          <h4>Serviços</h4>
          <h2><?= $concluidos ?></h2>
          <p>Concluídos</p>
          <img src="images/icons8-certo-50.png" alt="">
        </div>

      </div>



  <div class="painel-status-grid full-width">
  
  <div class="card painel-box laranja">
    <div class="painel-header">
      <h3><img src="images/icons8-ampulheta-48c.png" alt=""> Em Andamento</h3>
    </div>
    <div class="painel-content" id="listaAndamento">
      <div class="loading-spinner"><i class="fa fa-spinner fa-spin"></i> Carregando...</div>
    </div>
  </div>

  <div class="card painel-box verde">
    <div class="painel-header">
      <h3><img src="images/icons8-aguardando-despacho-24.png" alt=""> Aguardando Retirada</h3>
    </div>
    <div class="painel-content" id="listaRetirada">
      <div class="loading-spinner"><i class="fa fa-spinner fa-spin"></i> Carregando...</div>
    </div>
  </div>

  <div class="card painel-box azul">
    <div class="painel-header">
      <h3><img src="images/icons8-certo-50.png" alt=""> Concluídos</h3>
    </div>
    <div class="painel-content" id="listaConcluidos">
      <div class="loading-spinner"><i class="fa fa-spinner fa-spin"></i> Carregando...</div>
    </div>
  </div>

</div>
  

    </div>

<div class="side-column">
      <div class="servicos-card">
        <div class="servicos-header">
          <h3>
            <i class="fa fa-wrench icon"></i> Serviços Diários —
<?php
// ============================================================
// CONTADOR LATERAL (INICIAL)
// ============================================================
// Filtra: cancelado, concluido, em_andamento, aguardando_retirada
$sqlCnt = "
  SELECT COUNT(*) AS total
  FROM ordens_servico
  WHERE $whereBase
    AND data_entrada >= ? AND data_entrada < ?
    AND status NOT IN ('cancelado', 'concluido', 'em_andamento', 'aguardando_retirada')
";

$typesCnt  = $typesBase . 'ss';
$paramsCnt = [
    ...$paramsBase,
    $inicioHoje, $fimHoje
];

$stmtCnt = $conn->prepare($sqlCnt);
stmt_bind($stmtCnt, $typesCnt, $paramsCnt);
$stmtCnt->execute();
$rowCnt = $stmtCnt->get_result()->fetch_assoc() ?: [];
$stmtCnt->close();

$qtdHoje = (int)($rowCnt['total'] ?? 0);
echo "<span class='contador-diario'>{$qtdHoje}</span>";
?>
          </h3>
          <button class="add-servico-btn" id="addServicoBtn">
            <i class="fa fa-plus"></i>
          </button>
        </div>

        <div id="servicos" class="servicos-scroll">
<?php
// ============================================================
// LISTA LATERAL (INICIAL)
// ============================================================
// Coluna garantia (ainda precisamos buscar para evitar erro na query, mesmo que não use o botão)
$garantiaCol = first_existing_col($conn, 'ordens_servico', [
    'garantia_path',
    'garantia_pdf_path',
    'garantia_html_path',
    'termo_garantia_path',
    'garantia_url'
]);

$selectGarantia = $garantiaCol
  ? "COALESCE($garantiaCol,'') AS garantia_path,"
  : "'' AS garantia_path,";

// Lista lateral: aplica base + filtro de data + remove status dos paineis
$sqlLista = "
  SELECT
    id, nome, modelo, servico, status,
    metodo_pagamento,
    valor_dinheiro_pix,
    valor_cartao,
    valor_total,
    {$selectGarantia}
    data_entrada,
    atualizado_em
  FROM ordens_servico
  WHERE $whereBase
    AND data_entrada >= ? AND data_entrada < ?
    AND status NOT IN ('cancelado', 'concluido', 'em_andamento', 'aguardando_retirada')
  ORDER BY
    id ASC
";

$typesLista  = $typesBase . 'ss';
$paramsLista = [
    ...$paramsBase,
    $inicioHoje, $fimHoje
];

$stmtL = $conn->prepare($sqlLista);
stmt_bind($stmtL, $typesLista, $paramsLista);
$stmtL->execute();
$result = $stmtL->get_result();

if ($result && $result->num_rows > 0) {
    echo '<div class="servicos-header-list">';
    echo '  <span class="col-id">OS</span>';
    echo '  <span class="col-nome">Nome</span>';
    echo '  <span class="col-modelo">Modelo</span>';
    echo '  <span class="col-servico">Serviço</span>';
    echo '  <span class="col-status">Status</span>';
    echo '</div>';

    echo '<ul class="lista-servicos">';

while ($row = $result->fetch_assoc()) {
            $valDin = (float)($row['valor_dinheiro_pix'] ?? 0);
            $valCar = (float)($row['valor_cartao'] ?? 0);
            
            // Verifica se já está pago
            $jaPago = ((int)($row['pago'] ?? 0) === 1 || !empty($row['metodo_pagamento'])) ? '1' : '0';
            
            // Lógica de status e classes
            $statusAtual = $row['status'] ?? 'pendente';
            switch ($statusAtual) {
                case 'pendente':            $classeStatus = 'status-pendente';  break;
                case 'em_andamento':        $classeStatus = 'status-andamento'; break;
                case 'concluido':           $classeStatus = 'status-concluido'; break;
                case 'cancelado':           $classeStatus = 'status-cancelado'; break;
                case 'orcamento':           $classeStatus = 'status-orcamento'; break;
                case 'aguardando_retirada': $classeStatus = 'status-retirada';  break;
                default:                    $classeStatus = 'status-desconhecido';
            }

            // --- ESTILOS INLINE PARA CORRIGIR A QUEBRA DE LINHA ---
            
            // 1. Na LI: height: auto permite crescer; align-items: center centraliza verticalmente se for flex
            $styleLi = 'style="height: auto !important; min-height: 45px; padding-top: 5px; padding-bottom: 5px;"';
            
            // 2. Nos SPANs: white-space normal permite quebra; word-break força quebra de palavras longas
            $styleSpan = 'style="white-space: normal !important; word-wrap: break-word; word-break: break-word; line-height: 1.2; display: flex; align-items: center;"';

            // ------------------------------------------------------

            // Imprime a LI com o estilo de altura automática
            echo '<li class="' . $classeStatus . '" ' . $styleLi . '
                    data-id="' . (int)$row['id'] . '" 
                    data-pago="' . $jaPago . '"
                    data-valor_dinheiro_pix="' . htmlspecialchars((string)$valDin, ENT_QUOTES, 'UTF-8') . '" 
                    data-valor_cartao="' . htmlspecialchars((string)$valCar, ENT_QUOTES, 'UTF-8') . '"
                    data-garantia-url="">';

            echo '  <span class="os-id">' . (int)$row['id'] . '</span>';
            
            // Aplica o styleSpan nas colunas de texto
            echo '  <span class="os-nome" ' . $styleSpan . '>' . htmlspecialchars($row['nome'] ?? '', ENT_QUOTES, 'UTF-8') . '</span>';
            echo '  <span class="os-modelo" ' . $styleSpan . '>' . htmlspecialchars($row['modelo'] ?? '', ENT_QUOTES, 'UTF-8') . '</span>';
            echo '  <span class="os-servico" ' . $styleSpan . '>' . htmlspecialchars($row['servico'] ?? '', ENT_QUOTES, 'UTF-8') . '</span>';

            // Select de Status
            echo '  <select class="status-select" 
                            data-id="' . (int)$row['id'] . '" 
                            data-status-atual="' . htmlspecialchars((string)$statusAtual, ENT_QUOTES, 'UTF-8') . '">';
            foreach ($statuses as $key => $label) {
                $selected = ($statusAtual === $key) ? 'selected' : '';
                echo "<option value=\"{$key}\" {$selected}>{$label}</option>";
            }
            echo '  </select>';

            // Ações
            echo '  <span class="os-acoes">';
            echo '    <button type="button" class="os-print-btn" title="Imprimir OS">';
            echo '      <i class="fa fa-print"></i>';
            echo '    </button>';
            echo '  </span>';

            echo '</li>';
        }

    echo '</ul>';
} else {
    echo '<p>Nenhum serviço listado.</p>';
}
$stmtL->close();
?>
        </div>
      </div>

  <div class="card financeiro" id="resumoFinanceiro">
    <h4><i class="fa fa-wallet"></i>
      Resumo Financeiro (Diário)
    </h4>
    <h2 id="totalPago">R$ 0,00</h2>
    <div class="sub-valores">
      <div class="campo">
        <span class="label"><i class="fa-brands fa-pix"></i> PIX</span>
        <span id="valorPix">R$ 0,00</span>
      </div>
      <div class="campo">
        <span class="label">💵 Dinheiro</span>
        <span id="valorDinheiro">R$ 0,00</span>
      </div>
      <div class="campo">
        <span class="label">💳 Crédito</span>
        <span id="valorCredito">R$ 0,00</span>
      </div>
      <div class="campo">
        <span class="label">💳 Débito</span>
        <span id="valorDebito">R$ 0,00</span>
      </div>
    </div>
  </div>

    </div>
  </div>

  <div id="modalAddServico" class="modal" style="display:none;">
  <div class="modal-img">
      <img class="img-light" src="images/4850037.jpg" alt="">
      
      <img class="img-dark" src="images/6178813.jpg" alt="">
  </div>
  <div class="modal-content">
      
      <span class="close-btn" id="closeModal">&times;</span>

      <div class="os-header">
        <span class="os-numero">Ordem Nº ______</span>
        <h2>Ordem de Serviço</h2>
        <p>Fica neste ato o cliente responsável civil e criminalmente pela procedência do aparelho.</p>
        <p>Não nos responsabilizamos por cartões ou chips deixados no aparelho.</p>
      </div>

      <form id="formAddServico"
            method="POST"
            action="includes/salvar_os.php"
            autocomplete="off">

        <input type="hidden" name="client_id" id="client_id">

        <div class="form-row">
          <div class="form-group" style="position:relative">
            <label>Nome:</label>
            <input type="text" name="nome" id="cli_nome" autocomplete="off" placeholder="Digite o nome" required>
            <div class="auto-list" id="auto_nome" hidden></div>
          </div>

          <div class="form-group">
            <label>Telefone:</label>
            <input type="text" name="telefone" id="cli_telefone" placeholder="(XX) XXXXX-XXXX">
          </div>

          <div class="form-group" style="position:relative">
            <label>CPF:</label>
            <input type="text" name="cpf" id="cli_cpf" autocomplete="off" placeholder="000.000.000-00">
            <div class="auto-list" id="auto_cpf" hidden></div>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group" style="flex:1">
            <label>CEP:</label>
            <input type="text" name="cep" id="cli_cep" maxlength="9" placeholder="00000-000">
          </div>
          <div class="form-group" style="flex:2">
            <label>Logradouro:</label>
            <input type="text" name="logradouro" id="cli_logradouro" placeholder="Rua / Avenida">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group" style="flex:1">
            <label>Número:</label>
            <input type="text" name="numero" id="cli_numero" placeholder="Nº">
          </div>
          <div class="form-group" style="flex:2">
            <label>Bairro:</label>
            <input type="text" name="bairro" id="cli_bairro" placeholder="Bairro">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group" style="flex:2">
            <label>Cidade:</label>
            <input type="text" name="cidade" id="cli_cidade" placeholder="Cidade">
          </div>
          <div class="form-group" style="flex:1">
            <label>UF:</label>
            <input type="text" name="uf" id="cli_uf" maxlength="2" placeholder="UF">
          </div>
        </div>

        <input type="hidden" name="endereco" id="cli_endereco">

        <div class="form-row">
          <div class="form-group">
            <label>Modelo do aparelho:</label>
            <input type="text" name="modelo" placeholder="Ex: Galaxy A32, iPhone 11" required>
          </div>

          <div class="form-group" style="position:relative">
            <label>Serviço prestado:</label>

            <input
              type="text"
              name="servico_fake"
              id="servicoInput"
              placeholder="Ex: tela, vidro, conector..."
              autocomplete="new-password"
              spellcheck="false"
              required
            >

            <input type="hidden" name="servico" id="servicoReal">

            <div class="auto-list" id="servicoSugestoes" hidden></div>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Data de entrada:</label>
            <input type="date" name="data" required value="<?= date('Y-m-d') ?>">
          </div>
          <div class="form-group">
            <label>Hora de entrada:</label>
            <input type="time" name="hora" required value="<?= date('H:i') ?>">
          </div>
        </div>

        <div class="form-group">
          <label>Observações:</label>
          <textarea name="observacao" rows="3" placeholder="Detalhes adicionais..."></textarea>
        </div>

        <div class="form-row">
          <div class="form-group" style="flex:1">
            <label>💵 Valor Dinheiro / Pix (R$)</label>
            <input type="number" name="valor_dinheiro_pix" step="0.01" placeholder="0.00" inputmode="decimal">
          </div>
          <div class="form-group" style="flex:1">
            <label>💳 Valor Cartão (R$)</label>
            <input type="number" name="valor_cartao" step="0.01" placeholder="0.00" inputmode="decimal">
          </div>
        </div>

        <input type="hidden" name="valor_total" id="valor_total_hidden">
        <input type="hidden" name="metodo_pagamento" id="metodo_pagamento_hidden">

        <div class="form-group senha-linha">
          <div class="senha-row">
            <label for="senhaEscrita">Senha:</label>
            <canvas id="patternCanvas" width="130" height="130" style="width:130px;height:130px;"></canvas>
            <input type="text" id="senhaEscrita" name="senha_escrita" placeholder="Senha escrita (se houver)">
<div class="senha-checks" style="display: flex; gap: 20px;">
  
  <div class="checkbox-wrapper">
    <input type="radio" class="check" id="check-retirada" name="pagamento_momento" value="retirada" checked />
    <label for="check-retirada" class="label">
      <svg width="45" height="45" viewBox="0 0 95 95">
        <rect x="30" y="20" width="50" height="50" stroke="black" fill="none" rx="15" ry="15"></rect>
        <g transform="translate(0,-952.36222)">
          <path d="m 56,963 c -102,122 6,9 7,9 17,-5 -66,69 -38,52 122,-77 -7,14 18,4 29,-11 45,-43 23,-4" stroke="#cc2323" stroke-width="3" fill="none" class="path1"></path>
        </g>
      </svg>
      <span>Pagamento na retirada</span>
    </label>
  </div>

  <div class="checkbox-wrapper">
    <input type="radio" class="check" id="check-entrada" name="pagamento_momento" value="entrada" />
    <label for="check-entrada" class="label">
      <svg width="45" height="45" viewBox="0 0 95 95">
        <rect x="30" y="20" width="50" height="50" stroke="black" fill="none" rx="15" ry="15"></rect>
        <g transform="translate(0,-952.36222)">
          <path d="m 56,963 c -102,122 6,9 7,9 17,-5 -66,69 -38,52 122,-77 -7,14 18,4 29,-11 45,-43 23,-4" stroke="#cc2323" stroke-width="3" fill="none" class="path1"></path>
        </g>
      </svg>
      <span>Pagamento na entrada</span>
    </label>
  </div>

</div>


          </div>

          <input type="hidden" name="senha_padrao" id="senhaPadrao">
        </div>

        <p class="aviso-vermelho">
          Aparelho só será liberado mediante apresentação desta ordem de serviço.
        </p>

        <p class="aviso-multa">
          Caso o aparelho não seja retirado em até 30 (trinta) dias após a conclusão do serviço, será cobrada multa de 1% (um por cento) ao dia sobre o valor total do serviço, conforme o Artigo 408 do Código Civil Brasileiro.
        </p>

        <p class="assinatura">
          _______________________________________<br>
          <small>Assinatura do cliente</small>
        </p>

        <button type="submit" class="btn-submit">Salvar OS</button>
      </form>
    </div>
  </div>

  <div id="modalSignChoice" class="modal sign-modal" style="display:none;">
    <div class="modal-content sign-modal-content">
      <span class="close-btn" id="closeSignChoice">&times;</span>

      <div class="sign-head">
        <h2>Assinatura do cliente</h2>
        <p class="sign-sub">Você quer coletar uma assinatura agora?</p>
      </div>

      <input type="hidden" id="signChoiceOsId" value="">

      <div class="sign-choice-grid">
        <button type="button" class="sign-btn primary" id="btnSignNow">
          ✍️ Assinar neste dispositivo
        </button>

        <button type="button" class="sign-btn" id="btnSignOnPhone">
          📱 Assinar no celular
          <small>Gera link e QR</small>
        </button>

        <button type="button" class="sign-btn ghost" id="btnSkipSign">
          ✅ Já está assinado (⏭️ Clique para pular caso não tenha assinado)
        </button>
      </div>

      <div class="sign-share" id="signShareBox" hidden>
        <div class="sign-share-row">
          <input type="text" id="signShareLink" readonly>
          <button type="button" class="sign-btn small" id="btnCopySignLink">Copiar</button>
        </div>

        <div class="sign-qr-wrap">
          <div id="signQrBox" class="sign-qr"></div>
          <div class="sign-qr-hint">
            Abra o link no celular para assinar.
          </div>
        </div>
      </div>
    </div>
  </div>

  <div id="modalSignCanvas" class="modal sign-modal" style="display:none;">
    <div class="modal-content sign-modal-content" id="signContentBox">
      <span class="close-btn" id="closeSignCanvas">&times;</span>

      <div class="sign-head">
        <h2 id="signTitle">Assinatura do cliente</h2>
        <p class="sign-sub">Assine com o dedo ou mouse.</p>
      </div>

      <input type="hidden" id="signCanvasOsId" value="">

      <div class="sign-canvas-wrap">
        <canvas id="signCanvas"></canvas>
      </div>
<div class="sign-actions">
  <button type="button" class="sign-btn ghost small" id="btnClearSign">
    Limpar
  </button>

  <div class="sign-actions-right">
    <button type="button" class="sign-btn small" id="btnBackSignCanvas">
      Voltar
    </button>
    <button type="button" class="sign-btn small" id="btnCancelSignCanvas">
      Cancelar
    </button>
    <button type="button" class="sign-btn primary small" id="btnSaveSignCanvas">
      Salvar assinatura
    </button>
  </div>
</div>

    </div>
  </div>

</div><script>
/* ============================================================
   VARS & CONFIG
   ============================================================ */
const IS_ADMIN = true;
const HAS_TECH_SIG_GLOBAL = <?= $enableTechSig === 1 ? 'true' : 'false' ?>;

/* ============================================================
   ✅ CARDS CLICÁVEIS (data-go="...")
   ============================================================ */
(function bindClickableCards(){
  const cards = document.querySelectorAll('.card[data-go]');
  cards.forEach(card => {
    card.setAttribute('role', 'button');
    card.tabIndex = 0;

    const go = () => {
      const url = (card.dataset.go || '').trim();
      if (url) window.location.href = url;
    };

    card.addEventListener('click', (e) => {
      // evita conflito se algum dia você colocar botão/link dentro do card
      if (e.target.closest('a,button,input,select,textarea')) return;
      go();
    });

    card.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        go();
      }
    });
  });
})();

/* ============================================================
   MODAL ADD OS
   ============================================================ */
/* ============================================================
   MODAL ADD OS
   ============================================================ */
const modal = document.getElementById('modalAddServico');
const openBtn = document.getElementById('addServicoBtn');
const closeBtn = document.getElementById('closeModal');

function openAddOS(){
  if (!modal) return;

  const agora = new Date();
  const campoData = document.querySelector('#modalAddServico input[name="data"]');
  const campoHora = document.querySelector('#modalAddServico input[name="hora"]');

  const pad = n => String(n).padStart(2, '0');
  const localYMD = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

  if (campoData) campoData.value = localYMD(agora);
  if (campoHora) {
    const h = String(agora.getHours()).padStart(2, '0');
    const m = String(agora.getMinutes()).padStart(2, '0');
    campoHora.value = `${h}:${m}`;
  }

  modal.style.display = 'flex';
  setTimeout(ajustarEscalaModal, 0);
}

function closeAddOS(){
  if (modal) modal.style.display = 'none';
}

if (openBtn) openBtn.addEventListener('click', openAddOS);
if (closeBtn) closeBtn.addEventListener('click', closeAddOS);

window.addEventListener('click', e => {
  if (e.target === modal) closeAddOS();
});

// ✅ ADICIONE ESTE BLOCO ABAIXO PARA FECHAR COM ESC
window.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    closeAddOS();
  }
});

/* ============================================================
   SENHA PADRÃO (canvas pattern)
   ============================================================ */
(() => {
  const canvas = document.getElementById('patternCanvas');
  if (!canvas) return;

  const ctx = canvas.getContext('2d');

  canvas.width  = 130;
  canvas.height = 130;

  const DOT_RADIUS = 6;
  const HIT_RADIUS = 8;
  const GRID = 3;
  const MARGIN = 20;
  const STEP = (canvas.width - MARGIN * 2) / (GRID - 1);

  const points = [];
  for (let row = 0; row < GRID; row++) {
    for (let col = 0; col < GRID; col++) {
      points.push({
        x: MARGIN + col * STEP,
        y: MARGIN + row * STEP,
        id: row * GRID + col + 1
      });
    }
  }

  let path = [];
  let isDrawing = false;

  function distance(a, b) {
    const dx = a.x - b.x;
    const dy = a.y - b.y;
    return Math.hypot(dx, dy);
  }

  function drawPattern(currentPos = null) {
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    if (path.length) {
      ctx.lineWidth = 3;
      ctx.strokeStyle = '#1976d2';
      ctx.lineCap = 'round';
      ctx.beginPath();
      ctx.moveTo(path[0].x, path[0].y);
      for (let i = 1; i < path.length; i++) ctx.lineTo(path[i].x, path[i].y);
      if (isDrawing && currentPos) ctx.lineTo(currentPos.x, currentPos.y);
      ctx.stroke();
    }

    for (const p of points) {
      ctx.beginPath();
      ctx.arc(p.x, p.y, DOT_RADIUS, 0, Math.PI * 2);
      const ativo = path.some(pt => pt.id === p.id);
      ctx.fillStyle = ativo ? '#1976d2' : '#888';
      ctx.fill();
    }
  }

  function findClosestPoint(pos) {
    let melhor = null;
    let melhorDist = HIT_RADIUS + 0.01;
    for (const p of points) {
      const d = distance(pos, p);
      if (d < melhorDist) {
        melhorDist = d;
        melhor = p;
      }
    }
    return melhor;
  }

  function between(a, b, c) {
    const cross = (b.y - a.y) * (c.x - a.x) - (b.x - a.x) * (c.y - a.y);
    if (Math.abs(cross) > 0.001) return false;

    const dot = (c.x - a.x) * (b.x - a.x) + (c.y - a.y) * (b.y - a.y);
    if (dot <= 0) return false;

    const lenSq = (b.x - a.x) ** 2 + (b.y - a.y) ** 2;
    if (dot >= lenSq) return false;

    return true;
  }

  function addPoint(p) {
    if (!p) return;
    if (path.some(pt => pt.id === p.id)) return;

    const last = path[path.length - 1];
    if (last) {
      for (const mid of points) {
        if (mid.id === last.id || mid.id === p.id) continue;
        if (path.some(pt => pt.id === mid.id)) continue;
        if (between(last, p, mid)) path.push(mid);
      }
    }
    path.push(p);
  }

  function pointerPos(ev) {
    const rect = canvas.getBoundingClientRect();
    const clientX = ev.touches ? ev.touches[0].clientX : ev.clientX;
    const clientY = ev.touches ? ev.touches[0].clientY : ev.clientY;

    const scaleX = canvas.width  / rect.width;
    const scaleY = canvas.height / rect.height;

    return {
      x: (clientX - rect.left) * scaleX,
      y: (clientY - rect.top)  * scaleY
    };
  }

  function start(ev) {
    ev.preventDefault();
    isDrawing = true;
    path = [];
    const pos = pointerPos(ev);
    const p = findClosestPoint(pos);
    if (p) addPoint(p);
    drawPattern(pos);
  }

  function move(ev) {
    if (!isDrawing) return;
    ev.preventDefault();
    const pos = pointerPos(ev);
    const p = findClosestPoint(pos);
    if (p) addPoint(p);
    drawPattern(pos);
  }

  function end(ev) {
    if (!isDrawing) return;
    ev.preventDefault();
    isDrawing = false;
    drawPattern();
    const hidden = document.getElementById('senhaPadrao');
    if (hidden) hidden.value = path.map(p => p.id).join('-');
  }

  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', move);
  window.addEventListener('mouseup', end);

  canvas.addEventListener('touchstart', start, { passive: false });
  canvas.addEventListener('touchmove', move, { passive: false });
  window.addEventListener('touchend', end, { passive: false });
  window.addEventListener('touchcancel', end, { passive: false });

  drawPattern();
})();

/* ============================================================
   FUNÇÕES de atualização (expostas)
   ============================================================ */
function atualizarCards() {
  fetch('includes/atualizar_cards.php', { cache:'no-store' })
    .then(res => res.json())
    .then(data => {
      const map = {
        'card-pendente':  data.pendente,
        'card-andamento': data.andamento,
        'card-orcamento': data.orcamento,
        'card-aguardando':data.aguardando,
        'card-concluidos':data.concluidos
      };
      for (const id in map) {
        const h2 = document.querySelector(`#${id} h2`);
        if (h2 && h2.textContent != String(map[id])) {
          h2.textContent = map[id];
          h2.classList.add('flash');
          setTimeout(() => h2.classList.remove('flash'), 400);
        }
      }
    })
    .catch(err => console.error('Erro ao atualizar cards:', err));
}
window.atualizarCards = atualizarCards;

function atualizarFeed() {
  const ul = document.querySelector('.feed-card .feed-list');
  if (!ul) return;

  fetch('includes/atualizar_feed.php', {
    cache: 'no-store',
    headers: { 'X-Requested-With': 'fetch' }
  })
    .then(res => res.json())
    .then(data => {
      if (!data || !data.ok || typeof data.html !== 'string') return;
      const novo = data.html.trim();
      const atual = ul.innerHTML.trim();
      if (novo && novo !== atual) ul.innerHTML = novo;
    })
    .catch(err => console.error('Erro ao atualizar feed:', err));
}
window.atualizarFeed = atualizarFeed;

function atualizarLateral() {
  fetch('includes/atualizar_lateral.php', {
    cache: 'no-store',
    headers: { 'X-Requested-With': 'fetch' }
  })
    .then(res => res.json())
    .then(data => {
      if (!data || !data.ok) return;

      if (typeof data.contador !== 'undefined') {
        const span = document.querySelector('.contador-diario');
        if (span && span.textContent != String(data.contador)) {
          span.textContent = data.contador;
          span.classList.add('flash');
          setTimeout(() => span.classList.remove('flash'), 400);
        }
      }

      if (typeof data.html === 'string') {
        const wrap = document.getElementById('servicos');
        if (wrap) {
          const old = wrap.innerHTML.trim();
          const next = data.html.trim();
          if (old !== next) wrap.innerHTML = next;
        }
      }
    })
    .catch(err => console.error('Erro ao atualizar lateral:', err));
}
window.atualizarLateral = atualizarLateral;

function atualizarFinanceiro() {
  if (!IS_ADMIN) return;

  fetch('includes/atualizar_financeiro.php', { cache:'no-store' })
    .then(res => res.json())
    .then(data => {
      const setVal = (id, val) => {
        const el = document.getElementById(id);
        if (!el) return;
        const novo = `R$ ${val}`;
        if (el.textContent !== novo) {
          el.textContent = novo;
          el.classList.add('flash');
          setTimeout(() => el.classList.remove('flash'), 400);
        }
      };

      const total = document.getElementById('totalPago');
      if (total) {
        const novoTotal = `R$ ${data.total_pago}`;
        if (total.textContent !== novoTotal) {
          total.textContent = novoTotal;
          total.classList.add('flash');
          setTimeout(() => total.classList.remove('flash'), 400);
        }
      }

      setVal('valorPix',      data.total_pix);
      setVal('valorCredito',  data.total_credito);
      setVal('valorDebito',   data.total_debito);
      setVal('valorDinheiro', data.total_dinheiro);
    })
    .catch(err => console.error('Erro ao atualizar financeiro:', err));
}
window.atualizarFinanceiro = atualizarFinanceiro;

/* ============================================================
   POLLING único
   ============================================================ */
function atualizarTudo() {
  atualizarCards();
  atualizarLateral();
  atualizarFeed();
  if (IS_ADMIN) atualizarFinanceiro();
}

window.addEventListener('load', () => {
  atualizarTudo();
  if (window.__dashInterval) clearInterval(window.__dashInterval);
  window.__dashInterval = setInterval(atualizarTudo, 30000);
});

/* ============================================================
   ✅ BOTÃO GARANTIA = REIMPRESSÃO APENAS (SEM ASSINATURA)
   ============================================================ */
document.addEventListener('click', function(e){
  const btn = e.target.closest('.os-garantia-btn');
  if (!btn) return;

  // ✅ impede qualquer outro listener de garantia de rodar
  e.preventDefault();
  e.stopImmediatePropagation();

  const li = btn.closest('li[data-id]');
  if (!li) return;

  const id = li.getAttribute('data-id');
  if (!id) return;

  const sel = li.querySelector('.status-select');
  const statusAtual = (sel?.value || sel?.getAttribute('data-status-atual') || '').trim();

  if (statusAtual !== 'concluido') {
    alert('A garantia só pode ser impressa após concluir a OS.');
    return;
  }

  if (btn.disabled) {
    alert('Garantia ainda não foi gerada para esta OS.');
    return;
  }

  const garantiaUrl = (li.getAttribute('data-garantia-url') || '').trim();
  if (!garantiaUrl) {
    alert('Garantia ainda não foi gerada para esta OS.');
    return;
  }

  const finalUrl = garantiaUrl.includes('?')
    ? garantiaUrl + '&_=' + Date.now()
    : garantiaUrl + '?_=' + Date.now();

  window.open(finalUrl, '_blank');
}, true);



/* ============================================================
   IMPRESSÃO OS + GARANTIA
   ============================================================ */
async function gerarEImprimirOS(id){
  await fetch(`includes/gerar_pdf_os.php?id=${id}&save=1`, { cache:'no-store' });
  const url = `includes/gerar_pdf_os.php?id=${id}&print=1&_=${Date.now()}`;
  window.open(url, '_blank');
}
// ✅ Imprimir OS existente SEM abrir assinatura e SEM forçar novo save
function imprimirOSDireto(id){
  const url = `includes/gerar_pdf_os.php?id=${id}&print=1&_=${Date.now()}`;
  window.open(url, '_blank');
}

async function gerarEImprimirGarantia(id, opts = {}){
  const base = `includes/gerar_pdf_garantia.php?id=${id}`;
  const noSign = opts.noSign ? '&no_sign=1' : '';

  // ✅ gera/salva HTML/pdf base, mas já sinaliza "sem assinatura"
  await fetch(base + '&save=1' + noSign, { cache: 'no-store' });

  const url = base + '&print=1' + noSign + '&_=' + Date.now();
  window.open(url, '_blank');
}


/* ============================================================
   ✅ NOVO FLUXO: assinatura + impressão
   - Se assinar: imprime após salvar assinatura.
   - Se pular: imprime mesmo assim.
   ============================================================ */
async function fluxoAssinaturaEImpressao(osId){
  if (typeof window.abrirCardAssinatura === 'function') {
    try {
      const result = await window.abrirCardAssinatura(osId, { autoPrint: true });
      // Se pulou assinatura, ainda assim imprime
      if (result && result.skipped && !result.signed) {
        await gerarEImprimirOS(osId);
      }
      // Se assinou + autoPrint, o próprio card já chamou gerarEImprimirOS
      return;
    } catch (e) {
      console.error('Falha no fluxo de assinatura:', e);
    }
  }
  // fallback
  await gerarEImprimirOS(osId);
}
/* ============================================================
   ✅ NOVO FLUXO: assinatura + impressão da GARANTIA
   - Se assinar: imprime após salvar assinatura da garantia.
   - Se pular: imprime mesmo assim.
   ============================================================ */
async function fluxoAssinaturaGarantiaEImpressao(osId){
  if (typeof window.abrirCardAssinaturaGarantia === 'function') {
    try {
      const result = await window.abrirCardAssinaturaGarantia(osId, { autoPrint: true });

      // ✅ Se pulou, imprime FORÇANDO sem assinatura
      if (result && result.skipped && !result.signed) {
        await gerarEImprimirGarantia(osId, { noSign: true });
      }

      return;
    } catch (e) {
      console.error('Falha no fluxo de assinatura da garantia:', e);
    }
  }

  // fallback seguro
  await gerarEImprimirGarantia(osId, { noSign: true });
}


// ✅ Reimpressão NÃO chama assinatura
document.addEventListener('click', function(e){
  const btn = e.target.closest('.os-print-btn');
  if (!btn) return;

  const li = btn.closest('li[data-id]');
  if (!li) return;

  const id = li.getAttribute('data-id');
  if (id) imprimirOSDireto(id);
});




/* ============================================================
   FUNÇÕES utilitárias de número
   ============================================================ */
const toNum = v => {
  if (v == null) return 0;
  let s = String(v).trim().replace(/[R$\s]/g, '');

  const hasComma = s.includes(',');
  const hasDot   = s.includes('.');

  if (hasComma && hasDot) {
    s = s.replace(/\./g, '').replace(',', '.');
  } else if (hasComma) {
    s = s.replace(',', '.');
  }

  const n = Number(s);
  return isNaN(n) ? 0 : n;
};

const fmtBR = n =>
  new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'})
    .format(Number(n||0));

/* ============================================================
   MODAL PAGAMENTO (CORRIGIDO PARA SALVAR COLUNAS DE PAGAMENTO)
   ============================================================ */
function abrirModalPagamento({ id, onCancel, onConfirm, statusFinal = 'concluido', valoresIniciais = null }) {
  
  // 1. Tenta pegar valores passados diretamente (Fluxo Entrada)
  let dinPix = 0;
  let cartao = 0;

  if (valoresIniciais) {
    dinPix = Number(valoresIniciais.dinPix || 0);
    cartao = Number(valoresIniciais.cartao || 0);
  } else {
    // 2. Se não, tenta pegar da lista (Fluxo Retirada/Painel)
    const li = document.querySelector(`li[data-id="${id}"]`);
    if (!li) { alert('Não encontrei a OS na lista.'); return; }
    dinPix = toNum(li.getAttribute('data-valor_dinheiro_pix'));
    cartao = toNum(li.getAttribute('data-valor_cartao'));
  }

  const label = n => (Number(n) > 0 ? fmtBR(n) : '—');

  document.querySelectorAll('.modal-pagamento').forEach(m => m.remove());

  const modalPg = document.createElement('div');
  modalPg.className = 'modal-pagamento show';
  
  // HTML do Modal
  modalPg.innerHTML = `
    <div class="modal-pagamento-content">
      <h2>${statusFinal === 'pendente' ? 'Receber na Entrada' : 'Finalizar Pagamento'}</h2>

      <div class="grid-opcoes">
        <button class="opcao" data-tipo="dinheiro">💵 Dinheiro<br><small>${label(dinPix)}</small></button>
        <button class="opcao" data-tipo="pix">🟢 Pix<br><small>${label(dinPix)}</small></button>
        <button class="opcao" data-tipo="credito">💳 Crédito<br><small>${label(cartao)}</small></button>
        <button class="opcao" data-tipo="debito">💳 Débito<br><small>${label(cartao)}</small></button>
        <button class="opcao destaque" data-tipo="misto">🧩 Pagamento misto</button>
      </div>

      <div class="footer-acoes">
        <button class="cancel-btn">Cancelar</button>
      </div>
    </div>
  `;
  document.body.appendChild(modalPg);

  // CSS injetado se não existir (mantido igual)
  if (!document.getElementById('__modalPgCSS_v2')) {
    const s = document.createElement('style');
    s.id = '__modalPgCSS_v2';
    s.textContent = `
      .modal-pagamento{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.5);z-index:9999}
      .modal-pagamento-content{background:#232832;border:1px solid #2e343d;border-radius:12px;padding:18px;width:min(520px,92vw);color:#e8edf2;box-shadow:0 10px 30px rgba(0,0,0,.4)}
      html[data-theme="light"] .modal-pagamento-content{background:#fff;color:#0f172a;border:1px solid rgba(15,23,42,.12)}
      .desc{opacity:.85;margin:6px 0 12px}
      .grid-opcoes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
      .opcao{padding:14px 12px;border-radius:12px;border:1px solid #2e343d;background:#2b3038;color:#e8edf2;cursor:pointer;text-align:center;font-weight:600}
      html[data-theme="light"] .opcao{background:#f8fafc;color:#0f172a;border:1px solid rgba(15,23,42,.14)}
      .opcao small{display:block;opacity:.8;font-weight:500;margin-top:4px}
      .opcao:hover{outline:1px solid #4db3ff}
      .opcao.destaque{grid-column:1/-1;border-color:#4db3ff}
      .footer-acoes{display:flex;justify-content:flex-end;margin-top:14px}
      .cancel-btn{padding:10px 14px;border-radius:10px;border:1px solid #e05c5c;background:#2b3038;color:#e8edf2;cursor:pointer}
      html[data-theme="light"] .cancel-btn{background:#fff;color:#0f172a}
      .linha{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px}
      .linha input{width: 90%; border: 2px solid #38bdf8 !important; padding:10px;border-radius:10px;border:1px solid #2e343d;background:#1f2329;color:#e8edf2}
      html[data-theme="light"] .linha input{background:#fff;border:1px solid rgba(15,23,42,.15);color:#0f172a}
      .resumo{margin-top:8px;text-align:center;opacity:.9}
      .acoes{display:flex;justify-content:space-between;margin-top:12px}
      .confirm-btn{padding:10px 14px;border-radius:10px;border:1px solid #43d17c;background:#2b3038;color:#e8edf2;cursor:pointer}
      html[data-theme="light"] .confirm-btn{background:#fff;color:#0f172a}
      .back-btn{padding:10px 14px;border-radius:10px;border:1px solid #2e343d;background:#2b3038;color:#e8edf2;cursor:pointer}
      html[data-theme="light"] .back-btn{background:#fff;color:#0f172a;border:1px solid rgba(15,23,42,.15)}
    `;
    document.head.appendChild(s);
  }

  const close = () => {
    modalPg.remove();
    onCancel && onCancel();
  };
  
  modalPg.querySelector('.cancel-btn').onclick = close;
  modalPg.addEventListener('click', (e)=>{ if (e.target === modalPg) close(); });

  // --- LÓGICA DE FINALIZAÇÃO E DISTRIBUIÇÃO DE VALORES ---
  async function finalizar(tipo, valores = {}) {
    try {
      let metodo = tipo; // 'pix', 'dinheiro', 'credito', 'debito', 'misto'
      
      // Inicializa variáveis zeradas
      let vPix = 0.0, vDin = 0.0, vCred = 0.0, vDeb = 0.0;
      let valor_total = 0.0;

      // 1. Distribui os valores nas variáveis corretas
      if (tipo === 'dinheiro') {
        if (dinPix <= 0) return alert('Valor Dinheiro/Pix está zerado.');
        vDin = dinPix;
      } 
      else if (tipo === 'pix') {
        if (dinPix <= 0) return alert('Valor Dinheiro/Pix está zerado.');
        vPix = dinPix;
      } 
      else if (tipo === 'credito') {
        if (cartao <= 0) return alert('Valor Cartão está zerado.');
        vCred = cartao;
      } 
      else if (tipo === 'debito') {
        if (cartao <= 0) return alert('Valor Cartão está zerado.');
        vDeb = cartao;
      } 
      else if (tipo === 'misto') {
        // Pega do formulário misto
        vPix  = toNum(valores.pix);
        vDin  = toNum(valores.dinheiro);
        vCred = toNum(valores.credito);
        vDeb  = toNum(valores.debito);
        
        // Verifica se tem algo preenchido
        const soma = vPix + vDin + vCred + vDeb;
        if (soma <= 0) return alert('Informe algum valor.');
      } else {
        return alert('Tipo inválido.');
      }

      // 2. Calcula Total
      valor_total = vPix + vDin + vCred + vDeb;

      // 3. Monta Payload explícito para o Backend
      // Agora enviamos CADA coluna separadamente
      const payload = new URLSearchParams({
        id: id,
        status: statusFinal,
        
        metodo_pagamento: metodo, // 'pix', 'misto', etc.
        pago: '1',                // Força flag de pago
        
        // Colunas de VALORES PAGOS (não as de cobrança)
        valor_pix:      vPix.toFixed(2),
        valor_dinheiro: vDin.toFixed(2),
        valor_credito:  vCred.toFixed(2),
        valor_debito:   vDeb.toFixed(2),
        
        valor_total:    valor_total.toFixed(2)
      });

      const resp = await fetch('includes/atualizar_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: payload
      });

      if (!resp.ok) throw new Error(await resp.text());

      // Se for concluído, tenta abrir garantia
      if (statusFinal === 'concluido') {
          try {
            await fluxoAssinaturaGarantiaEImpressao(id);
          } catch (e) { console.error(e); }
      }

      modalPg.remove();
      onConfirm && onConfirm({
        tipo_pagamento: metodo,
        valor_total: valor_total.toFixed(2)
      });

      setTimeout(atualizarTudo, 350);

    } catch (e) {
      console.error(e);
      alert('Erro ao salvar pagamento. Verifique o console.');
    }
  }

  // --- EVENTOS DOS BOTÕES ---
  modalPg.querySelectorAll('.opcao').forEach(btn => {
    btn.addEventListener('click', () => {
      const tipo = btn.dataset.tipo;
      
      // Se não for misto, já finaliza direto com o valor cheio na categoria certa
      if (tipo !== 'misto') return finalizar(tipo);

      // Se for misto, abre o sub-form
      const box = modalPg.querySelector('.modal-pagamento-content');
      box.innerHTML = `
        <h2>Pagamento misto</h2>
        <p class="desc">Distribua os valores:</p>
        <div class="linha">
          <div><label style="opacity:.85">Pix</label><input id="m_pix" type="number" step="0.01" min="0" placeholder="0.00"></div>
          <div><label style="opacity:.85">Dinheiro</label><input id="m_din" type="number" step="0.01" min="0" placeholder="0.00"></div>
        </div>
        <div class="linha">
          <div><label style="opacity:.85">Crédito</label><input id="m_cred" type="number" step="0.01" min="0" placeholder="0.00"></div>
          <div><label style="opacity:.85">Débito</label><input id="m_deb" type="number" step="0.01" min="0" placeholder="0.00"></div>
        </div>
        <div class="resumo" id="mix_resumo">Total: R$ 0,00</div>
        <div class="acoes">
          <button class="back-btn">Voltar</button>
          <button class="confirm-btn">Confirmar</button>
        </div>
      `;

      const $pix = box.querySelector('#m_pix');
      const $din = box.querySelector('#m_din');
      const $cred = box.querySelector('#m_cred');
      const $deb = box.querySelector('#m_deb');
      const $res = box.querySelector('#mix_resumo');

      const upd = () => {
        const total = toNum($pix.value) + toNum($din.value) + toNum($cred.value) + toNum($deb.value);
        $res.textContent = `Total: ${fmtBR(total)}`;
      };

      [$pix,$din,$cred,$deb].forEach(i=>i.addEventListener('input',upd));
      upd();

      box.querySelector('.back-btn').onclick = () => {
        modalPg.remove();
        abrirModalPagamento({ id, onCancel, onConfirm, statusFinal, valoresIniciais });
      };
      
      box.querySelector('.confirm-btn').onclick = () =>
        finalizar('misto', { 
            pix: $pix.value, 
            dinheiro: $din.value, 
            credito: $cred.value, 
            debito: $deb.value 
        });
    });
  });
}
window.abrirModalPagamento = abrirModalPagamento;

/* ============================================================
   STATUS SELECT - LISTENER ÚNICO (com lógica de pagamento)
   ============================================================ */
(function bindStatusSelectOnce(){
  if (window.__boundStatusSelectDashboard) return;
  window.__boundStatusSelectDashboard = true;

  const labels = {
    pendente:            'Pendente',
    em_andamento:        'Em andamento',
    concluido:           'Concluído',
    cancelado:           'Cancelado',
    orcamento:           'Orçamento',
    aguardando_retirada: 'Aguardando retirada'
  };

  function setClasse(li, status) {
    if (!li) return;
    li.classList.remove(
      'status-pendente','status-andamento','status-concluido',
      'status-orcamento','status-cancelado','status-retirada','status-desconhecido'
    );
    li.classList.add(
      status==='pendente'            ? 'status-pendente'  :
      status==='em_andamento'        ? 'status-andamento' :
      status==='concluido'           ? 'status-concluido' :
      status==='orcamento'           ? 'status-orcamento' :
      status==='cancelado'           ? 'status-cancelado' :
      status==='aguardando_retirada' ? 'status-retirada'  :
                                       'status-desconhecido'
    );
  }

  document.addEventListener('change', async function(e){
    const select = e.target?.closest?.('.status-select');
    if (!select) return;

    const id      = select.dataset.id;
    const status = select.value;
    const li      = select.closest('li');

    const prevStatus = select.getAttribute('data-status-atual') || '';
    const rotuloNovo = labels[status] || status;
    const rotuloAnt  = labels[prevStatus] || prevStatus;

    const msg = prevStatus
      ? `Tem certeza que deseja alterar o status da OS ${id} de "${rotuloAnt}" para "${rotuloNovo}"?`
      : `Tem certeza que deseja alterar o status da OS ${id} para "${rotuloNovo}"?`;

    if (!confirm(msg)) {
      if (prevStatus) select.value = prevStatus;
      setClasse(li, prevStatus || 'pendente');
      return;
    }

    // --- LÓGICA DE CONCLUSÃO (PAGAMENTO) ---
    if (status === 'concluido') {
        const isPago = li.getAttribute('data-pago') === '1';

        if (isPago) {
            // ✅ Se JÁ PAGO: Salva status 'concluido' direto e abre garantia
            try {
                const resp = await fetch('includes/atualizar_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ id, status: 'concluido' })
                });

                if (!resp.ok) {
                    const msgTxt = await resp.text();
                    alert(msgTxt || 'Erro ao concluir OS.');
                    throw new Error();
                }

                select.setAttribute('data-status-atual', 'concluido');
                setClasse(li, 'concluido');
                select.classList.add('flash-success');
                setTimeout(()=> select.classList.remove('flash-success'), 600);

                // Abre modal de garantia (apenas assinatura)
                await fluxoAssinaturaGarantiaEImpressao(id);
                setTimeout(atualizarTudo, 350);

            } catch (err) {
                console.error(err);
                if (prevStatus) select.value = prevStatus;
                select.setAttribute('data-status-atual', prevStatus);
                setClasse(li, prevStatus || 'pendente');
            }
            return;
        } else {
            // ❌ Se NÃO PAGO: Abre modal de pagamento
            abrirModalPagamento({
                id,
                statusFinal: 'concluido',
                onCancel: () => {
                    const prev = prevStatus || 'em_andamento';
                    select.value = prev;
                    select.setAttribute('data-status-atual', prev);
                    setClasse(li, prev);
                },
                onConfirm: () => {
                    select.classList.add('flash-success');
                    setTimeout(()=> select.classList.remove('flash-success'), 600);
                    select.setAttribute('data-status-atual', 'concluido');
                    setClasse(li, 'concluido');
                }
            });
            return;
        }
    }

    // --- OUTROS STATUS (Normal) ---
    select.setAttribute('data-status-atual', status);
    setClasse(li, status);

    try {
      const resp = await fetch('includes/atualizar_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ id, status })
      });

      if (!resp.ok) {
        const msgTxt = await resp.text();
        alert(msgTxt || 'Erro ao atualizar status.');
        if (prevStatus) select.value = prevStatus;
        select.setAttribute('data-status-atual', prevStatus);
        setClasse(li, prevStatus || 'pendente');
        return;
      }

      select.classList.add('flash-success');
      setTimeout(()=> select.classList.remove('flash-success'), 600);
      setTimeout(atualizarTudo, 350);

    } catch (err) {
      console.error('Erro ao atualizar status:', err);
      alert('Erro ao atualizar status da OS.');
      if (prevStatus) select.value = prevStatus;
      select.setAttribute('data-status-atual', prevStatus);
      setClasse(li, prevStatus || 'pendente');
    }
  }, true);
})();
/* ============================================================
   AUTOCOMPLETE CPF (clientes)
   ============================================================ */
(function(){
  const byId = s => document.getElementById(s);

  const $id   = byId('client_id');
  const $cpf  = byId('cli_cpf');
  const $listCPF = byId('auto_cpf');

  if (!$cpf || !$listCPF) return;

  function debounce(fn, ms=220){ let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a),ms); }; }
  const onlyDigits = s => (s||'').replace(/\D+/g,'');

  async function buscarClientes(q){
    if (!q) return [];
    const url = new URL('./includes/buscar_clientes.php', window.location);
    url.searchParams.set('q', q);
    url.searchParams.set('por', 'cpf');
    const r = await fetch(url, {cache:'no-store', headers:{'X-Requested-With':'fetch'}});
    if(!r.ok) return [];
    const j = await r.json();
    return Array.isArray(j?.data) ? j.data : [];
  }

  function preencherCliente(c) {
    if (!c) return;

    const get = id => document.getElementById(id);

    if (get('client_id'))     get('client_id').value     = c.id || '';
    if (get('cli_nome'))      get('cli_nome').value      = c.nome || '';
    if (get('cli_telefone')) get('cli_telefone').value = c.telefone || '';
    if (get('cli_cpf'))       get('cli_cpf').value       = c.cpf || '';

    if (get('cli_cep'))         get('cli_cep').value         = c.cep || '';
    if (get('cli_logradouro')) get('cli_logradouro').value = c.logradouro || '';
    if (get('cli_numero'))      get('cli_numero').value      = c.numero || '';
    if (get('cli_bairro'))      get('cli_bairro').value      = c.bairro || '';
    if (get('cli_cidade'))      get('cli_cidade').value      = c.cidade || '';
    if (get('cli_uf'))          get('cli_uf').value          = c.uf || '';

    if (get('cli_endereco')) {
      get('cli_endereco').value = [
        c.logradouro || '',
        c.numero ? ', ' + c.numero : '',
        c.bairro ? ' — ' + c.bairro : '',
        c.cidade ? ' — ' + c.cidade : '',
        c.uf ? '/' + c.uf : '',
        c.cep ? ' — CEP ' + c.cep : ''
      ].join('').trim();
    }
  }

  function renderLista(itens){
    if (!itens.length){
      $listCPF.innerHTML = '<div class="auto-item auto-muted">Nenhum cliente encontrado</div>';
      $listCPF.hidden = false;
      return;
    }

    $listCPF.innerHTML = itens.map(c => `
      <div class="auto-item" data-id="${c.id}">
        <div><strong>${c.nome||'-'}</strong></div>
        <div class="auto-muted">${c.cpf||''} • ${c.telefone||''}</div>
      </div>
    `).join('');

    $listCPF.hidden = false;

    $listCPF.querySelectorAll('.auto-item').forEach(el=>{
      el.addEventListener('click', ()=>{
        const id = Number(el.dataset.id||0);
        const i  = itens.find(x => Number(x.id)===id);
        if(i){ preencherCliente(i); }
        $listCPF.hidden = true;
      });
    });
  }

  $cpf.addEventListener('input', ()=>{ if ($id) $id.value = ''; });

  const buscarCPF = debounce(async ()=>{
    const raw = ($cpf.value||'').trim();
    const dig = onlyDigits(raw);
    if(dig.length < 3){ $listCPF.hidden = true; return; }
    const itens = await buscarClientes(dig);
    renderLista(itens);
  }, 250);

  $cpf.addEventListener('input', buscarCPF);
  $cpf.addEventListener('focus', buscarCPF);

  document.addEventListener('click', e=>{
    if(!($listCPF.contains(e.target) || $cpf.contains(e.target))) $listCPF.hidden = true;
  });
})();

/* ============================================================
   VIA CEP + montagem endereço oculto
   ============================================================ */
const camposEndereco = {
  cep: document.getElementById('cli_cep'),
  logradouro: document.getElementById('cli_logradouro'),
  numero: document.getElementById('cli_numero'),
  bairro: document.getElementById('cli_bairro'),
  cidade: document.getElementById('cli_cidade'),
  uf: document.getElementById('cli_uf'),
  endereco: document.getElementById('cli_endereco')
};

if (camposEndereco.cep) {
  camposEndereco.cep.addEventListener('input', e => {
    let v = e.target.value.replace(/\D/g, '').slice(0, 8);
    if (v.length > 5) v = v.slice(0, 5) + '-' + v.slice(5);
    e.target.value = v;
  });
}

async function buscarCEP(cep) {
  try {
    const res = await fetch(`https://viacep.com.br/ws/${cep}/json/`, { cache:'no-store' });
    const data = await res.json();

    if (data.erro) {
      alert('❌ CEP não encontrado.');
      return;
    }

    if (camposEndereco.logradouro) camposEndereco.logradouro.value = data.logradouro || '';
    if (camposEndereco.bairro)      camposEndereco.bairro.value      = data.bairro || '';
    if (camposEndereco.cidade)      camposEndereco.cidade.value      = data.localidade || '';
    if (camposEndereco.uf)          camposEndereco.uf.value          = data.uf || '';

    montarEnderecoCompleto();
  } catch (err) {
    console.error('Erro ao buscar CEP:', err);
  }
}

function montarEnderecoCompleto() {
  const { logradouro, numero, bairro, cidade, uf, cep, endereco } = camposEndereco;
  if (!endereco) return;

  const partes = [
    logradouro?.value || '',
    numero?.value ? ', ' + numero.value : '',
    bairro?.value ? ' — ' + bairro.value : '',
    cidade?.value ? ' — ' + cidade.value : '',
    uf?.value ? '/' + uf.value : '',
    cep?.value ? ' — CEP ' + cep.value : ''
  ];
  endereco.value = partes.join('').trim();
}

if (camposEndereco.cep) {
  camposEndereco.cep.addEventListener('input', () => {
    const cepNum = camposEndereco.cep.value.replace(/\D/g, '');
    if (cepNum.length === 8) buscarCEP(cepNum);
  });
}

['input', 'change'].forEach(evt => {
  for (const key of ['logradouro', 'numero', 'bairro', 'cidade', 'uf', 'cep']) {
    if (camposEndereco[key]) {
      camposEndereco[key].addEventListener(evt, montarEnderecoCompleto);
    }
  }
});

/* ============================================================
   ESCALA do modal (desktop) - AJUSTADO
   ============================================================ */
function ajustarEscalaModal() {
  const mc = document.querySelector('#modalAddServico .modal-content');
  if (!mc) return;

  const isMobile = window.innerWidth <= 768;
  if (isMobile) {
    mc.style.transform = 'scale(1)';
    mc.style.margin = '0';
    mc.style.transformOrigin = '';
    return;
  }

  mc.style.maxHeight = 'none';
  mc.style.height = 'auto';
  mc.style.overflowY = 'hidden';
  mc.style.overflowX = 'hidden';
  mc.style.margin = '0';

  const modalHeight = mc.scrollHeight;
  const modalWidth  = mc.offsetWidth;

  // ALTERAÇÃO 1: Reduzido de 0.98 para 0.90 (90%) para criar margem em cima e embaixo
  const viewportHeight = window.innerHeight * 0.90; 
  const viewportWidth  = window.innerWidth * 0.95;

  const scaleH = viewportHeight / modalHeight;
  const scaleW = viewportWidth  / modalWidth;

  const scale = Math.min(scaleH, scaleW, 1);
  
  mc.style.transformOrigin = 'center center';
  
  // ALTERAÇÃO 2: Adicionado 'translateY(-40px)' para forçar o modal a subir visualmente
  mc.style.transform = `scale(${scale}) translateY(-40px)`;
}

window.addEventListener('resize', ajustarEscalaModal);
window.addEventListener('load', ajustarEscalaModal);

/* ============================================================
   SERVIÇO PRESTADO - sugestões + criação automática
   ============================================================ */
(function(){
  const input = document.getElementById('servicoInput');
  const box   = document.getElementById('servicoSugestoes');
  if (!input || !box) return;

  let SERVICOS = [];
  let carregando = false;
  let carregado  = false;
  let highlightedIndex = -1;

  const normaliza = (s) =>
    (s || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim();

  function distancia(a, b) {
    const m = a.length;
    const n = b.length;
    if (!m) return n;
    if (!n) return m;

    const dp = Array.from({ length: m + 1 }, () => new Array(n + 1));
    for (let i = 0; i <= m; i++) dp[i][0] = i;
    for (let j = 0; j <= n; j++) dp[0][j] = j;

    for (let i = 1; i <= m; i++) {
      for (let j = 1; j <= n; j++) {
        const custo = a[i - 1] === b[j - 1] ? 0 : 1;
        dp[i][j] = Math.min(
          dp[i - 1][j] + 1,
          dp[i][j - 1] + 1,
          dp[i - 1][j - 1] + custo
        );
      }
    }
    return dp[m][n];
  }

  async function carregarServicosPadrao() {
    if (carregando) return;
    carregando = true;
    try {
const r = await fetch('includes/config_api.php?action=list_servicos_padrao&public=1', {
  cache: 'no-store',
  headers: { 'X-Requested-With': 'fetch' }
});
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const j = await r.json();
      if (!j || j.ok === false) return;

      SERVICOS = (j.items || []).map(it => ({
        id:   Number(it.id || 0),
        nome: String(it.nome || '').trim(),
        norm: normaliza(it.nome)
      })).filter(s => s.nome);

      SERVICOS.sort((a,b) => a.nome.localeCompare(b.nome, 'pt-BR'));
      carregado = true;
    } catch (e) {
      console.error('Erro ao carregar serviços padrão:', e);
    } finally {
      carregando = false;
    }
  }

  function getSugestoes(termo) {
    const n = normaliza(termo);
    if (!n) return SERVICOS.slice(0, 15);

    const exatosOuContem =
      SERVICOS.filter(s => s.norm.includes(n) || n.includes(s.norm));

    if (exatosOuContem.length) return exatosOuContem.slice(0, 15);

    const candidatos = SERVICOS.map(s => {
      const d = distancia(n, s.norm);
      const maxLen = Math.max(n.length, s.norm.length) || 1;
      const score = 1 - d / maxLen;
      return { ...s, score };
    }).filter(s => s.score >= 0.5);

    candidatos.sort((a, b) => b.score - a.score);
    return candidatos.slice(0, 15);
  }

  function montarSugestoes(lista) {
    if (!lista.length) {
      box.innerHTML = '<div class="auto-item auto-muted">Nenhum serviço padrão encontrado</div>';
      box.hidden = false;
      highlightedIndex = -1;
      return;
    }

    box.innerHTML = lista.map((srv, idx) => `
      <div class="auto-item" data-idx="${idx}">${srv.nome}</div>
    `).join('');

    box.hidden = false;
    highlightedIndex = -1;

    box.querySelectorAll('.auto-item').forEach((el, idx) => {
      el.addEventListener('click', () => {
        const item = lista[idx];
        if (!item) return;
        input.value = item.nome;
        box.hidden = true;
      });
    });
  }

  async function atualizarSugestoes() {
    if (!carregado && !carregando) await carregarServicosPadrao();
    const lista = getSugestoes(input.value);
    montarSugestoes(lista);
  }

  input.addEventListener('input', atualizarSugestoes);
  input.addEventListener('focus', atualizarSugestoes);

  document.addEventListener('click', (e) => {
    if (box.contains(e.target) || e.target === input) return;
    box.hidden = true;
  });

  input.addEventListener('keydown', (e) => {
    if (box.hidden) return;

    const itens = Array.from(box.querySelectorAll('.auto-item'));
    if (!itens.length) return;

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      highlightedIndex = (highlightedIndex + 1) % itens.length;
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      highlightedIndex = (highlightedIndex - 1 + itens.length) % itens.length;
    } else if (e.key === 'Enter') {
      if (highlightedIndex >= 0 && highlightedIndex < itens.length) {
        e.preventDefault();
        const item = itens[highlightedIndex];
        const texto = item.textContent.trim();
        input.value = texto;
        box.hidden = true;
        highlightedIndex = -1;
      }
      return;
    } else {
      return;
    }

    itens.forEach((el, idx) => {
      el.classList.toggle('auto-highlight', idx === highlightedIndex);
    });
  });

  async function criarServicoPadrao(nome) {
    const limpo = nome.trim();
    if (!limpo) return nome;

    try {
      const r = await fetch('includes/config_api.php?action=save_servico_padrao', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nome: limpo, ativo: 1 })
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const j = await r.json();
      if (!j || j.ok === false) throw new Error(j.error || 'Erro ao salvar serviço.');

      const id = Number(j.id || 0);
      const novo = { id, nome: limpo, norm: normaliza(limpo) };
      SERVICOS.push(novo);
      SERVICOS.sort((a,b) => a.nome.localeCompare(b.nome, 'pt-BR'));

      return limpo;
    } catch (e) {
      console.error('Erro ao salvar serviço padrão:', e);
      alert('Não foi possível salvar esse serviço como padrão, mas a OS será salva mesmo assim.');
      return limpo;
    }
  }

  function encontrarExato(valor) {
    const n = normaliza(valor);
    if (!n) return null;
    return SERVICOS.find(s => s.norm === n) || null;
  }

  async function garantirServicoPadrao(valorBruto) {
    const valor = (valorBruto || '').trim();
    if (!valor) return '';

    if (!carregado && !carregando) await carregarServicosPadrao();

    const exato = encontrarExato(valor);
    if (exato) return exato.nome;

    const similares = getSugestoes(valor);
    if (similares.length > 0) {
      const s = similares[0];
      const usar = confirm(
        `Encontramos um serviço parecido: "${s.nome}".\n\n` +
        `Deseja usar ele no lugar de "${valor}"?`
      );
      if (usar) return s.nome;
      await criarServicoPadrao(valor);
      return valor;
    }

    const cadastrar = confirm(
      `O serviço "${valor}" ainda não está cadastrado como padrão.\n\n` +
        `Deseja cadastrá-lo agora para reutilizar no futuro?`
    );
    if (cadastrar) await criarServicoPadrao(valor);

    return valor;
  }

  window.garantirServicoPadrao = garantirServicoPadrao;

  carregarServicosPadrao();
})();

/* ============================================================
   VALORES no modal: soma e define total oculto
   ============================================================ */
(function(){
  const campoDinPix = document.querySelector('#modalAddServico [name="valor_dinheiro_pix"]');
  const campoCartao = document.querySelector('#modalAddServico [name="valor_cartao"]');
  const campoTotal  = document.getElementById('valor_total_hidden');
  const campoMetodo = document.getElementById('metodo_pagamento_hidden');

  if (!campoDinPix || !campoCartao || !campoTotal || !campoMetodo) return;

  function definirMetodoPagamento() {
    const vDin = parseFloat(campoDinPix.value) || 0;
    const vCar = parseFloat(campoCartao.value) || 0;

    if (vDin > 0 && vCar === 0) {
      campoTotal.value = vDin.toFixed(2);
    } else if (vCar > 0 && vDin === 0) {
      campoTotal.value = vCar.toFixed(2);
    } else if (vDin > 0 && vCar > 0) {
      campoTotal.value = (vDin + vCar).toFixed(2);
    } else {
      campoTotal.value = '';
    }

    campoMetodo.value = '';
  }

  [campoDinPix, campoCartao].forEach(c =>
    c.addEventListener('input', definirMetodoPagamento)
  );
})();

/* ============================================================
   SUBMIT ADD OS
   ============================================================ */
const formAdd = document.getElementById('formAddServico');
if (formAdd) {
  formAdd.addEventListener('submit', async function(e){
    e.preventDefault();

    const form = this;
    const nome = form.querySelector('[name="nome"]').value.trim();
    const telefone = form.querySelector('[name="telefone"]').value.trim();
    const cpf = form.querySelector('[name="cpf"]').value.trim();
    const servicoField = form.querySelector('#servicoInput');
    let servicoVal = servicoField ? servicoField.value.trim() : '';

    if (!servicoVal) {
      alert('Informe o serviço prestado.');
      servicoField && servicoField.focus();
      return;
    }

    if (typeof window.garantirServicoPadrao === 'function') {
      servicoVal = await window.garantirServicoPadrao(servicoVal);
      servicoField.value = servicoVal;
    }

    const servicoRealInput = document.getElementById('servicoReal');
    if (servicoRealInput) servicoRealInput.value = servicoVal;

    try {
      const clientIdInput = document.getElementById('client_id');
      if (cpf) {
        const rCli = await fetch('includes/verificar_ou_inserir_cliente.php', {
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded'},
          body:new URLSearchParams({
            nome, telefone, cpf,
            endereco: document.getElementById('cli_endereco')?.value || '',
            cep: document.getElementById('cli_cep')?.value || '',
            logradouro: document.getElementById('cli_logradouro')?.value || '',
            numero: document.getElementById('cli_numero')?.value || '',
            bairro: document.getElementById('cli_bairro')?.value || '',
            cidade: document.getElementById('cli_cidade')?.value || '',
            uf: document.getElementById('cli_uf')?.value || ''
          })
        });

        const c = await rCli.json();
        if (!c?.success) {
          alert(c?.message || 'Erro ao verificar cliente');
          return;
        }
        if (clientIdInput) clientIdInput.value = c.id;

      } else {
        if (clientIdInput) clientIdInput.value = '';
      }

      const fd = new FormData(form);
      const rOS = await fetch('includes/salvar_os.php', { method:'POST', body: fd });
      const jOS = await rOS.json();

      if (!jOS?.ok) throw new Error(jOS?.msg || 'Erro ao salvar OS');

      const novoId = jOS.id;

      // ==========================================================
      // ✅ LÓGICA DE PAGAMENTO NA ENTRADA
      // ==========================================================
      const tipoPagamento = form.querySelector('input[name="pagamento_momento"]:checked')?.value;
      
      if (tipoPagamento === 'entrada') {
          const vDin = parseFloat(form.querySelector('[name="valor_dinheiro_pix"]').value) || 0;
          const vCar = parseFloat(form.querySelector('[name="valor_cartao"]').value) || 0;

          if (vDin > 0 || vCar > 0) {
              // Aguarda o usuário confirmar o pagamento no modal
              await new Promise((resolve) => {
                  abrirModalPagamento({
                      id: novoId,
                      statusFinal: 'pendente', // IMPORTANTE: Mantém pendente
                      valoresIniciais: { dinPix: vDin, cartao: vCar },
                      onCancel: resolve, // Continua fluxo mesmo se cancelar
                      onConfirm: resolve // Continua fluxo
                  });
              });
          }
      }
      // ==========================================================

      // Fluxo normal: Assinatura OS + Impressão
      await fluxoAssinaturaEImpressao(novoId);

      closeAddOS();
      form.reset();

      setTimeout(atualizarTudo, 250);

    } catch (err){
      console.error(err);
      alert('Não foi possível salvar a OS.');
    }
  });
}
/* ============================================================
   REORDER MOBILE (ALINHAMENTO E ORDEM CORRIGIDOS - V3)
   Ordem: 1. Serviços, 2. Painéis, 3. Cards, 4. Financeiro
   ============================================================ */
(function () {
  const MOBILE_BREAK = 768;
  let initialized = false;

  // Armazena referências para restaurar no Desktop
  let refs = {
    servicos:   { parent: null, next: null },
    painel:     { parent: null, next: null },
    cards:      { parent: null, next: null },
    financeiro: { parent: null, next: null }
  };

  function initPositions() {
    if (initialized) return;
    
    // Seleciona os elementos
    const servicos   = document.querySelector('.servicos-card');
    const painel     = document.querySelector('.painel-status-grid');
    const cards      = document.querySelector('.cards-grid');
    const financeiro = document.querySelector('.card.financeiro');

    // Salva a posição original (Desktop)
    if (servicos) { refs.servicos.parent = servicos.parentNode; refs.servicos.next = servicos.nextElementSibling; }
    if (painel) { refs.painel.parent = painel.parentNode; refs.painel.next = painel.nextElementSibling; }
    if (cards) { refs.cards.parent = cards.parentNode; refs.cards.next = cards.nextElementSibling; }
    if (financeiro) { refs.financeiro.parent = financeiro.parentNode; refs.financeiro.next = financeiro.nextElementSibling; }
    
    initialized = true;
  }

  function restoreDesktop() {
    const servicos   = document.querySelector('.servicos-card');
    const painel     = document.querySelector('.painel-status-grid');
    const cards      = document.querySelector('.cards-grid');
    const financeiro = document.querySelector('.card.financeiro');

    // Restaura para os containers originais
    if (cards && refs.cards.parent) refs.cards.parent.insertBefore(cards, refs.cards.next);
    if (painel && refs.painel.parent) refs.painel.parent.insertBefore(painel, refs.painel.next);
    if (servicos && refs.servicos.parent) refs.servicos.parent.insertBefore(servicos, refs.servicos.next);
    if (financeiro && refs.financeiro.parent) refs.financeiro.parent.insertBefore(financeiro, refs.financeiro.next);
  }

  function applyMobileOrder() {
    const header = document.querySelector('.dashboard-header');
    const grid = document.querySelector('.grid-layout');

    // Elementos a mover
    const servicos   = document.querySelector('.servicos-card');
    const painel     = document.querySelector('.painel-status-grid');
    const cards      = document.querySelector('.cards-grid');
    const financeiro = document.querySelector('.card.financeiro');

    if (!header || !grid) return;
    const container = header.parentNode; // div.content

    // ===============================================
    // ORDEM DESEJADA NO MOBILE:
    // 1. Serviços -> 2. Painéis -> 3. Cards -> 4. Financeiro
    // ===============================================
    
    // Inserimos sequencialmente antes do Grid.
    // O resultado final será a ordem de inserção.
    
    // 1. Lista de Serviços
    if (servicos) container.insertBefore(servicos, grid);

    // 2. Painéis (Andamento, Concluídos, etc)
    if (painel) container.insertBefore(painel, grid);

    // 3. Cards Principais (Coloridos)
    if (cards) container.insertBefore(cards, grid);

    // 4. Resumo Financeiro
    if (financeiro) container.insertBefore(financeiro, grid);
  }

  function reorderDashboard() {
    initPositions();
    if (window.innerWidth <= MOBILE_BREAK) applyMobileOrder();
    else restoreDesktop();
  }

  window.addEventListener('load', reorderDashboard);
  window.addEventListener('resize', () => setTimeout(reorderDashboard, 150));
})();
<?php if ($isAdmin): ?>
/* ============================================================
   PAINÉIS DE STATUS (Andamento e Retirada)
   ============================================================ */
function atualizarPaineisStatus() {
  const boxAndamento = document.getElementById('listaAndamento');
  const boxRetirada = document.getElementById('listaRetirada');
  const boxConcluidos = document.getElementById('listaConcluidos'); // Novo
  
  if (!boxAndamento || !boxRetirada || !boxConcluidos) return;

  fetch('includes/atualizar_paineis_status.php', { cache: 'no-store' })
    .then(res => res.json())
    .then(data => {
      if (!data || !data.ok) return;

      if (boxAndamento.innerHTML !== data.html_andamento) {
         boxAndamento.innerHTML = data.html_andamento;
      }
      if (boxRetirada.innerHTML !== data.html_retirada) {
         boxRetirada.innerHTML = data.html_retirada;
      }
      // Novo bloco
      if (boxConcluidos.innerHTML !== data.html_concluidos) {
         boxConcluidos.innerHTML = data.html_concluidos;
      }
    })
    .catch(err => console.error('Erro ao atualizar painéis:', err));
}

// Adiciona ao polling global
const _oldAtualizarTudo = window.atualizarTudo;
window.atualizarTudo = function() {
    if (typeof _oldAtualizarTudo === 'function') _oldAtualizarTudo();
    atualizarPaineisStatus();
};

// Chama no load inicial se não tiver sido chamado pelo atualizarTudo ainda
window.addEventListener('load', () => {
    setTimeout(atualizarPaineisStatus, 500); 
});
<?php endif; ?>

/* ============================================================
   ✅ CARD DE ASSINATURA (PROMISE) — V3 DUAL
   - Mesmo modal/UX
   - Suporta OS e GARANTIA
   - Parâmetros diferentes no link:
       ?assinar=ID             (OS)
       ?assinar_garantia=ID    (GARANTIA)
   ============================================================ */
(function(){
  const byId = id => document.getElementById(id);

  const modalChoice = byId('modalSignChoice');
  const modalCanvas = byId('modalSignCanvas');
  if (!modalChoice || !modalCanvas) return;

  const inputChoiceId = byId('signChoiceOsId');
  const inputCanvasId = byId('signCanvasOsId');

  const shareBox  = byId('signShareBox');
  const shareLink = byId('signShareLink');
  const qrBox     = byId('signQrBox');

  const btnNow    = byId('btnSignNow');
  const btnPhone = byId('btnSignOnPhone');
  const btnSkip  = byId('btnSkipSign');

  const closeChoice = byId('closeSignChoice');
  const closeCanvas = byId('closeSignCanvas');

  const btnClear  = byId('btnClearSign');
  const btnBack   = byId('btnBackSignCanvas');
  const btnCancel = byId('btnCancelSignCanvas');
  const btnSave   = byId('btnSaveSignCanvas');

  const canvas = byId('signCanvas');
  const ctx = canvas?.getContext?.('2d');
  if (!canvas || !ctx) return;

  const signTitle = byId('signTitle'); // Novo: para mudar o título

  /* ---------- helpers UI ---------- */
  function show(el){ el.style.display = 'flex'; }
  function hide(el){ el.style.display = 'none'; }

  function hardResetChoiceUI(){
    if (shareBox) shareBox.hidden = true;
    if (qrBox) qrBox.innerHTML = '';
    if (shareLink) shareLink.value = '';
  }

  function closeAll(){
    hide(modalChoice);
    hide(modalCanvas);
    hardResetChoiceUI();
  }

  /* ---------- QR Code ---------- */
  async function ensureQR(){
    const QR = window.QRCode || window.qrcode;
    if (QR && typeof QR.toCanvas === 'function') return;

    await new Promise(resolve => {
      const s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js';
      s.async = true;
      s.onload = () => {
        if (!window.QRCode && window.qrcode) window.QRCode = window.qrcode;
        resolve();
      };
      s.onerror = resolve;
      document.head.appendChild(s);
    });

    if (!window.QRCode && window.qrcode) window.QRCode = window.qrcode;
  }

  function baseUrl(){
    const u = new URL(window.location.href);
    u.searchParams.delete('assinar');
    u.searchParams.delete('assinar_garantia');
    return u.toString();
  }

async function getSignLink(osId, tipo){
  const r = await fetch('includes/create_signature_link.php', {
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({ os_id: osId, tipo })
  });
  const j = await r.json().catch(()=>null);
  if(!r.ok || !j || !j.ok) throw new Error(j?.error || 'Falha ao gerar link.');
  return j.url;
}



  function renderQRImageFallback(text){
    if (!qrBox) return;
    const size = 140;
    const src =
      'https://api.qrserver.com/v1/create-qr-code/' +
      `?size=${size}x${size}&data=${encodeURIComponent(text)}`;

    qrBox.innerHTML = `
      <img
        src="${src}"
        alt="QR Code"
        style="width:120px;height:120px;object-fit:contain;border-radius:8px;"
        loading="lazy"
        referrerpolicy="no-referrer"
      />
    `;
  }

  async function renderQR(text){
    if (!qrBox) return;

    qrBox.innerHTML = '';
    await ensureQR();

    const QR = window.QRCode || window.qrcode;

    if (QR && typeof QR.toCanvas === 'function') {
      const c = document.createElement('canvas');
      qrBox.appendChild(c);

      try{
        QR.toCanvas(c, text, { margin: 1, width: 120 }, function(err){
          if (err) renderQRImageFallback(text);
        });
        return;
      } catch(e){
        renderQRImageFallback(text);
        return;
      }
    }

    renderQRImageFallback(text);
  }

  /* ---------- Motor de assinatura (suave multi-stroke) ---------- */
  let drawing = false;
  let strokes = [];
  let currentStroke = null;
  let hasStroke = false;

  function strokeColorByTheme(){
    return (document.documentElement.getAttribute('data-theme') === 'light')
      ? '#0f172a'
      : '#e8edf2';
  }

  function setupCtx(){
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = strokeColorByTheme();
    ctx.lineWidth = 5.6;
  }

  function drawStroke(pts){
    if (!pts || pts.length < 2) return;

    ctx.beginPath();
    ctx.moveTo(pts[0].x, pts[0].y);

    for (let i = 1; i < pts.length - 1; i++){
      const p = pts[i];
      const n = pts[i + 1];
      const mx = (p.x + n.x) / 2;
      const my = (p.y + n.y) / 2;
      ctx.quadraticCurveTo(p.x, p.y, mx, my);
    }

    const last = pts[pts.length - 1];
    ctx.lineTo(last.x, last.y);
    ctx.stroke();
  }

  function redraw(){
    const w = canvas.getBoundingClientRect().width;
    const h = canvas.getBoundingClientRect().height;
    ctx.clearRect(0,0,w,h);

    setupCtx();

    for (const s of strokes) drawStroke(s);

    if (currentStroke && drawing) drawStroke(currentStroke);

    hasStroke = strokes.some(s => s.length >= 2) || (currentStroke?.length >= 2);
  }

  function resizeCanvas(){
    const wrap = canvas.parentElement;
    const rect = wrap?.getBoundingClientRect();
    let wCss = rect?.width || 0;
    if (!wCss || wCss < 120) wCss = Math.min(window.innerWidth * 0.94, 560);

    const hCss = window.innerWidth <= 520 ? 210 : 190;
    const dpr  = window.devicePixelRatio || 1;

    canvas.style.width = wCss + 'px';
    canvas.style.height = hCss + 'px';
    canvas.width = Math.floor(wCss * dpr);
    canvas.height = Math.floor(hCss * dpr);

    ctx.setTransform(1,0,0,1,0,0);
    ctx.scale(dpr, dpr);

    setupCtx();
    redraw();
  }

  function clearCanvas(){
    drawing = false;
    strokes = [];
    currentStroke = null;
    hasStroke = false;

    const wPx = canvas.width;
    const hPx = canvas.height;

    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, wPx, hPx);

    canvas.width  = wPx;
    canvas.height = hPx;

    const dpr = window.devicePixelRatio || 1;
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.scale(dpr, dpr);

    setupCtx();
    redraw();
  }

  function getPos(ev){
    const r = canvas.getBoundingClientRect();
    const x = ev.clientX - r.left;
    const y = ev.clientY - r.top;
    return { x, y };
  }

  function onDown(ev){
    if (ev.pointerType === 'touch') ev.preventDefault();

    drawing = true;

    currentStroke = [];
    currentStroke.push(getPos(ev));
    strokes.push(currentStroke);

    redraw();
    canvas.setPointerCapture?.(ev.pointerId);
  }

  function onMove(ev){
    if (!drawing || !currentStroke) return;
    if (ev.pointerType === 'touch') ev.preventDefault();

    const p = getPos(ev);
    const last = currentStroke[currentStroke.length - 1];
    const dx = p.x - last.x;
    const dy = p.y - last.y;

    if ((dx*dx + dy*dy) < 1.4) return;

    currentStroke.push(p);
    redraw();
  }

  function onUp(ev){
    drawing = false;
    currentStroke = null;
    try { canvas.releasePointerCapture?.(ev.pointerId); } catch(_){}
    redraw();
  }

  canvas.style.touchAction = 'none';
  canvas.onpointerdown = null;
  canvas.onpointermove = null;
  canvas.onpointerup = null;
  canvas.onpointercancel = null;

  canvas.addEventListener('pointerdown', onDown);
  canvas.addEventListener('pointermove', onMove);
  canvas.addEventListener('pointerup', onUp);
  canvas.addEventListener('pointercancel', onUp);

  const __themeObsSign = new MutationObserver(() => redraw());
  __themeObsSign.observe(document.documentElement, { attributes:true, attributeFilter:['data-theme'] });

  window.addEventListener('resize', () => {
    if (modalCanvas.style.display === 'flex') {
      requestAnimationFrame(resizeCanvas);
    }
  });

  /* ---------- salvar no backend ---------- */
  async function salvarAssinaturaBackend(osId, dataUrl, endpoint, role='client'){
    try{
      const body = new URLSearchParams({
        os_id: String(osId),
        id: String(osId),

        data: dataUrl,
        assinatura: dataUrl,
        data_url: dataUrl,
        assinatura_base64: dataUrl,
        role: role // Envia quem está assinando
      });

      const r = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body
      });

      const j = await r.json().catch(() => null);
      if (j && j.ok === false) {
        alert(j.msg || 'Não foi possível salvar a assinatura.');
        return false;
      }

      return r.ok;
    }catch(e){
      console.warn('Falha ao salvar assinatura:', e);
      alert('Falha de rede ao salvar assinatura.');
      return false;
    }
  }

  /* ---------- fábrica de fluxo ---------- */
  function criarAbridor({ endpoint, printFn, paramKey }){
    return function(osId, opts){
      opts = opts || {};
      const autoPrint = !!opts.autoPrint;

      return new Promise((resolve) => {
        let done = false;
        let currentStep = 'client'; // client -> tech

        // Se for garantia, não tem assinatura de técnico (padrão antigo)
        const isGarantia = paramKey === 'assinar_garantia';
        // Se for OS e tiver global, usa. Senão, false.
        const needTechSig = (typeof HAS_TECH_SIG_GLOBAL !== 'undefined') ? HAS_TECH_SIG_GLOBAL : false;

        const finish = (payload) => {
          if (done) return;
          done = true;
          closeAll();

          if (btnNow)   btnNow.onclick = null;
          if (btnPhone) btnPhone.onclick = null;
          if (btnSkip)  btnSkip.onclick = null;
          if (btnClear) btnClear.onclick = null;
          if (btnBack)  btnBack.onclick = null;
          if (btnCancel) btnCancel.onclick = null;
          if (btnSave)  btnSave.onclick = null;

          if (closeChoice) closeChoice.onclick = null;
          if (closeCanvas) closeCanvas.onclick = null;

          resolve(payload || {});
        };

        if (inputChoiceId) inputChoiceId.value = String(osId);
        if (inputCanvasId) inputCanvasId.value = String(osId);

        hardResetChoiceUI();
        clearCanvas();

        // UI Reset
        if (signTitle) {
            signTitle.textContent = "Assinatura do cliente";
            signTitle.style.color = "";
        }
        const contentBox = byId('signContentBox');
        if(contentBox) contentBox.style.borderColor = "";

        const outChoice = (e)=>{ if(e.target === modalChoice) finish({ skipped:true, signed:false }); };
        // const outCanvas = (e)=>{ if(e.target === modalCanvas) finish({ skipped:true, signed:false }); }; // Removido para evitar fechar sem querer no fluxo duplo

        modalChoice.addEventListener('click', outChoice, { once:true });
        // modalCanvas.addEventListener('click', outCanvas, { once:true });

        if (closeChoice) closeChoice.onclick = () => finish({ skipped:true, signed:false });
        if (closeCanvas) closeCanvas.onclick = () => finish({ skipped:true, signed:false });

        if (btnSkip) btnSkip.onclick = () => finish({ skipped:true, signed:false });

        if (btnNow){
          btnNow.onclick = () => {
            hide(modalChoice);
            show(modalCanvas);

            requestAnimationFrame(() => {
              requestAnimationFrame(() => {
                resizeCanvas();
                clearCanvas();
              });
            });
          };
        }

if (btnPhone){
  btnPhone.onclick = async () => {
    try{
      const tipo = (paramKey === 'assinar_garantia') ? 'garantia' : 'os';
      const url = await getSignLink(osId, tipo);

      if (shareLink) shareLink.value = url;
      if (shareBox) shareBox.hidden = false;
      await renderQR(url);
    }catch(e){
      console.error(e);
      alert('Não foi possível gerar o link de assinatura.');
    }
  };
}


        const btnCopy = byId('btnCopySignLink');
        if (btnCopy){
          btnCopy.onclick = async () => {
            try{
              await navigator.clipboard.writeText(shareLink?.value || '');
              btnCopy.textContent = 'Copiado!';
              setTimeout(()=> btnCopy.textContent = 'Copiar', 900);
            }catch(_){
              alert('Não foi possível copiar.');
            }
          };
        }

        if (btnClear)  btnClear.onclick  = clearCanvas;
        
        // Botão Cancelar fecha tudo
        if (btnCancel) btnCancel.onclick = () => finish({ skipped:true, signed:false });

        // Botão Voltar (Apenas no passo 1 volta para escolha, no passo 2 volta para cliente?)
        // Simplificação: Voltar sempre vai para escolha se for step 1
        if (btnBack) {
          btnBack.onclick = () => {
            if (currentStep === 'tech') {
                // Se voltar do técnico, volta para cliente (reseta estado)
                currentStep = 'client';
                signTitle.textContent = "Assinatura do cliente";
                signTitle.style.color = "";
                if(contentBox) contentBox.style.borderColor = "";
                clearCanvas();
                return;
            }
            hide(modalCanvas);
            hardResetChoiceUI();
            show(modalChoice);
            clearCanvas();
          };
        }

        if (btnSave){
          btnSave.onclick = async () => {
            if (!hasStroke) {
              alert('Assine no campo antes de salvar.');
              return;
            }

            const dataUrl = canvas.toDataURL('image/png');
            
            // Salva etapa atual
            const ok = await salvarAssinaturaBackend(osId, dataUrl, endpoint, currentStep);
            if (!ok) return;
// ... DENTRO DE btnSave.onclick ...

if (currentStep === 'client' && needTechSig) {
    // 1. Muda estado para técnico
    currentStep = 'tech';
    clearCanvas();

    // 2. Busca o elemento do título NOVAMENTE para garantir
    const tituloElemento = document.getElementById('signTitle');
    const boxConteudo = document.getElementById('signContentBox');
    const canvasWrap = document.querySelector('.sign-canvas-wrap');

    // 3. Aplica a mudança de texto e cor COM !IMPORTANT
    if (tituloElemento) {
        tituloElemento.textContent = "Assinatura do Técnico";
        
        // AQUI ESTÁ O SEGREDO: O 'important' força a cor sobrepor qualquer CSS do tema
        tituloElemento.style.setProperty('color', '#a78bfa', 'important'); 
    }

    // 4. Aplica cor na borda do modal
    if (boxConteudo) {
        boxConteudo.style.setProperty('border-color', '#a78bfa', 'important');
    }

    // 5. Aplica cor e brilho na área da assinatura
    if (canvasWrap) {
        canvasWrap.style.setProperty('border-color', '#a78bfa', 'important');
        canvasWrap.style.setProperty('box-shadow', '0 0 30px rgba(167, 139, 250, 0.3)', 'important');
    }

    alert('Assinatura do cliente salva! Solicite a assinatura do técnico.');
    return;
}

            // Se chegou aqui, acabou (ou era só cliente, ou acabou de salvar técnico)
            if (autoPrint && typeof printFn === 'function') {
              try { await printFn(osId); } catch (e) { console.error(e); }
            }

            finish({ skipped:false, signed:true, autoPrinted:autoPrint });
          };
        }

        show(modalChoice);
      });
    }
  }

  // --------- EXPORTA OS e GARANTIA ---------
  window.abrirCardAssinatura = criarAbridor({
    endpoint: 'includes/salvar_assinatura_os.php',
    printFn: (id) => (typeof gerarEImprimirOS === 'function' ? gerarEImprimirOS(id) : Promise.resolve()),
    paramKey: 'assinar'
  });

  window.abrirCardAssinaturaGarantia = criarAbridor({
    endpoint: 'includes/salvar_assinatura_garantia.php',
    printFn: (id) => (typeof gerarEImprimirGarantia === 'function' ? gerarEImprimirGarantia(id) : Promise.resolve()),
    paramKey: 'assinar_garantia'
  });

  /* ---------- modo celular (link/QR) ---------- */
  const p = new URLSearchParams(window.location.search);
  const assinarIdOS = p.get('assinar');
  const assinarIdGar = p.get('assinar_garantia');

  const modo = assinarIdGar
    ? { id: assinarIdGar, endpoint: 'includes/salvar_assinatura_garantia.php', printFn: window.gerarEImprimirGarantia }
    : assinarIdOS
      ? { id: assinarIdOS, endpoint: 'includes/salvar_assinatura_os.php', printFn: window.gerarEImprimirOS }
      : null;

  if (modo?.id){
    if (inputChoiceId) inputChoiceId.value = String(modo.id);
    if (inputCanvasId) inputCanvasId.value = String(modo.id);

    show(modalCanvas);

    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        resizeCanvas();
        clearCanvas();
      });
    });

    if (btnClear) {
      btnClear.onclick = (e) => {
        e?.preventDefault?.();
        clearCanvas();
      };
    }

    if (btnCancel) {
      btnCancel.onclick = () => {
        clearCanvas();
        alert('Assinatura cancelada. Você pode fechar esta janela.');
        try { window.close(); } catch(_) {}
      };
    }

    if (btnBack) {
      btnBack.onclick = () => {
        clearCanvas();
        alert('Você voltou. Pode fechar esta janela ou assinar novamente.');
        try { history.back(); } catch(_) {}
      };
    }

    if (closeCanvas) {
      closeCanvas.onclick = () => {
        clearCanvas();
        alert('Assinatura cancelada. Você pode fechar esta janela.');
        try { window.close(); } catch(_) {}
      };
    }

    if (btnSave){
      btnSave.onclick = async () => {
        if (!hasStroke) {
          alert('Assine no campo antes de salvar.');
          return;
        }

        const dataUrl = canvas.toDataURL('image/png');
        const ok = await salvarAssinaturaBackend(modo.id, dataUrl, modo.endpoint);
        if (!ok) return;

        try {
          if (typeof modo.printFn === 'function') await modo.printFn(modo.id);
        } catch(e){
          console.error('Erro ao imprimir após assinatura (link direto):', e);
        }

        alert('Assinatura salva! Você já pode fechar esta janela.');
      };
    }
  }

})();
</script>


<style>
/* ============================================================
   1. FIX GERAL E CORES
   ============================================================ */
#modalAddServico #senhaEscrita { background: #ffffff !important; color: #111827 !important; border: 1px solid #cbd5e1 !important; }
html[data-theme="dark"] #modalAddServico #senhaEscrita, .dark #modalAddServico #senhaEscrita { background: #1f2329 !important; color: #e8edf2 !important; border: 1px solid #2e343d !important; }
#modalAddServico .senha-row input#senhaEscrita { background-clip: padding-box !important; -webkit-text-fill-color: currentColor !important; }

/* ============================================================
   2. ESTRUTURA E BOTÕES
   ============================================================ */
.servicos-scroll { overflow-x: hidden !important; }
.servicos-header-list span, .lista-servicos > li > span { min-width: 0 !important; text-overflow: ellipsis !important; white-space: nowrap !important; overflow: hidden !important; display: block; }

.os-print-btn, .os-garantia-btn { width: 26px !important; height: 26px !important; border-radius: 6px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; cursor: pointer !important; padding: 0 !important; margin-left: 6px !important; transition: all 0.15s ease !important; }
.os-print-btn i, .os-garantia-btn i { font-size: 13px !important; pointer-events: none !important; }

html:not([data-theme="light"]) .os-print-btn, html:not([data-theme="light"]) .os-garantia-btn { border: 1px solid #2e343d !important; background: #232832 !important; color: #9ca3af !important; }
html:not([data-theme="light"]) .os-print-btn:hover, html:not([data-theme="light"]) .os-garantia-btn:hover { background: #4db3ff !important; color: #ffffff !important; border-color: #4db3ff !important; transform: translateY(-1px) !important; }
html[data-theme="light"] .os-print-btn, html[data-theme="light"] .os-garantia-btn { border: 1px solid rgba(15,23,42,.18) !important; background: #ffffff !important; color: #64748b !important; box-shadow: 0 2px 6px rgba(2,6,23,.06) !important; }
html[data-theme="light"] .os-print-btn:hover, html[data-theme="light"] .os-garantia-btn:hover { background: #4db3ff !important; color: #ffffff !important; border-color: #4db3ff !important; transform: translateY(-1px) !important; }

/* ============================================================
   3. MODAIS
   ============================================================ */
.sign-modal { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,.55); z-index: 10000; }
.sign-modal-content { width: min(560px, 94vw); border-radius: 14px; padding: 18px 18px 14px; background: #232832; border: 1px solid #2e343d; color: #e8edf2; box-shadow: 0 12px 34px rgba(0,0,0,.45); position: relative; }
html[data-theme="light"] .sign-modal-content { background: #ffffff; border: 1px solid rgba(15,23,42,.12); color: #0f172a; box-shadow: 0 10px 28px rgba(2,6,23,.08); }
.sign-head h2 { margin: 0 0 4px; font-size: 20px; color: #38bdf8 !important; }
.sign-sub { margin: 0 0 14px; opacity: .8; font-size: 13.5px; }
.sign-choice-grid { display: grid; grid-template-columns: 1fr; gap: 10px; }
.sign-btn { border-radius: 12px; padding: 12px 12px; border: 1px solid #2e343d; background: #2b3038; color: inherit; font-weight: 600; cursor: pointer; text-align: left; }
.sign-btn small { display: block; opacity: .7; font-weight: 500; margin-top: 2px; }
.sign-btn:hover { outline: 1px solid #4db3ff; }
.sign-btn.primary { border-color: #4db3ff; background: linear-gradient(135deg, rgba(77,179,255,.18), rgba(77,179,255,.06)); }
.sign-btn.ghost { opacity: .9; }
.sign-btn.small { padding: 9px 10px; border-radius: 10px; font-size: 12.5px; }
html[data-theme="light"] .sign-btn { border: 1px solid rgba(15,23,42,.14); background: #f8fafc; }
.sign-share { margin-top: 12px; padding-top: 12px; border-top: 1px dashed rgba(255,255,255,.08); }
html[data-theme="light"] .sign-share { border-top: 1px dashed rgba(15,23,42,.12); }
.sign-share-row { display: grid; grid-template-columns: 1fr auto; gap: 8px; align-items: center; }
#signShareLink { width: 100%; padding: 10px 10px; border-radius: 10px; border: 1px solid #2e343d; background: #1f2329; color: inherit; font-size: 12px; }
html[data-theme="light"] #signShareLink { border: 1px solid rgba(15,23,42,.15); background: #fff; }
.sign-qr-wrap { display: grid; grid-template-columns: 120px 1fr; gap: 12px; align-items: center; margin-top: 10px; }
.sign-qr { width: 120px; height: 120px; border-radius: 10px; background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.08); display: flex; align-items: center; justify-content: center; overflow: hidden; }
html[data-theme="light"] .sign-qr { background: #f8fafc; border: 1px solid rgba(15,23,42,.12); }
.sign-canvas-wrap { border-radius: 12px;   border: 2px solid #38bdf8 !important;
  box-shadow: 0 0 30px rgba(56, 189, 248, 0.3) !important; background: rgba(255,255,255,.04); padding: 10px; }
html[data-theme="light"] .sign-canvas-wrap { border: 1px dashed rgba(15,23,42,.18); background: #f8fafc; }
#signCanvas { width: 100%; height: 190px; border-radius: 8px; background: #ffffff; display: block; }
.sign-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; gap: 10px; }
.sign-actions-right { display: inline-flex; gap: 8px; }
@media (max-width: 520px) {
  .sign-qr-wrap { grid-template-columns: 1fr; }
  .sign-qr { width: 140px; height: 140px; }
  #signCanvas { height: 210px; }
}

/* ============================================================
   4. MOBILE LANDSCAPE
   ============================================================ */
@media (max-width: 900px) and (orientation: landscape) {
  #modalAddServico.modal, #modalSignChoice.modal, #modalSignCanvas.modal, .modal-pagamento { align-items: stretch !important; justify-content: stretch !important; padding: 0 !important; }
  #modalAddServico .modal-content { width: 100vw !important; max-width: 100vw !important; height: 100vh !important; max-height: 100vh !important; margin: 0 !important; border-radius: 0 !important; overflow-y: auto !important; padding: 14px 14px 90px !important; transform: none !important; }
  .sign-modal-content { width: 100vw !important; max-width: 100vw !important; height: 100vh !important; max-height: 100vh !important; margin: 0 !important; border-radius: 0 !important; overflow-y: auto !important; padding: 14px !important; }
  #signCanvas { height: 42vh !important; min-height: 160px !important; }
  .modal-pagamento-content { width: 100vw !important; max-width: 100vw !important; height: 100vh !important; max-height: 100vh !important; margin: 0 !important; border-radius: 0 !important; overflow-y: auto !important; padding: 16px !important; }
  .modal-pagamento-content .grid-opcoes { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
  .modal-pagamento-content .opcao.destaque { grid-column: 1 / -1 !important; }
}

/* ============================================================
   5. DESKTOP (PADRÃO)
   ============================================================ */
@media (min-width: 769px) {
  .servicos-header-list, .lista-servicos > li {
    display: grid !important; align-items: center !important; gap: 8px !important; padding: 8px 10px !important;
    grid-template-columns: 38px minmax(90px, 1.2fr) minmax(70px, .9fr) minmax(80px, 1fr) 110px 56px !important;
  }
  .servicos-header-list .col-id { grid-column: 1; }
  .servicos-header-list .col-nome { grid-column: 2; }
  .servicos-header-list .col-modelo { grid-column: 3; }
  .servicos-header-list .col-servico { grid-column: 4; }
  .servicos-header-list .col-status { grid-column: 5; }
  .servicos-header-list .col-acoes { grid-column: 6; text-align: center; }

  .lista-servicos .os-id { grid-column: 1; }
  .lista-servicos .os-nome { grid-column: 2; }
  .lista-servicos .os-modelo { grid-column: 3; }
  .lista-servicos .os-servico { grid-column: 4; }
  .lista-servicos .status-select { grid-column: 5; width: 100% !important; max-width: 110px !important; padding: 0 26px 0 10px !important; }
  .lista-servicos .os-acoes { grid-column: 6; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 2px !important; width: 56px !important; min-width: 56px !important; }
}

/* ============================================================
   6. MOBILE (CORRIGIDO: FINANCEIRO E ALINHAMENTO)
   ============================================================ */
@media (max-width: 768px) {
  
  /* Garante rolagem extra no container principal */
  .content.dashboard-page {
    padding-bottom: 100px !important;
    overflow-y: auto !important;
  }

  /* PAINEL LATERAL (SERVIÇOS) */
  .servicos-card {
    width: 100% !important;
    margin: 0 0 15px 0 !important; 
    box-sizing: border-box !important;
  }
  
  .servicos-scroll {
    width: 100% !important;
    overflow-x: auto !important;
    padding-bottom: 2px;
  }

  /* PAINEL DE STATUS (Laranja/Verde/Azul) */
  .painel-status-grid {
    display: flex !important;
    flex-direction: column !important;
    gap: 15px !important;
    width: 100% !important;
    margin: 0 0 20px 0 !important;
    padding: 0 !important;
  }
  
  .painel-status-grid > .card {
    width: 100% !important;
    margin: 0 !important; 
    max-height: 300px !important;
    box-sizing: border-box !important;
  }

  /* ✅ FIX: CARDS PRINCIPAIS */
  .cards-grid {
    display: grid !important;
    grid-template-columns: 1fr !important; 
    width: 100% !important;
    margin-bottom: 20px !important;
  }

  /* ✅ FIX: CARD FINANCEIRO (Margem GIGANTE no final para não cortar) */
  .card.financeiro {
    width: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    /* Isso cria um espaço vazio grande abaixo do card */
    margin: 0 0 150px 0 !important; 
    box-sizing: border-box !important;
    height: auto !important;
    min-height: 100px;
    flex-shrink: 0 !important; /* Impede que ele seja esmagado */
  }

  /* GRID INTERNO DA LISTA DE SERVIÇOS */
  .servicos-header-list, .lista-servicos > li {
    display: grid !important; align-items: center !important;
    gap: 3px !important; padding: 8px 3px !important;
    grid-template-columns: 35px 1fr 0.8fr 0.8fr 65px 24px !important;
  }

  /* Exibir colunas */
  .col-modelo, .os-modelo { display: block !important; }
  .col-servico, .os-servico { display: block !important; }

  /* Fontes e Alinhamento */
  .servicos-header-list span, .lista-servicos > li > span {width:70%; font-size: 10px !important; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; }
  
  .col-nome, .os-nome, .col-modelo, .os-modelo, .col-servico, .os-servico { text-align: left !important; padding-left: 1px !important; }
  .col-id, .os-id { text-align: center; font-weight: bold; font-size: 10px !important; overflow: hidden !important; }
  .col-acoes, .os-acoes { justify-content: center; display: flex !important; }

  /* Inputs */
  .lista-servicos .status-select { width: 100% !important; height: 26px !important; font-size: 9px !important; padding: 0 0 0 2px !important; border-radius: 4px !important; text-indent: 0; }
  .os-print-btn { width: 22px !important; height: 22px !important; margin: 0 !important; }

  /* Mapeamento Grid Lista */
  .col-id, .os-id { grid-column: 1 !important; }
  .col-nome, .os-nome { grid-column: 2 !important; }
  .col-modelo, .os-modelo { grid-column: 3 !important; }
  .col-servico, .os-servico { grid-column: 4 !important; }
  .col-status, .status-select { grid-column: 5 !important; }
  .col-acoes, .os-acoes { grid-column: 6 !important; }
}

/* ============================================================
   7. PAINÉIS LATERAIS (Geral)
   ============================================================ */
.painel-status-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-top: 20px; width: 100%; }
@media (max-width: 1100px) { .painel-status-grid { grid-template-columns: 1fr 1fr; } }
@media (max-width: 700px) { .painel-status-grid { grid-template-columns: 1fr; } }

.painel-box { display: flex; flex-direction: column; max-height: 500px; background: #232832; border: 1px solid #2e343d; border-radius: 12px; overflow: hidden; }
html[data-theme="light"] .painel-box { background: #ffffff; border-color: rgba(15,23,42,.12); }
.painel-box.laranja { border-top: 4px solid #f59e0b; } .painel-box.verde { border-top: 4px solid #10b981; } .painel-box.azul { border-top: 4px solid #3b82f6; }
.painel-header { padding: 12px 16px; background: rgba(0,0,0,0.15); border-bottom: 1px solid rgba(255,255,255,0.05); }
html[data-theme="light"] .painel-header { background: #f8fafc; border-bottom: 1px solid rgba(0,0,0,0.05); }
.painel-header h3 { margin: 0; font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.painel-content { flex: 1; overflow-y: auto; padding: 10px; }
.lista-painel-rich { list-style: none; padding: 0; margin: 0; }
.item-painel-rich { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 8px; padding: 10px; margin-bottom: 8px; display: flex; flex-direction: column; gap: 6px; }
html[data-theme="light"] .item-painel-rich { background: #f8fafc; border-color: rgba(15,23,42,.08); }
.rich-topo { display: flex; justify-content: space-between; font-size: 11px; opacity: 0.7; }
.rich-id { font-weight: bold; color: #4db3ff; cursor: pointer; }
.rich-id:hover { text-decoration: underline; }
.rich-main { cursor: pointer; }
.rich-nome { font-weight: 600; font-size: 14px; color: #e8edf2; margin-bottom: 2px; }
html[data-theme="light"] .rich-nome { color: #0f172a; }
.rich-modelo { font-size: 12px; opacity: 0.85; }
.rich-servico { font-size: 11.5px; color: #f59e0b; margin-top: 2px; font-weight: 500; }
html[data-theme="light"] .rich-servico { color: #d97706; }
.rich-footer { margin-top: 6px; padding-top: 8px; border-top: 1px dashed rgba(255,255,255,0.1); display: flex; align-items: center; gap: 8px; }
html[data-theme="light"] .rich-footer { border-top-color: rgba(0,0,0,0.1); }
.painel-select.status-select { flex: 1; width: auto !important; height: 32px !important; font-size: 12.5px !important; background-color: rgba(0,0,0,0.2) !important; border: 1px solid rgba(255,255,255,0.15) !important; color: #fff !important; border-radius: 6px !important; padding-left: 8px !important; cursor: pointer; }
html[data-theme="light"] .painel-select.status-select { background-color: #fff !important; border: 1px solid #cbd5e1 !important; color: #334155 !important; }
.painel-btns { display: flex; gap: 4px; }
.btn-icon-painel { width: 32px; height: 32px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.15); background: rgba(255,255,255,0.05); color: #e8edf2; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s; font-size: 13px; }
html[data-theme="light"] .btn-icon-painel { background: #fff; border: 1px solid #cbd5e1; color: #64748b; }
.btn-icon-painel:hover { background: #4db3ff; border-color: #4db3ff; color: #fff; }
.painel-vazio { text-align: center; padding: 20px; opacity: 0.6; font-size: 13px; font-style: italic; }
.loading-spinner { text-align: center; padding: 20px; opacity: 0.6; }
/*
///////////////
*/
.modal-img {
  position: fixed; 
  top:0; 
  left: 0;
  width: 100%;
  height: 100%;
  z-index: 0; /* Garante que fique atrás */
}

.modal-img img {
  width: 100%;
  height: 100%;
  object-fit: cover; /* Garante que a imagem cubra tudo sem distorcer */
}

/* Lógica de Troca (Claro/Escuro) */

/* Por padrão (Modo Claro), esconde a escura */
.modal-img .img-dark {
  display: none;
}
.modal-img .img-light {
  display: block;
}

/* Quando o HTML estiver com tema escuro (Modo Escuro) */
html[data-theme="dark"] .modal-img .img-light {
  display: none;
}
html[data-theme="dark"] .modal-img .img-dark {
  display: block;
}
#modalAddServico .modal-content{
  box-shadow: rgba(50, 50, 50, 0.7) 0px 10px 30px !important;
}
#modalAddServico input {
  border: none;
  outline: none;
  border-radius: 15px;
  padding: 1em;
  background-color: #ccc;
  box-shadow: inset 2px 5px 10px rgba(0,0,0,0.3);
  transition: 300ms ease-in-out;
}
#modalAddServico input:focus{
  background-color: white;
  transform: scale(1.05);
  box-shadow: 13px 13px 100px #969696,
             -13px -13px 100px #ffffff;
}
#modalAddServico textarea[name="observacao"]
{  border: none;
  outline: none;
  border-radius: 15px;
  padding: 1em;
  background-color: #ccc;
  box-shadow: inset 2px 5px 10px rgba(0,0,0,0.3);
  transition: 300ms ease-in-out;}
#modalAddServico textarea[name="observacao"]:focus
{  background-color: white;
  transform: scale(1.05);
  box-shadow: 13px 13px 100px #969696,
             -13px -13px 100px #ffffff;}

/* From Uiverse.io by boryanakrasteva */ 
.checkbox-wrapper input[type="checkbox"] {
  visibility: hidden;
  display: none;
}

.checkbox-wrapper *,
.checkbox-wrapper ::after,
.checkbox-wrapper ::before {
  box-sizing: border-box;
  user-select: none;
}

.checkbox-wrapper {
  position: relative;
  display: block;
  overflow: hidden;
}

.checkbox-wrapper .label {
  cursor: pointer;
}

.checkbox-wrapper .check {
  width: 50px;
  height: 50px;
  position: absolute;
  opacity: 0;
}

.checkbox-wrapper .label svg {
  vertical-align: middle;
}

.checkbox-wrapper .path1 {
  stroke-dasharray: 400;
  stroke-dashoffset: 400;
  transition: 0.5s stroke-dashoffset;
  opacity: 1;
}

.checkbox-wrapper .check:checked + label svg g path {
  stroke-dashoffset: 0;
  opacity: 1;
}
:root[data-theme="light"] .force-light, :root[data-theme="light"] .navbar, :root[data-theme="light"] .sidebar, :root[data-theme="light"] .card, :root[data-theme="light"] .modal, :root[data-theme="light"] .list, :root[data-theme="light"] .table, :root[data-theme="light"] .kit, :root[data-theme="light"] .widget, :root[data-theme="light"] .panel, :root[data-theme="light"] .box, :root[data-theme="light"] .tile, :root[data-theme="light"] .content, :root[data-theme="light"] .main-column, :root[data-theme="light"] .side-column{
  background: var(--bg) !important;
}
:root[data-theme="light"] .card, :root[data-theme="light"] .chart-box, :root[data-theme="light"] .servicos-card, :root[data-theme="light"] .card.financeiro{
  box-shadow:2px 5px 10px rgba(0,0,0,0.5) !important;
}

/*#modalAddServico .senha-row input#senhaEscrita{
  background: #e8eaeb !important;
}*/


:root[data-theme="dark"] .modal .modal-body,
:root[data-theme="dark"] .modal-content {
  background: #2e3034 !important;
  color: #e8edf2; /* Adicionei para garantir que o texto fique legível */
  border-color: #3e444d; /* Opcional: ajusta a borda para combinar */
}
/* ============================================================
   EFEITO HOVER NOS CARDS (CORRIGIDO)
   ============================================================ */
/* Removemos font-size e display para não quebrar o dashboard */
.card {
  position: relative; 
  /* Não force display inline-block, pois seus cards usam Grid/Flex */
}

.card::after,
.card::before {
  content: '';
  position: absolute;
  width: 100%;
  height: 3px; /* Aumentei um pouco para ficar mais visível */
  
  /* AJUSTE AQUI: Mudei de -5px para 0 para ficar DENTRO da borda visível */
  bottom: 0; 
  left: 0;
  
  transform: scaleX(0);
  transform-origin: right;
  transition: transform 0.4s ease-out;
  z-index: 10; /* Garante que fique por cima da cor de fundo do card */
}
/*
.card::before {
  
  top: 0;
  bottom: auto; 
  transform-origin: left;
}

.card:hover::after,
.card:hover::before {
  transform: scaleX(1);
}
#card-aguardando::after,
#card-aguardando::before {
    background: #2CFF05;

}
#card-pendente::after,
#card-pendente::before {
    background: #FFFF00;

}
#card-andamento::after,
#card-andamento::before {
    background: #FF5C00;

}
#card-orcamento::after,
#card-orcamento::before {
    background: #00FFFF;

}
#card-concluidos::after,
#card-concluidos::before {
    background: #FF1D8D ;

}
*/



#addServicoBtn:hover {
  background-color: #99fd99ff !important; 
  color: white !important;            
  border-color: #99fd99ff !important;   
  transform: scale(1.05);           
  cursor: pointer;
}

.add-servico-btn {
  transition: all 0.3s ease;
}

.painel-header {
  position: relative;
}

.painel-header::after,
.painel-header::before {
  content: '';
  position: absolute;
  width: 100%;
  height: 3px;
  
  bottom: 0; 
  left: 0;
  
  transform: scaleX(0); 
  transition: transform 0.4s ease-out;
  z-index: 10;
}

.painel-header::after {
  transform-origin: right;
}

.painel-header::before {
  top: 0;
  bottom: auto;
  transform-origin: left;
}

.card.painel-box.laranja .painel-header::after,
.card.painel-box.laranja .painel-header::before{
  background-color: #FF5C00; 
}
.card.painel-box.verde .painel-header::after,
.card.painel-box.verde .painel-header::before{
  background-color: #2CFF05; 
}
.card.painel-box.azul .painel-header::after,
.card.painel-box.azul .painel-header::before{
  background-color: #FF1D8D; 
}

.painel-box:hover .painel-header::after,
.painel-box:hover .painel-header::before {
  transform: scaleX(1);
}

#card-aguardando i::after,
#card-aguardando i::before {
    color: #2CFF05;

}
#card-pendente i::after,
#card-pendente i::before {
    color: #FFFF00;

}
#card-andamento i::after,
#card-andamento i::before {
    color: #FF5C00;

}
#card-orcamento i::after,
#card-orcamento i::before {
    color: #00FFFF;

}
#card-concluidos i::after,
#card-concluidos i::before {
    color: #FF1D8D ;

}
/* ============================================================
   8. AJUSTE EQUILIBRADO: RESUMO FINANCEIRO (HD/NOTEBOOK)
   ============================================================ */
@media (min-width: 769px) and (max-width: 1440px) {
  
  /* 1. O Card principal com um pouco mais de respiro que o anterior */
  #resumoFinanceiro {
    padding: 12px 14px !important;
    min-height: auto !important;
    height: auto !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important;
  }

  /* 2. Título legível, mas sem exageros */
  #resumoFinanceiro h4 {
    font-size: 13px !important;
    margin: 0 0 5px 0 !important;
  }
  #resumoFinanceiro h4 i {
    font-size: 13px !important;
  }

  /* 3. Valor Total em tamanho médio (nem gigante, nem minúsculo) */
  #resumoFinanceiro h2#totalPago {
    font-size: 24px !important;
    margin: 0 0 12px 0 !important;
    padding: 0 !important;
    line-height: 1.2 !important;
  }

  /* 4. Mantém o Grid 2x2 */
  #resumoFinanceiro .sub-valores {
    display: grid !important;
    grid-template-columns: 1fr 1fr !important;
    gap: 8px !important; /* Espaçamento saudável */
    margin: 0 !important;
  }

  /* 5. As caixinhas voltam a ter estrutura normal (Label em cima, valor embaixo) */
  #resumoFinanceiro .campo {
    padding: 8px 10px !important;
    min-height: auto !important;
    height: auto !important;
    display: flex !important;
    flex-direction: column !important; /* Volta ao normal */
    align-items: flex-start !important;
    justify-content: center !important;
    gap: 2px !important;
  }

  /* 6. Textos internos ajustados */
  #resumoFinanceiro .campo .label {
    font-size: 11px !important;
    margin: 0 !important;
    opacity: 0.85;
  }
  
  #resumoFinanceiro .campo span[id^="valor"] {
    font-size: 13px !important;
    font-weight: 700 !important;
    margin: 0 !important;
  }
}
:root[data-theme="dark"] body .card {
  border: 2px solid #38bdf8 !important;
  box-shadow: 0 0 30px rgba(56, 189, 248, 0.3) !important;
}
.side-column .servicos-card {
  border: 2px solid #38bdf8 !important;
  box-shadow: 0 0 30px rgba(56, 189, 248, 0.3) !important;
}
:root[data-theme="light"] .card, :root[data-theme="light"] .chart-box, :root[data-theme="light"] .servicos-card, :root[data-theme="light"] .card.financeiro {
  border: 2px solid #38bdf8 !important;
  box-shadow: 0 0 30px rgba(56, 189, 248, 0.3) !important;
}
@media (max-width: 768px) {
    .servicos-card {
     border: 2px solid #38bdf8 !important;
  box-shadow: 0 0 30px rgba(56, 189, 248, 0.3) !important;
   }}
   
:root[data-theme="dark"] .servicos-header-list .col-modelo, .servicos-header-list .col-servico {
  color: white !important;
}
:root[data-theme="light"] .col-servico {
  color: black !important;
}
</style>
<div id="modalSelecionarTecnico" class="modal" style="display:none; align-items:center; justify-content:center; z-index:10001; background:rgba(0,0,0,0.6);">
  <div class="modal-content" style="max-width:420px; width:95%; padding:20px; border-radius:12px; display:flex; flex-direction:column; gap:15px;">
    
    <div style="text-align:center;">
        <h3 style="margin:0 0 5px 0; color:var(--text-color, #333);">Técnico Responsável</h3>
        <p style="opacity:0.8; margin:0; font-size:13px;">Quem realizou o serviço?</p>
    </div>

    <div style="position:relative;">
        <input type="text" id="inputBuscaTecnico" placeholder="Digite o nome..." autocomplete="off" 
               style="width:87%; padding:12px 40px 12px 12px; border-radius:8px; border:1px solid #ccc; font-size:15px; outline:none;">
        <i class="fa fa-search" style="position:absolute; right:12px; top:12px; opacity:0.5; pointer-events:none;"></i>
    </div>
    
    <div id="listaTecnicosGrid" class="tech-grid custom-scroll">
       </div>

    <button type="button" id="btnPularTecnico" class="sign-btn ghost small" style="width:100%; justify-content:center; color:#666; margin-top:5px;">
        Pular esta etapa <i class="fa fa-angle-right" style="margin-left:5px;"></i>
    </button>
  </div>
</div>

<style>
/* Grid e Scroll */
.tech-grid { display: flex; flex-direction: column; gap: 8px; max-height: 280px; overflow-y: auto; padding-right: 4px; }

/* Botão Padrão de Técnico */
.tech-btn { padding: 12px 15px; border: 1px solid #e2e8f0; background: #f8fafc; color: #334155; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; display: flex; align-items: center; justify-content: space-between; transition: all 0.2s; text-align: left; }

/* Botão de Cadastro (Novo) */
.tech-btn.new-tech { border-color: #22c55e; background: rgba(34, 197, 94, 0.1); color: #15803d; }
.tech-btn.new-tech:hover { background: #22c55e; color: white; }

/* Tema Escuro */
html:not([data-theme="light"]) .tech-btn { border-color: #38bdf8; background: rgba(56, 189, 248, 0.08); color: #e8edf2; }
html:not([data-theme="light"]) .tech-btn:hover { background: #38bdf8; color: #fff; }
html:not([data-theme="light"]) #inputBuscaTecnico { background: #1f2329; border-color: #2e343d; color: #fff; }

/* Hover Geral */
.tech-btn:hover { transform: translateX(2px); border-color: #38bdf8; }
</style>

<script>
(function(){
    /* ==========================================
       VARS & ELEMENTS
       ========================================== */
    const modalTech = document.getElementById('modalSelecionarTecnico');
    const inputTech = document.getElementById('inputBuscaTecnico');
    const gridTech  = document.getElementById('listaTecnicosGrid');
    const btnSkip   = document.getElementById('btnPularTecnico');
    
    let ALL_TECHS = []; 
    let _resolveTech = null;

    /* ==========================================
       HELPERS: SIMILARIDADE
       ========================================== */
    const normaliza = (s) => (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();

    function distancia(a, b) {
        const m = a.length, n = b.length;
        if (!m) return n; if (!n) return m;
        const dp = Array.from({ length: m + 1 }, () => new Array(n + 1));
        for (let i=0; i<=m; i++) dp[i][0] = i;
        for (let j=0; j<=n; j++) dp[0][j] = j;
        for (let i=1; i<=m; i++) {
            for (let j=1; j<=n; j++) {
                const c = a[i-1] === b[j-1] ? 0 : 1;
                dp[i][j] = Math.min(dp[i-1][j]+1, dp[i][j-1]+1, dp[i-1][j-1]+c);
            }
        }
        return dp[m][n];
    }

    /* ==========================================
       API CALLS
       ========================================== */
    async function fetchTecnicos() {
        try {
            const r = await fetch('includes/ajax_tecnicos.php?action=listar');
            const j = await r.json();
            return j.ok ? j.data : [];
        } catch (e) { return []; }
    }

    async function criarTecnico(nome) {
        try {
            const fd = new FormData();
            fd.append('nome', nome);
            const r = await fetch('includes/ajax_tecnicos.php?action=criar', { method:'POST', body:fd });
            const j = await r.json();
            if (j.ok) return j.id;
            alert(j.msg || 'Erro ao criar técnico');
            return null;
        } catch(e) { console.error(e); return null; }
    }

    async function vincularTecnicoOS(osId, techId) {
        const fd = new FormData();
        fd.append('os_id', osId);
        fd.append('tecnico_id', techId);
        await fetch('includes/ajax_tecnicos.php?action=salvar', { method:'POST', body:fd });
    }

    /* ==========================================
       RENDER LOGIC
       ========================================== */
    function renderizarLista(filtro = '') {
        gridTech.innerHTML = '';
        const termo = normaliza(filtro);

        let displayList = ALL_TECHS.map(t => {
            const tNorm = normaliza(t.nome);
            let score = 100;
            if (tNorm === termo) score = 0;
            else if (tNorm.includes(termo)) score = 0.1;
            else score = distancia(termo, tNorm);
            return { ...t, score, tNorm };
        });

        displayList.sort((a,b) => a.score - b.score);
        const matchExato = displayList.find(t => t.score === 0);
        
        if (termo.length > 1 && !matchExato) {
            const btnNew = document.createElement('div');
            btnNew.className = 'tech-btn new-tech';
            btnNew.innerHTML = `<span><i class="fa fa-plus-circle"></i> Cadastrar "<b>${filtro}</b>"</span><i class="fa fa-arrow-right"></i>`;
            btnNew.onclick = () => confirmarSelecao(null, filtro);
            gridTech.appendChild(btnNew);
        }

        let count = 0;
        const limit = termo ? 8 : 50; 

        displayList.forEach(t => {
            if (termo && t.score > (termo.length + 3)) return;
            if (count >= limit) return;

            const btn = document.createElement('div');
            btn.className = 'tech-btn';
            if (termo && t.score < 1) btn.style.borderColor = '#38bdf8';

            btn.innerHTML = `<span><i class="fa fa-user"></i> ${t.nome}</span>${t.score === 0 ? '<i class="fa fa-check-circle" style="color:green"></i>' : ''}`;
            btn.onclick = () => confirmarSelecao(t.id, t.nome);
            gridTech.appendChild(btn);
            count++;
        });

        if (count === 0 && !termo) {
            gridTech.innerHTML = '<div style="text-align:center; opacity:0.6; padding:10px; font-size:13px;">Nenhum técnico encontrado.<br>Digite acima para cadastrar.</div>';
        }
    }

    async function confirmarSelecao(id, nomeParaCriar) {
        gridTech.innerHTML = '<div style="text-align:center; padding:20px;"><i class="fa fa-spinner fa-spin"></i> Processando...</div>';
        inputTech.disabled = true;

        let finalId = id;
        const currentOsId = inputTech.dataset.osId;

        if (!finalId && nomeParaCriar) finalId = await criarTecnico(nomeParaCriar);

        if (finalId) {
            await vincularTecnicoOS(currentOsId, finalId);
            modalTech.style.display = 'none';
            if (_resolveTech) _resolveTech(true);
        } else {
            inputTech.disabled = false;
            inputTech.focus();
            renderizarLista(inputTech.value);
        }
    }

    /* ==========================================
       FUNÇÃO PRINCIPAL EXPOSTA
       ========================================== */
    window.selecionarTecnico = async function(osId) {
        return new Promise(async (resolve) => {
            _resolveTech = resolve;
            inputTech.dataset.osId = osId;
            inputTech.value = '';
            inputTech.disabled = false;
            gridTech.innerHTML = '<div style="text-align:center; padding:10px;"><i class="fa fa-spinner fa-spin"></i> Carregando...</div>';
            modalTech.style.display = 'flex';
            
            ALL_TECHS = await fetchTecnicos();
            renderizarLista(''); 
            setTimeout(() => inputTech.focus(), 100);

            inputTech.oninput = (e) => renderizarLista(e.target.value);
            inputTech.onkeydown = (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const firstBtn = gridTech.querySelector('.tech-btn');
                    if (firstBtn) firstBtn.click();
                }
            };

            btnSkip.onclick = () => {
                modalTech.style.display = 'none';
                resolve(false);
            };
        });
    };

// 1. Criação de OS (Entrada) -> Comportamento Padrão (CORRIGIDO)
    window.fluxoAssinaturaEImpressao = async function(osId) {
        if (typeof window.abrirCardAssinatura === 'function') {
            try { 
                // Captura o resultado da janela de assinatura
                const res = await window.abrirCardAssinatura(osId, { autoPrint: true }); 
                
                // SE o usuário pulou (skipped) OU fechou sem assinar, forçamos a impressão aqui.
                // Se ele tivesse assinado, o {autoPrint: true} já teria impresso dentro do modal.
                if (res && res.skipped && !res.signed) {
                    if (typeof gerarEImprimirOS === 'function') gerarEImprimirOS(osId);
                }
            } catch (e) { console.error(e); }
        } else {
            // Fallback se não tiver módulo de assinatura carregado
            if (typeof gerarEImprimirOS === 'function') gerarEImprimirOS(osId);
        }
    };

    // 2. Garantia (Conclusão) -> COM VERIFICAÇÃO DE CONFIGURAÇÃO
    window.fluxoAssinaturaGarantiaEImpressao = async function(osId) {
        console.log("Iniciando fluxo Garantia...");
        
        let assinou = false;

        // A) Assinatura da Garantia
        if (typeof window.abrirCardAssinaturaGarantia === 'function') {
            try { 
                // Se precisar selecionar técnico, bloqueia o autoPrint aqui para fazer depois
                // Se NÃO precisar (config=0), pode deixar autoPrint=false e imprimir manualmente abaixo para manter padrão
                const res = await window.abrirCardAssinaturaGarantia(osId, { autoPrint: false });
                assinou = res && res.signed;
            } catch (e) { console.error(e); }
        }

        // B) Seleção de Técnico (SOMENTE SE A CONFIGURAÇÃO ESTIVER ATIVA)
        // A variável HAS_TECH_SIG_GLOBAL já foi definida no seu PHP lá em cima
        if (typeof HAS_TECH_SIG_GLOBAL !== 'undefined' && HAS_TECH_SIG_GLOBAL === true) {
            console.log("Configuração de técnico ATIVA. Abrindo seletor...");
            await new Promise(r => setTimeout(r, 250)); 
            await window.selecionarTecnico(osId);
        } else {
            console.log("Configuração de técnico INATIVA (0). Pulando seleção.");
        }

        // C) Impressão da Garantia
        if (typeof gerarEImprimirGarantia === 'function') {
            const opts = assinou ? {} : { noSign: true };
            gerarEImprimirGarantia(osId, opts);
        }
    };

})();
</script>
<style>
/* ============================================================
   CORREÇÃO FINAL: DESTRAVAR COLUNA LATERAL (ANTI-ESMAGAMENTO)
   ============================================================ */

/* 1. Destrava a coluna lateral inteira */
/* Troca 'flex' por 'block' para que os itens empilhem naturalmente sem brigar por espaço */
.side-column {
    display: block !important;       /* Desliga o Flexbox que esmaga itens */
    height: auto !important;         /* Remove limite de altura da tela */
    min-height: auto !important;
    overflow: visible !important;    /* Deixa o conteúdo expandir para fora se precisar */
    padding-bottom: 50px !important; /* Espaço extra no final para não cortar nada */
    width: 90% !important;
}

/* 2. Garante que o cartão de Serviços tenha seu espaço respeitado */
.servicos-card {
    display: block !important;
    width: 100% !important;
    height: auto !important;         /* Altura baseada no conteúdo */
    margin-bottom: 20px !important;  /* Empurra o financeiro para baixo com força */
    flex-shrink: 0 !important;       /* Segurança extra */
}

/* 3. Garante que o Resumo Financeiro não seja esmagado */
#resumoFinanceiro {
    display: flex !important;        /* Mantém o layout interno flex */
    flex-direction: column !important;
    width: 100% !important;
    height: auto !important;         /* Cresce o quanto precisar */
    min-height: auto !important;
    margin-top: 0 !important;
    
    /* Previne sobreposição */
    position: relative !important;
    z-index: 2 !important;
    background-color: #232832 !important; /* Garante fundo sólido contra sobreposição */
}

/* Ajuste do fundo para tema claro (opcional) */
html[data-theme="light"] #resumoFinanceiro {
    background-color: #ffffff !important;
}

/* 4. Protege os botões internos do financeiro contra esmagamento */
#resumoFinanceiro .campo, 
#resumoFinanceiro .sub-valores {
    height: auto !important;
    min-height: 40px !important; /* Garante altura mínima visual */
    flex-shrink: 0 !important;   /* Proibido encolher */
    width: 91%;
}

</style>
<style>
/* ============================================================
   FIX: ÍCONES NO TOPO DIREITO + CARDS HARMÔNICOS
   ============================================================ */

/* 1. Grade Harmônica: Cards com mesma altura e largura distribuída */
.cards-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)) !important;
    gap: 20px !important;
    align-items: stretch !important; /* Força todos terem a mesma altura */
}

/* 2. Configuração do Card */
.cards-grid .card {
    position: relative !important; /* Referência para o ícone */
    min-height: 120px !important;  /* Altura mínima visual */
    padding: 20px !important;      /* Espaçamento interno */
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important; /* Centraliza o texto verticalmente */
    box-sizing: border-box !important;
    overflow: hidden !important;   /* Evita que algo saia do card */
}

/* 3. Ícones (Imagens) - Topo Direito e Padronizados */
.cards-grid .card img {
    position: absolute !important;
    top: 15px !important;    /* Distância do topo */
    right: 15px !important;  /* Distância da direita */
    
    width: 40px !important;  /* LARGURA PADRONIZADA */
    height: 40px !important; /* ALTURA PADRONIZADA */
    
    object-fit: contain !important; /* Garante que a imagem não distorça */
    margin: 0 !important;
    opacity: 0.8 !important; /* Leve transparência para ficar elegante (opcional) */
}

/* 4. Ícones de Fonte (<i>) - Caso use FontAwesome */
.cards-grid .card i.icon {
    position: absolute !important;
    top: 15px !important;
    right: 15px !important;
    font-size: 30px !important; /* Tamanho da fonte equivalente à imagem */
    width: auto !important;
    height: auto !important;
}

/* 5. Ajuste dos Textos (para não baterem no ícone) */
.cards-grid .card h4 {
    font-size: 14px !important;
    font-weight: 600 !important;
    margin-bottom: 5px !important;
    margin-right: 40px !important; /* Margem direita para não ficar em cima do ícone */
}

.cards-grid .card h2 {
    font-size: 32px !important;
    font-weight: 700 !important;
    margin: 0 !important;
}

.cards-grid .card p {
    font-size: 12px !important;
    margin-top: 2px !important;
    opacity: 0.7 !important;
}
</style>
<style>
/* ============================================================
   FIX: PAINÉIS DEBAIXO (Listas) - Ícones Direita + Altura Igual
   ============================================================ */

/* 1. Força as 3 colunas a terem a mesma altura (Harmonia) */
.painel-status-grid {
    display: grid !important;
    /* Mantém as colunas iguais (1fr) e estica a altura (stretch) */
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)) !important;
    align-items: stretch !important; 
    gap: 20px !important;
}

/* 2. Configura o box do painel para preencher a altura */
.painel-box {
    height: 100% !important;        /* Preenche a altura da grid */
    min-height: 300px !important;   /* Altura mínima para não ficar achatado vazio */
    display: flex !important;
    flex-direction: column !important;
    position: relative !important;  /* Referência para o ícone absoluto */
}

/* 3. O cabeçalho do painel precisa de espaço para o ícone */
.painel-header {
    position: relative !important;
    padding-right: 50px !important; /* Espaço na direita para o ícone não cobrir o texto */
    display: flex !important;
    align-items: center !important;
    min-height: 40px !important;    /* Altura um pouco maior para ficar bonito */
}

/* 4. Posiciona o Ícone (IMG) no Canto Superior Direito do Painel */
.painel-header h3 img {
    position: absolute !important;
    top: 15px !important;    /* Distância do topo */
    right: 15px !important;  /* Distância da direita */
    
    width: 35px !important;  /* Tamanho padronizado */
    height: 35px !important;
    object-fit: contain !important;
    margin: 0 !important;    /* Remove margens antigas */
}

/* 5. Ajusta o Texto do Título */
.painel-header h3 {
    display: block !important;    /* Remove flex antigo */
    width: 100% !important;
    margin: 0 !important;
    font-size: 16px !important;
    line-height: 1.4 !important;
}

/* 6. Garante que a área de conteúdo (lista) preencha o resto do espaço */
.painel-content {
    flex: 1 !important; /* Faz o conteúdo esticar até o fundo do card */
    background: transparent !important;
}
</style>
</body>
</html>