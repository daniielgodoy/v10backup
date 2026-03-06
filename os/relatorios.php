<?php
/* ===========================================================================
   relatorios.php — Dashboard de relatórios (multi-tenant)
   ======================================================================== */

require_once __DIR__ . '/includes/auth_guard.php';
$role = $_SESSION['role'] ?? 'member';
if ($role !== 'admin') {
    http_response_code(403);
    exit('Acesso restrito ao administrador.');
}

$tenant_id = require_tenant();
$shop_id   = current_shop_id();

include_once __DIR__ . '/includes/mysqli.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

// Busca a data da primeira OS para o filtro "Todo período"
$sqlMin = "SELECT MIN(DATE(data_entrada)) as data_ini FROM ordens_servico WHERE tenant_id = ?";
$paramsMin = [$tenant_id];
$typesMin = 'i';

if (!empty($shop_id)) {
    $sqlMin .= " AND shop_id = ?";
    $paramsMin[] = $shop_id;
    $typesMin .= 'i';
}

$stmtMin = $conn->prepare($sqlMin);
$stmtMin->bind_param($typesMin, ...$paramsMin);
$stmtMin->execute();
$resMin = $stmtMin->get_result();
$rowMin = $resMin->fetch_assoc();
// Se não houver registros, usa 2000-01-01 como segurança
$dataInicioReal = $rowMin['data_ini'] ?? '2000-01-01';
// Configurações de Data e Fuso
date_default_timezone_set('America/Sao_Paulo');
$conn->query("SET time_zone = '-03:00'");
$hoje = date('Y-m-d');

// Helper de moeda
if (!function_exists('brl')) {
    function brl($n) { return 'R$ ' . number_format((float)$n, 2, ',', '.'); }
}

/* ===========================================================================
   MODO DE IMPRESSÃO (RELATÓRIO POR PERÍODO - APENAS CONCLUÍDOS)
   ======================================================================== */
if (isset($_GET['print_mode']) && $_GET['print_mode'] == '1') {
    
    $dataIni = $_GET['data_ini'] ?? $hoje;
    $dataFim = $_GET['data_fim'] ?? $hoje;
    
    // Buscando as colunas separadas para exibir o valor correto de pagamentos mistos
    $sqlPrint = "SELECT id, modelo, servico, valor_total, metodo_pagamento, data_entrada,
                        COALESCE(valor_pix,0) AS valor_pix,
                        COALESCE(valor_dinheiro,0) AS valor_dinheiro,
                        COALESCE(valor_credito,0) AS valor_credito,
                        COALESCE(valor_debito,0) AS valor_debito
                 FROM ordens_servico 
                 WHERE tenant_id = ? 
                   AND DATE(data_conclusao) >= ?
                   AND DATE(data_conclusao) <= ?
                   AND status = 'concluido'";
    
    $paramsPrint = [$tenant_id, $dataIni, $dataFim];
    $typesPrint  = "iss";

    if (!empty($shop_id)) {
        $sqlPrint .= " AND shop_id = ?";
        $paramsPrint[] = $shop_id;
        $typesPrint .= "i";
    }

    $sqlPrint .= " ORDER BY data_entrada ASC, id ASC";

    $stmt = $conn->prepare($sqlPrint);
    $stmt->bind_param($typesPrint, ...$paramsPrint);
    $stmt->execute();
    $res = $stmt->get_result();

    $itens = [];
    $totais = ['pix' => 0.0, 'dinheiro' => 0.0, 'debito' => 0.0, 'credito' => 0.0];
    $totalGeral = 0.0;

    while ($row = $res->fetch_assoc()) {
        $valTotal = (float)$row['valor_total'];
        
        $vPix = (float)$row['valor_pix'];
        $vDin = (float)$row['valor_dinheiro'];
        $vCre = (float)$row['valor_credito'];
        $vDeb = (float)$row['valor_debito'];

        // Proteção para OS antigas/legadas que não destrincharam o valor, apenas salvaram o total
        $somaDet = $vPix + $vDin + $vCre + $vDeb;
        if ($somaDet <= 0 && $valTotal > 0) {
            $metodoRaw = strtolower($row['metodo_pagamento'] ?? '');
            if (strpos($metodoRaw, 'pix') !== false) $vPix = $valTotal;
            elseif (strpos($metodoRaw, 'dinheiro') !== false) $vDin = $valTotal;
            elseif (strpos($metodoRaw, 'debito') !== false || strpos($metodoRaw, 'débito') !== false) $vDeb = $valTotal;
            elseif (strpos($metodoRaw, 'credito') !== false || strpos($metodoRaw, 'crédito') !== false) $vCre = $valTotal;
        }

        // Soma nos totais globais
        $totais['pix'] += $vPix;
        $totais['dinheiro'] += $vDin;
        $totais['debito'] += $vDeb;
        $totais['credito'] += $vCre;
        $totalGeral += $valTotal;

        // Monta a string descritiva de como foi pago
        $pagamentosArr = [];
        if ($vDin > 0) $pagamentosArr[] = "Din: " . brl($vDin);
        if ($vPix > 0) $pagamentosArr[] = "Pix: " . brl($vPix);
        if ($vCre > 0) $pagamentosArr[] = "Cré: " . brl($vCre);
        if ($vDeb > 0) $pagamentosArr[] = "Déb: " . brl($vDeb);

        $metodoDisplay = empty($pagamentosArr) ? "Outro" : implode(" | ", $pagamentosArr);

        $diaLinha = date('d/m', strtotime($row['data_entrada']));
        $modelo  = $row['modelo'] ?: 'Sem modelo';
        $servico = $row['servico'] ?: 'Sem serviço';
        
        $prefixo = ($dataIni !== $dataFim) ? "[$diaLinha] " : "";

        // Formata os textos isolados por segurança
        $textoOS = htmlspecialchars("{$prefixo}{$modelo} - {$servico}");
        $textoPagamento = htmlspecialchars("Total: " . brl($valTotal) . " (" . $metodoDisplay . ")");

        $itens[] = [
            // Removida a cor cinza para forçar o preto e garantir o alto contraste
            'linha' => $textoOS . "<br><span style='font-size: 11px;'>&nbsp;&nbsp;&#9492;&nbsp;" . $textoPagamento . "</span>"
        ];
    }

    if ($dataIni === $dataFim) {
        $periodoTexto = date('d/m/Y', strtotime($dataIni));
    } else {
        $periodoTexto = date('d/m/Y', strtotime($dataIni)) . " até " . date('d/m/Y', strtotime($dataFim));
    }
    ?>
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
        <meta charset="UTF-8">
        <title>Relatório - <?= $periodoTexto ?></title>
        <style>
            /* Importando a fonte com peso ultra-bold (900) */
            @import url('https://fonts.googleapis.com/css2?family=Inconsolata:wght@400;700;900&display=swap');
            
            /* GARANTIA DE TUDO ABSOLUTAMENTE NEGRITO NA IMPRESSÃO */
            * { 
                font-weight: 900 !important; 
                color: #000 !important; 
            }

            body { 
                font-family: 'Inconsolata', monospace; 
                font-size: 13px; 
                background: #e0e0e0; 
                padding: 40px; 
                display: flex;
                justify-content: center;
                margin: 0;
            }
            .paper {
                background: #fff;
                width: 100%;
                max-width: 400px; 
                padding: 25px;
                box-shadow: 0 10px 25px rgba(0,0,0,0.1);
                border-top: 5px solid #000;
            }
            h3 { 
                text-align: center; 
                margin: 0 0 5px 0; 
                text-transform: uppercase; 
                font-size: 16px; 
                letter-spacing: 1px;
            }
            .meta { 
                text-align: center; 
                font-size: 12px; 
                margin-bottom: 20px; 
                border-bottom: 2px dashed #000; /* Borda mais forte */
                padding-bottom: 15px;
            }
            .lista { margin: 20px 0; }
            .item { 
                display: block; 
                padding: 6px 0; 
                border-bottom: 1px dotted #000; /* Borda mais escura */
                line-height: 1.3;
                font-size: 12px;
            }
            .item:last-child { border-bottom: none; }
            
            .resumo-box {
                margin-top: 25px;
                background: #f9f9f9;
                border: 2px solid #000;
                padding: 15px;
                border-radius: 4px;
            }
            .resumo-linha {
                display: flex;
                justify-content: space-between;
                margin-bottom: 6px;
                font-size: 13px;
            }
            
            .total-geral {
                border-top: 2px dashed #000;
                margin-top: 10px;
                padding-top: 10px;
                font-size: 16px;
            }

            .btn-print {
                position: fixed; top: 20px; right: 20px;
                padding: 12px 24px; background: #222 !important; color: #fff !important; border: none; cursor: pointer; border-radius: 6px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.2);
                transition: 0.2s;
            }
            .btn-print:hover { background: #444 !important; transform: translateY(-2px); }

            @media print {
                body { background: #fff !important; padding: 0; display: block; }
                .paper { max-width: 100%; width: 100%; box-shadow: none; padding: 0; border: none; }
                .btn-print { display: none; }
                .resumo-box { background: #fff !important; }
            }
        </style>
    </head>
    <body>
        <button class="btn-print" onclick="window.print()">IMPRIMIR</button>

        <div class="paper">
            <h3>Relatório Financeiro</h3>
            <div class="meta">
                PERÍODO: <?= $periodoTexto ?><br>
                EMISSÃO: <?= date('d/m/Y H:i') ?>
            </div>

            <div class="lista">
                <?php if (empty($itens)): ?>
                    <p style="text-align:center; padding: 20px;">Nenhuma OS concluída neste período.</p>
                <?php else: ?>
                    <?php foreach ($itens as $item): ?>
                        <div class="item"><?= $item['linha'] ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="resumo-box">
                <div class="resumo-linha">
                    <span>PIX:</span>
                    <span><?= brl($totais['pix']) ?></span>
                </div>
                <div class="resumo-linha">
                    <span>DINHEIRO:</span>
                    <span><?= brl($totais['dinheiro']) ?></span>
                </div>
                <div class="resumo-linha">
                    <span>DÉBITO:</span>
                    <span><?= brl($totais['debito']) ?></span>
                </div>
                <div class="resumo-linha">
                    <span>CRÉDITO:</span>
                    <span><?= brl($totais['credito']) ?></span>
                </div>
                
                <div class="resumo-linha total-geral">
                    <span>TOTAL:</span>
                    <span><?= brl($totalGeral) ?></span>
                </div>
            </div>
            
            <p style="text-align: center; margin-top: 30px; font-size: 11px;">::: FIM DO RELATÓRIO :::</p>
        </div>

        <script>
            window.onload = function() {
                setTimeout(function(){ window.print(); }, 500);
            }
        </script>
    </body>
    </html>
    <?php
    exit;
}

/* ===========================================================================
   DASHBOARD NORMAL (Interface Admin)
   ======================================================================== */

// ✅ Mudança aqui: Padrão é HOJE (Diário)
$iniDefault = $hoje;

/* ===== Lista de funcionários (para filtro) ===== */
$funcionarios = [];
try {
    $sqlFunc = "SELECT id, nome FROM login WHERE tenant_id = ? AND (ativo = 1 OR ativo IS NULL)";
    $types = 'i';
    $params = [$tenant_id];
    $hasShopCol = false;
    $resCols = $conn->query("SHOW COLUMNS FROM login LIKE 'shop_id'");
    if ($resCols && $resCols->num_rows > 0) $hasShopCol = true;
    if (!empty($shop_id) && $hasShopCol) {
        $sqlFunc .= " AND (shop_id = ? OR shop_id IS NULL OR shop_id = 0)";
        $types   .= 'i';
        $params[] = $shop_id;
    }
    $sqlFunc .= " ORDER BY nome ASC";
    $stmtF = $conn->prepare($sqlFunc);
    if (!empty($params)) $stmtF->bind_param($types, ...$params);
    $stmtF->execute();
    $resF = $stmtF->get_result();
    while ($row = $resF->fetch_assoc()) $funcionarios[] = $row;
    $stmtF->close();
} catch (Throwable $e) { $funcionarios = []; }
?>
<?php include_once __DIR__ . '/includes/header.php'; ?>
<body>
<?php
  $pagina = 'relatorios';
  include_once __DIR__ . '/includes/navbar.php';
?>
<link rel="stylesheet" href="css/relatorios.css">
<link rel="stylesheet" href="css/theme.css">

<div class="relatorios-page">
<header class="relatorios-header">
  <h1>Relatórios</h1>

  <div class="filters-toolbar">
    <div class="left">
<div class="presets">
        <button class="btn preset active" data-preset="hoje">Diário</button>
        <button class="btn preset" data-preset="7d">7 dias</button>
        <button class="btn preset" data-preset="30d">30 dias</button>
        <button class="btn preset" data-preset="mtd">Mês atual</button>
        
        <button class="btn preset" data-preset="all" data-start="<?= $dataInicioReal ?>">Todo período</button>
      </div>

      <div class="date-pickers">
        <div class="input">
          <i class="fa-regular fa-calendar"></i>
          <input type="date" id="dtIni" value="<?= htmlspecialchars($iniDefault) ?>" />
        </div>
        <span class="sep">—</span>
        <div class="input">
          <i class="fa-regular fa-calendar"></i>
          <input type="date" id="dtFim" value="<?= htmlspecialchars($hoje) ?>" />
        </div>
      </div>
    </div>

    <div class="right">


      <div class="split"></div>

      <a href="#" id="btnPrintRelatorio" class="btn ghost" title="Imprimir Relatório (Conforme filtros)">
        <i class="fa-solid fa-print"></i><span>Imprimir Relatório</span>
      </a>

      <button id="btnToggleAvancados" class="btn outline">
        <i class="fa-solid fa-sliders"></i><span>Filtros avançados</span>
        <i class="fa-solid fa-angle-down caret"></i>
      </button>
    </div>
  </div>

  <div id="filtrosAvancados" class="filters-advanced collapsed">
    <div class="grid">
      <div class="field">
        <label>Status</label>
        <div class="chip-group" id="chipStatus">
          <?php
            $sts = ['pendente','orcamento','em_andamento','aguardando_retirada','concluido'];
            foreach($sts as $s){
              echo '<button class="chip" data-value="'.$s.'">'.ucwords(str_replace('_',' ',$s)).'</button>';
            }
          ?>
          <button class="chip chip-clear" id="chipStatusClear" title="Limpar">Limpar</button>
        </div>
      </div>

      <div class="field">
        <label>Métodos</label>
        <div class="checks">
          <label><input type="checkbox" name="mtd" value="dinheiro" checked> Dinheiro</label>
          <label><input type="checkbox" name="mtd" value="pix" checked> Pix</label>
          <label><input type="checkbox" name="mtd" value="credito" checked> Crédito</label>
          <label><input type="checkbox" name="mtd" value="debito" checked> Débito</label>
        </div>
      </div>

      <div class="field">
        <label>Pago</label>
        <select id="selPago">
          <option value="">Todos</option>
          <option value="1">Somente pagos</option>
          <option value="0">Não pagos</option>
        </select>
      </div>

      <div class="field">
        <label>Agrupar por</label>
        <select id="selGroup">
          <option value="dia">Dia</option>
          <option value="semana">Semana</option>
          <option value="mes">Mês</option>
        </select>
        <label class="inline" style="margin-top:8px">
          <input type="checkbox" id="cmpPrev"> Comparar com período anterior
        </label>
      </div>

      <div class="field">
        <label>Buscar por serviço</label>
        <input type="text" id="qServico" placeholder="(contém)">
      </div>

      <div class="field">
        <label>Buscar por nome</label>
        <input type="text" id="qNome" placeholder="(contém)">
      </div>

      <div class="field two">
        <label>Faixa de valores</label>
        <div class="row">
          <input type="number" id="vMin" placeholder="R$ mín." step="0.01">
          <span class="sep">—</span>
          <input type="number" id="vMax" placeholder="R$ máx." step="0.01">
        </div>
      </div>

      <?php if (!empty($funcionarios)): ?>
      <div class="field two">
        <label>Funcionários</label>
        <div class="chip-group" id="chipFuncs">
          <?php foreach ($funcionarios as $f): ?>
            <button class="chip" data-id="<?= (int)$f['id'] ?>">
              <i class="fa-solid fa-user"></i>
              <span><?= htmlspecialchars($f['nome'] ?: 'Sem nome', ENT_QUOTES, 'UTF-8') ?></span>
            </button>
          <?php endforeach; ?>
          <button class="chip chip-clear" id="chipFuncsClear" title="Limpar">Limpar</button>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</header>

  <section class="report-tiles" id="reportTiles">
    <button class="tile active" data-view="geral">
      <i class="fa-solid fa-gauge"></i><span>Visão Geral</span>
    </button>
    <button class="tile" data-view="faturamento">
      <i class="fa-solid fa-chart-line"></i><span>Faturamento</span>
    </button>
    <button class="tile" data-view="meios">
      <i class="fa-solid fa-chart-pie"></i><span>Meios de pagamento</span>
    </button>
    <button class="tile" data-view="topserv">
      <i class="fa-solid fa-ranking-star"></i><span>Top serviços</span>
    </button>
    <button class="tile" data-view="funcionarios">
      <i class="fa-solid fa-users"></i><span>Funcionários</span>
    </button>
  </section>

  <div class="view" data-view="geral">
<section class="kpis">
  <div class="kpi-card" onclick="irParaOS('')">
    <span class="kpi-label">OS criadas</span>
    <span id="kpiCriadas" class="kpi-value">0</span>
  </div>
  
  <div class="kpi-card" style="border-left: 4px solid #e74c3c;" onclick="irParaOS('cancelado')">
    <span class="kpi-label">Canceladas</span>
    <span id="kpiCancelados" class="kpi-value">0</span>
  </div>

  <div class="kpi-card" style="border-left: 4px solid #f39c12;" onclick="irParaOS('aguardando_retirada')">
    <span class="kpi-label">Aguard. Retirada</span>
    <span id="kpiAguardando" class="kpi-value">0</span>
  </div>

  <div class="kpi-card" onclick="irParaOS('concluido')">
    <span class="kpi-label">OS concluídas</span>
    <span id="kpiConcluidas" class="kpi-value">0</span>
  </div>

  <div class="kpi-card" style="cursor: default;"><span class="kpi-label">Faturamento (período)</span><span id="kpiFaturamento" class="kpi-value">R$ 0,00</span></div>
  <div class="kpi-card" style="cursor: default;"><span class="kpi-label">Ticket médio</span><span id="kpiTicket" class="kpi-value">R$ 0,00</span></div>
</section>
    <section class="charts">
      <div class="chart-box"><h3>Evolução diária • Faturamento</h3><canvas id="lineFaturamento"></canvas></div>
      <div class="chart-box"><h3>Meios de pagamento (somatório)</h3><canvas id="pieMeios"></canvas></div>
    </section>
    <section class="tables two-col">
      <div class="tbl-wrap">
        <div class="tbl-head"><h3>Top serviços (por quantidade)</h3></div>
        <table class="tbl top-servicos">
          <thead><tr><th>Serviço</th><th>Quantidade</th><th>Faturado</th></tr></thead>
          <tbody id="tbTopServicos"><tr><td colspan="3" class="vazio">Carregando…</td></tr></tbody>
        </table>
      </div>
      <div class="tbl-wrap">
        <div class="tbl-head"><h3>Top clientes (por faturamento)</h3></div>
        <table class="tbl top-clientes">
          <thead><tr><th>Cliente</th><th>OS</th><th>Faturado</th></tr></thead>
          <tbody id="tbTopClientes"><tr><td colspan="3" class="vazio">Carregando…</td></tr></tbody>
        </table>
      </div>
    </section>
    <section class="tables">
      <div class="tbl-wrap">
<div class="tbl-head"><h3>Resumo diário</h3></div>
<table class="tbl resumo-diario">
  <thead>
    <tr>
      <th>Período</th>
      <th>Criadas</th>
      <th>Canc.</th> <th>Ag. Ret.</th> <th>Concluídas</th>
      <th>Dinheiro</th>
      <th>Pix</th>
      <th>Crédito</th>
      <th>Débito</th>
      <th>Faturado</th>
      <th>Ticket</th>
      <th>Tempo (h)</th>
    </tr>
  </thead>
  <tbody id="tbResumoDiario"><tr><td colspan="11" class="vazio">Carregando…</td></tr></tbody>
</table>
      </div>
    </section>
  </div>

  <div class="view hidden" data-view="faturamento">
    <section class="charts">
      <div class="chart-box" style="grid-column:1/-1; min-height:380px">
        <h3>Evolução diária • Faturamento</h3><canvas id="lineFaturamento_only"></canvas>
      </div>
      <div class="chart-box" style="grid-column:1/-1; min-height:380px">
        <h3>Faturamento por método</h3><canvas id="stackedMetodo"></canvas>
      </div>
    </section>
  </div>

  <div class="view hidden" data-view="meios">
    <section class="charts">
      <div class="chart-box" style="grid-column:1/-1; min-height:380px">
        <h3>Meios de pagamento</h3><canvas id="pieMeios_only"></canvas>
      </div>
    </section>
  </div>

  <div class="view hidden" data-view="topserv">
    <section class="tables">
      <div class="tbl-wrap">
        <div class="tbl-head"><h3>Top serviços</h3></div>
        <table class="tbl top-servicos">
          <thead><tr><th>Serviço</th><th>Quantidade</th><th>Faturado</th></tr></thead>
          <tbody id="tbTopServicos_only"><tr><td colspan="3" class="vazio">Carregando…</td></tr></tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="view hidden" data-view="funcionarios">
    <section class="kpis kpis-func">
      <div class="kpi-card"><span class="kpi-label">Ativos</span><span id="kpiFuncQtd" class="kpi-value">0</span></div>
      <div class="kpi-card"><span class="kpi-label">Mais OS</span><span id="kpiFuncMaisOS" class="kpi-value-mini">—</span></div>
      <div class="kpi-card"><span class="kpi-label">Maior Fat.</span><span id="kpiFuncMaisFat" class="kpi-value-mini">—</span></div>
      <div class="kpi-card"><span class="kpi-label">Melhor Ticket</span><span id="kpiFuncMelhorTicket" class="kpi-value-mini">—</span></div>
    </section>
    <section class="tables two-col">
      <div class="tbl-wrap">
        <div class="tbl-head"><h3>Mais OS</h3></div>
        <table class="tbl func-table">
          <thead><tr><th>Func</th><th>OS</th><th>Fat</th><th>Ticket</th></tr></thead>
          <tbody id="tbFuncMaisOS"><tr><td colspan="4" class="vazio">Sem dados.</td></tr></tbody>
        </table>
      </div>
      <div class="tbl-wrap">
        <div class="tbl-head"><h3>Ticket médio</h3></div>
        <table class="tbl func-table">
          <thead><tr><th>Func</th><th>OS</th><th>Fat</th><th>Ticket</th></tr></thead>
          <tbody id="tbFuncTicket"><tr><td colspan="4" class="vazio">Sem dados.</td></tr></tbody>
        </table>
      </div>
    </section>
    <section class="charts">
      <div class="chart-box" style="grid-column:1/-1; min-height:360px">
        <h3>OS por status</h3><canvas id="barFuncStatus"></canvas>
      </div>
    </section>
  </div>

</div>

<script>
  /* ====== Função de Redirecionamento para OS.php ====== */
function irParaOS(status) {
    // Pega as datas atuais dos inputs (que já foram preenchidos pelos botões de filtro)
    const dataIni = document.getElementById('dtIni').value;
    const dataFim = document.getElementById('dtFim').value;

    // Monta a URL com parâmetros (Query String)
    // Ajuste 'dt_ini', 'dt_fim' e 'status' conforme os nomes que o seu os.php espera receber
    const params = new URLSearchParams({
        dt_ini: dataIni,
        dt_fim: dataFim,
        status: status // se vazio, mostra todas
    });

    // Redireciona
    window.location.href = 'os.php?' + params.toString();
}
/* ====== JS Lógica Principal ====== */
(function tiles(){
  const cont = document.getElementById('reportTiles');
  function setView(name){
    document.querySelectorAll('.view').forEach(v=>{ v.classList.toggle('hidden', v.dataset.view !== name); });
    document.querySelectorAll('.tile').forEach(t=>{ t.classList.toggle('active', t.dataset.view === name); });
  }
  cont?.addEventListener('click', (e)=>{
    const btn = e.target.closest('.tile'); if (!btn) return;
    setView(btn.dataset.view); drawAll();
  });
})();

function loadScript(src){return new Promise(r=>{const s=document.createElement('script');s.src=src;s.onload=r;document.head.appendChild(s);});}
async function ensureChart(){ if(!window.Chart){ await loadScript('https://cdn.jsdelivr.net/npm/chart.js'); } }
const fmtBR = (n)=> Number(n||0).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
const byId  = (s)=> document.getElementById(s);
function cssVar(name){
  const page = document.querySelector('.relatorios-page');
  const fromPage = page ? getComputedStyle(page).getPropertyValue(name).trim() : '';
  return fromPage || getComputedStyle(document.documentElement).getPropertyValue(name).trim() || name;
}

const CH = { line:null, pie:null, lineOnly:null, pieOnly:null, barStatus:null, stacked:null, barFuncStatus:null };
function destroyIf(c){ try{ c && c.destroy && c.destroy(); }catch(_){ } }

function drawKPIs(d){
  byId('kpiCriadas').textContent     = d?.kpis?.os_criadas ?? 0;
  byId('kpiCancelados').textContent  = d?.kpis?.os_cancelados ?? 0; // <--- ADICIONE ESTA LINHA
  byId('kpiAguardando').textContent = d?.kpis?.os_aguardando ?? 0; // <--- NOVO
  byId('kpiConcluidas').textContent  = d?.kpis?.os_concluidas ?? 0;
  byId('kpiFaturamento').textContent = fmtBR(d?.kpis?.faturamento ?? 0);
  byId('kpiTicket').textContent      = fmtBR(d?.kpis?.ticket_medio ?? 0);
}

function drawFuncKPIs(d){
  const maisOSArr = Array.isArray(d?.func_mais_os) ? d.func_mais_os : [];
  const ticketArr = Array.isArray(d?.func_ticket)  ? d.func_ticket  : [];
  const idsAtivos = new Set([...maisOSArr.map(x=>x.id), ...ticketArr.map(x=>x.id)].filter(Boolean));
  byId('kpiFuncQtd').textContent = idsAtivos.size || 0;
  
  const maisOS = maisOSArr.sort((a,b)=>(b.os||0)-(a.os||0))[0] || null;
  const maisFat = ticketArr.sort((a,b)=>(b.faturado||0)-(a.faturado||0))[0] || null;
  const melhorTicket = ticketArr.sort((a,b)=>(b.ticket||0)-(a.ticket||0))[0] || null;

  byId('kpiFuncMaisOS').textContent = maisOS ? ((maisOS.nome||'—') + ' (' + (maisOS.os||0) + ' OS)') : '—';
  byId('kpiFuncMaisFat').textContent = maisFat ? ((maisFat.nome||'—') + ' (' + fmtBR(maisFat.faturado||0) + ')') : '—';
  byId('kpiFuncMelhorTicket').textContent = melhorTicket ? ((melhorTicket.nome||'—') + ' (' + fmtBR(melhorTicket.ticket||0) + ')') : '—';
}

function drawLine(id, labels, values){
  const el = byId(id); if (!el) return null;
  return new Chart(el.getContext('2d'), { type:'line', data:{ labels, datasets:[{ label:'Faturamento', data: values, tension:.25, fill:false }] }, options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false }, tooltip:{ callbacks:{ label:(c)=> fmtBR(c.parsed.y) } } }, scales:{ y:{ ticks:{ callback:(v)=> fmtBR(v) } } } } });
}
function drawPie(id, labels, values){
  const el = byId(id); if (!el) return null;
  const colors = [cssVar('--donut-dinheiro'),cssVar('--donut-pix'),cssVar('--donut-credito'),cssVar('--donut-debito')];
  return new Chart(el.getContext('2d'), { type:'doughnut', data:{ labels, datasets:[{ data: values, backgroundColor: colors, borderWidth:0 }] }, options:{ cutout:'68%', responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } } } });
}
function drawBar(id, labels, values){
  const el = byId(id); if (!el) return null;
  return new Chart(el.getContext('2d'), { type:'bar', data:{ labels, datasets:[{ label:'OS', data: values }] }, options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false } }, scales:{ y:{ beginAtZero:true, precision:0 } } } });
}
function drawBarFuncStatus(canvasId, d){
  const el = byId(canvasId); if (!el) return null;
  const labelsStatus = Array.isArray(d?.func_status?.labels) ? d.func_status.labels : [];
  const seriesFunc   = Array.isArray(d?.func_status?.series) ? d.func_status.series : [];
  if (!labelsStatus.length || !seriesFunc.length) return null;
  const labelsFuncs = seriesFunc.map(s => s.nome || ('#'+(s.id||'')));
  const datasets = labelsStatus.map((statusLabel, sIdx) => ({ label: statusLabel.replace('_',' '), data: seriesFunc.map(funcSerie => Number(funcSerie.data?.[sIdx] || 0)), stack: 'st' }));
  return new Chart(el.getContext('2d'), { type:'bar', data:{ labels: labelsFuncs, datasets }, options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } }, scales:{ x:{ stacked:true }, y:{ stacked:true, beginAtZero:true } } } });
}
function drawStacked(canvasId, labels, series){
  const el = byId(canvasId); if (!el) return null;
  return new Chart(el.getContext('2d'), { type:'bar', data:{ labels, datasets:[ {label:'Dinheiro', data:(series.dinheiro||[]).map(Number), stack:'m'}, {label:'Pix', data:(series.pix||[]).map(Number), stack:'m'}, {label:'Crédito', data:(series.credito||[]).map(Number), stack:'m'}, {label:'Débito', data:(series.debito||[]).map(Number), stack:'m'} ] }, options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } }, scales:{ x:{ stacked:true }, y:{ stacked:true, beginAtZero:true } } } });
}
function drawLineComparativo(id, baseLabels, baseValues, prevValues){
  const el = byId(id); if(!el) return null;
  const ds = [{ label:'Período', data: baseValues, tension:.25, fill:false }];
  if (Array.isArray(prevValues) && prevValues.length === baseLabels.length) ds.push({ label:'Anterior', data: prevValues, tension:.25, fill:false, borderDash:[6,4] });
  return new Chart(el.getContext('2d'), { type:'line', data:{ labels: baseLabels, datasets: ds }, options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } }, scales:{ y:{ ticks:{ callback:(v)=> fmtBR(v) } } } } });
}

function drawTables(d){
  const rows = (d?.top_servicos || []);
  const html = rows.length ? rows.map(r=>`<tr><td>${r.servico ?? '—'}</td><td>${r.qtd ?? 0}</td><td>${fmtBR(r.faturado ?? 0)}</td></tr>`).join('') : `<tr><td colspan="3" class="vazio">Sem dados no período.</td></tr>`;
  if (byId('tbTopServicos')) byId('tbTopServicos').innerHTML = html;
  if (byId('tbTopServicos_only')) byId('tbTopServicos_only').innerHTML = html;
}
function fillTopClientes(rows){
  const tbody = byId('tbTopClientes'); if (!tbody) return;
  tbody.innerHTML = rows?.length ? rows.map(r=>`<tr><td>${r.nome ?? '—'}</td><td>${r.os ?? 0}</td><td>${fmtBR(r.faturado ?? 0)}</td></tr>`).join('') : '<tr><td colspan="3" class="vazio">Sem dados.</td></tr>';
}
function fillResumoDiario(rows){
  const tbody = byId('tbResumoDiario'); if (!tbody) return;
  
  // Note abaixo a adição de: <td style="color:#e74c3c; font-weight:bold;">${r.cancelados}</td>
  // E o colspan="11" no final
  
  tbody.innerHTML = rows?.length ? rows.map(r=>`
    <tr>
      <td>${r.periodo}</td>
      <td>${r.criadas}</td>
      <td style="color:#e74c3c; font-weight:bold;">${r.cancelados}</td>
      <td style="color:#f39c12; font-weight:bold;">${r.aguardando}</td> <td>${r.concluidas}</td>
      <td>${fmtBR(r.dinheiro)}</td>
      <td>${fmtBR(r.pix)}</td>
      <td>${fmtBR(r.credito)}</td>
      <td>${fmtBR(r.debito)}</td>
      <td>${fmtBR(r.faturado)}</td>
      <td>${fmtBR(r.ticket)}</td>
      <td>${(Number(r.tempo_h)||0).toFixed(1)}</td>
    </tr>`).join('') : '<tr><td colspan="11" class="vazio">Sem dados.</td></tr>';
}
function fillFuncTables(d){
  const maisOSArr = Array.isArray(d?.func_mais_os) ? d.func_mais_os : [];
  const ticketArr = Array.isArray(d?.func_ticket)  ? d.func_ticket  : [];
  const mapTicket = new Map(ticketArr.map(r=>[String(r.id), r]));
  const rowsMais = maisOSArr.map(r=>{ const t = mapTicket.get(String(r.id)) || {}; return { nome: r.nome || t.nome || '—', os: r.os ?? t.concluidas ?? 0, faturado: Number(t.faturado || 0), ticket: Number(t.ticket || 0) }; });
  ticketArr.forEach(t=>{ if (!maisOSArr.find(m=>String(m.id)===String(t.id))) { rowsMais.push({ nome: t.nome || '—', os: Number(t.concluidas || 0), faturado: Number(t.faturado || 0), ticket: Number(t.ticket || 0) }); } });
  
  const tbMais = byId('tbFuncMaisOS'); const tbTic = byId('tbFuncTicket');
  if (!rowsMais.length){ if (tbMais) tbMais.innerHTML = '<tr><td colspan="4" class="vazio">Sem dados.</td></tr>'; if (tbTic) tbTic.innerHTML = '<tr><td colspan="4" class="vazio">Sem dados.</td></tr>'; return; }
  if (tbMais) tbMais.innerHTML = rowsMais.slice().sort((a,b)=>(b.os||0)-(a.os||0)).map(r=>`<tr><td>${r.nome}</td><td>${r.os}</td><td>${fmtBR(r.faturado)}</td><td>${fmtBR(r.ticket)}</td></tr>`).join('');
  if (tbTic) tbTic.innerHTML = rowsMais.slice().sort((a,b)=>(b.ticket||0)-(a.ticket||0)).map(r=>`<tr><td>${r.nome}</td><td>${r.os}</td><td>${fmtBR(r.faturado)}</td><td>${fmtBR(r.ticket)}</td></tr>`).join('');
}

const selStatus = new Set(); const selFuncs = new Set();
async function fetchData(){
  const p = new URLSearchParams();
  p.set('ini', byId('dtIni').value||''); p.set('fim', byId('dtFim').value||'');
  if (selStatus.size) p.set('status', Array.from(selStatus).join(','));
  const m = Array.from(document.querySelectorAll('input[name="mtd"]:checked')).map(i=>i.value); if (m.length) p.set('metodos', m.join(','));
  const pago = byId('selPago').value; if (pago !== '') p.set('pago', pago);
  p.set('group', byId('selGroup').value || 'dia');
  if (byId('cmpPrev').checked) p.set('cmp', '1');
  if (byId('qServico').value.trim()) p.set('q_servico', byId('qServico').value.trim());
  if (byId('qNome').value.trim()) p.set('q_nome', byId('qNome').value.trim());
  if (byId('vMin').value) p.set('vmin', byId('vMin').value);
  if (byId('vMax').value) p.set('vmax', byId('vMax').value);
  if (selFuncs.size) p.set('resp', Array.from(selFuncs).join(','));

  const r = await fetch('includes/relatorios_data.php?' + p.toString(), {cache:'no-store', headers:{'X-Requested-With':'fetch'}});
  if (!r.ok) throw new Error('HTTP '+r.status);
  return r.json();
}
// Função para aguardar o usuário parar de digitar antes de buscar
function debounce(func, timeout = 500){
  let timer;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => { func.apply(this, args); }, timeout);
  };
}
async function drawAll(){
  await ensureChart();
  Chart.defaults.color = getComputedStyle(document.documentElement).getPropertyValue('--text').trim() || '#e0e0e0';
  try{
    const data = await fetchData();
    drawKPIs(data); destroyIf(CH.line);
    const l = (data?.faturamento_diario || []);
    CH.line = drawLine('lineFaturamento', l.map(x=>x.periodo), l.map(x=>Number(x.total || 0)));
    destroyIf(CH.lineOnly);
    const prev = (data?.comparativo?.anterior || []).map(x=>Number(x||0));
    CH.lineOnly = drawLineComparativo('lineFaturamento_only', l.map(x=>x.periodo), l.map(x=>Number(x.total || 0)), prev.length ? prev : null);
    destroyIf(CH.stacked);
    const st = data?.faturamento_por_metodo || {};
    CH.stacked = drawStacked('stackedMetodo', st.labels || [], { dinheiro:(st.dinheiro||[]), pix:(st.pix||[]), credito:(st.credito||[]), debito:(st.debito||[]) });
    destroyIf(CH.pie); destroyIf(CH.pieOnly);
    const m = data?.meios || {};
    CH.pie = drawPie('pieMeios', ['Dinheiro','Pix','Crédito','Débito'], [m.dinheiro||0, m.pix||0, m.credito||0, m.debito||0]);
    CH.pieOnly = drawPie('pieMeios_only', ['Dinheiro','Pix','Crédito','Débito'], [m.dinheiro||0, m.pix||0, m.credito||0, m.debito||0]);
    destroyIf(CH.barStatus);
    const sc = data?.status_counts || [];
    CH.barStatus = drawBar('barStatus', sc.map(x=>x.status), sc.map(x=>Number(x.qtd||0)));
    drawTables(data); fillTopClientes(data?.top_clientes); fillResumoDiario(data?.resumo_diario);
    drawFuncKPIs(data); fillFuncTables(data);
    destroyIf(CH.barFuncStatus);
    CH.barFuncStatus = drawBarFuncStatus('barFuncStatus', data);
  } catch(e){ console.error(e); }
}

// Listener de Status com Auto-Apply
document.getElementById('chipStatus')?.addEventListener('click', (e)=>{
  const btn = e.target.closest('.chip'); if(!btn) return;
  if(btn.id === 'chipStatusClear'){ 
      selStatus.clear(); 
      document.querySelectorAll('#chipStatus .chip').forEach(c=>c.classList.remove('on')); 
      drawAll(); // <--- ADICIONADO
      return; 
  }
  const v = btn.dataset.value; if(!v) return;
  if(selStatus.has(v)){ selStatus.delete(v); btn.classList.remove('on'); } 
  else { selStatus.add(v); btn.classList.add('on'); }
  drawAll(); // <--- ADICIONADO
});

// Listener de Funcionários com Auto-Apply
document.getElementById('chipFuncs')?.addEventListener('click', (e)=>{
  const btn = e.target.closest('.chip'); if(!btn) return;
  if(btn.id === 'chipFuncsClear'){ 
      selFuncs.clear(); 
      document.querySelectorAll('#chipFuncs .chip').forEach(c=>c.classList.remove('on')); 
      drawAll(); // <--- ADICIONADO
      return; 
  }
  const id = btn.dataset.id; if(!id) return;
  if(selFuncs.has(id)){ selFuncs.delete(id); btn.classList.remove('on'); } 
  else { selFuncs.add(id); btn.classList.add('on'); }
  drawAll(); // <--- ADICIONADO
});

/* ====== ✅ PRESETS COM AUTO-APLICAR ====== */
document.querySelectorAll('[data-preset]')?.forEach(b=>{
  b.addEventListener('click', ()=>{
    // Remove active dos outros e adiciona neste
    document.querySelectorAll('[data-preset]').forEach(p => p.classList.remove('active'));
    b.classList.add('active');

    // Calcula datas
    const today = new Date(); const pad = (n)=> String(n).padStart(2,'0');
    const y=today.getFullYear(), m=today.getMonth(), d=today.getDate();
    let ini='', fim=`${y}-${pad(m+1)}-${pad(d)}`;
    
    const t = b.dataset.preset;
    if(t==='hoje'){ ini=fim; }
    if(t==='7d'){ const dt=new Date(today); dt.setDate(d-6); ini=`${dt.getFullYear()}-${pad(dt.getMonth()+1)}-${pad(dt.getDate())}`; }
    if(t==='30d'){const dt=new Date(today); dt.setDate(d-29); ini=`${dt.getFullYear()}-${pad(dt.getMonth()+1)}-${pad(dt.getDate())}`; }
    if(t==='mtd'){ ini=`${y}-${pad(m+1)}-01`; }
    if(t==='ytd'){ ini=`${y}-01-01`; }
    if(t==='all'){ 
        // Pega a data que veio do PHP no atributo data-start
        ini = b.dataset.start; 
    }
    // Atualiza inputs
    byId('dtIni').value = ini; 
    byId('dtFim').value = fim;

    // ✅ CHAMA DIRETAMENTE A FUNÇÃO DE DESENHAR (Auto-Aplicar)
    drawAll();
  });
});

(function(){
  const panel = byId('filtrosAvancados'); const btn = byId('btnToggleAvancados'); const KEY = 'relatorios_avancados_open';
  function setOpen(v){ if(!panel) return; panel.classList.toggle('collapsed', !v); localStorage.setItem(KEY, v?'1':'0'); btn?.querySelector('.caret')?.classList.toggle('fa-angle-up',v); btn?.querySelector('.caret')?.classList.toggle('fa-angle-down',!v); }
  setOpen(localStorage.getItem(KEY) === '1');
  btn?.addEventListener('click', ()=> setOpen(panel.classList.contains('collapsed')));
})();

/* === LÓGICA DO BOTÃO IMPRIMIR (Respeita filtros atuais) === */
document.getElementById('btnPrintRelatorio')?.addEventListener('click', (e) => {
    e.preventDefault();
    // Pega as datas que já estão nos inputs (preenchidos pelos presets ou manualmente)
    const ini = byId('dtIni').value;
    const fim = byId('dtFim').value;
    
    if(!ini || !fim) {
        alert('Selecione o período.');
        return;
    }
    // Abre a URL de impressão passando o range
    window.open(`relatorios.php?print_mode=1&data_ini=${ini}&data_fim=${fim}`, '_blank');
});
/* ====== AUTO-APLICAR FILTROS (Inputs Gerais) ====== */

// 1. Campos que disparam imediatamente ao mudar (Datas, Selects, Checkboxes)
const instantInputs = ['dtIni', 'dtFim', 'selPago', 'selGroup', 'cmpPrev'];
instantInputs.forEach(id => {
    byId(id)?.addEventListener('change', drawAll);
});

// Checkboxes de métodos de pagamento
document.querySelectorAll('input[name="mtd"]').forEach(el => {
    el.addEventListener('change', drawAll);
});

// 2. Campos de texto/número (Usam debounce para não buscar a cada letra)
const debouncedDraw = debounce(() => drawAll(), 600); // Espera 600ms após parar de digitar

const textInputs = ['qServico', 'qNome', 'vMin', 'vMax'];
textInputs.forEach(id => {
    byId(id)?.addEventListener('input', debouncedDraw);
});
window.addEventListener('load', drawAll);
</script>

<style>
:root{ --bg-1:#1b1f25; --bg-2:#232832; --bg-3:#2e343d; --text:#e0e0e0; --muted:#a9b2bf; --accent:#4db3ff; --stroke:#2c323c; --glow:rgba(77,179,255,.18); }
.relatorios-page{ max-width:1200px; margin:0 auto; padding:14px 16px; color:var(--text); --donut-dinheiro: #44A246; --donut-pix: #4db3ff; --donut-credito: #FFA500; --donut-debito: #b05dd4; }
.relatorios-header{ position: sticky; top: 0; z-index: 6; padding: 10px 0 12px; background: var(--bg); border-bottom: 1px solid var(--div); display:flex; align-items:center; justify-content:space-between; }
.relatorios-header h1{ font-size:22px; font-weight:600; }
.filters-toolbar{ display:flex; align-items:center; justify-content:space-between; background:var(--bg-2); border:1px solid var(--stroke); padding:10px 12px; border-radius:14px; box-shadow:0 6px 22px var(--glow); gap:14px; flex-wrap:wrap; }
.filters-toolbar .left{ display:flex; align-items:center; gap:14px; flex-wrap:wrap; }
.filters-toolbar .right{ display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.filters-toolbar .split{ width:1px; height:26px; background:var(--stroke); margin:0 4px; }
.presets{ display:flex; gap:6px; }
.btn.preset{ background:var(--bg-3); border:1px solid var(--stroke); }
.btn.preset:hover, .btn.preset.active{ border-color:var(--accent); color: var(--accent); }
.date-pickers .input{ display:flex; align-items:center; gap:8px; background:var(--bg-3); border:1px solid var(--stroke); padding:6px 10px; border-radius:10px; }
.date-pickers .input input{ background:transparent; border:0; color:var(--text); outline:none; }
.sep{ color:var(--muted); }
#filtrosAvancados{ background:var(--bg-2); border:1px dashed var(--stroke); border-radius:14px; padding:12px; transition:height .2s ease, padding .2s ease; margin-top: 10px; }
#filtrosAvancados.collapsed{ display:none; }
#filtrosAvancados .grid{ display:grid; gap:12px; grid-template-columns: repeat(12, 1fr); }
#filtrosAvancados .field{ grid-column: span 4; display:flex; flex-direction:column; gap:8px; }
#filtrosAvancados .field.two{ grid-column: span 4; }
#filtrosAvancados .row{ display:flex; align-items:center; gap:8px; }
#filtrosAvancados label{ font-size:.9rem; color:var(--muted); }
.chip-group{ display:flex; gap:6px; flex-wrap:wrap; }
.chip{ background:#2b3038; border:1px solid #2e343d; color:var(--text); padding:6px 10px; border-radius:16px; cursor:pointer; }
.chip.on{ outline:2px solid var(--accent); }
.chip-clear{ background:transparent; border:1px dashed var(--stroke); color:var(--muted); }
.checks{ display:flex; gap:12px; flex-wrap:wrap; }
.inline{ display:flex; align-items:center; gap:8px; }
.btn{ padding:7px 10px; border-radius:10px; border:1px solid var(--stroke); background:var(--bg-3); color:var(--text); text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
.btn.primary{ background:linear-gradient(#2b7fd6,#2272c4); border-color:#1f68b3; box-shadow:0 6px 16px rgba(77,179,255,.25); }
.btn.ghost{ background:var(--bg-2); }
.btn.outline{ background:transparent; border:1px solid var(--accent); color:var(--accent); }
@media (max-width: 980px){ #filtrosAvancados .field{ grid-column: span 6; } }
@media (max-width: 640px){ .filters-toolbar .right .btn span{ display:none; } #filtrosAvancados .field{ grid-column: 1 / -1; } }

/* Light Theme */
html[data-theme="light"]{ --bg:#f3f5f9; --card:#f8f9fc; --card-2:#eef1f6; --div:rgba(15,23,42,.12); --text:#0f172a; --muted:#475569; --accent:#2b68ff; --shadow:0 10px 28px rgba(2,6,23,.10); --info:#2b68ff; --info-700:#2352d6; }
html[data-theme="light"] .relatorios-page{ color:var(--text); }
html[data-theme="light"] .relatorios-header{ background: var(--bg); border-bottom:1px solid var(--div); }
html[data-theme="light"] .filters .range input{ background:#eef2f7; color:#0f172a; border:1px solid rgba(15,23,42,.18); }
html[data-theme="light"] .filters-toolbar{ background:#ffffff; border:1px solid var(--div); box-shadow: 0 6px 22px rgba(2,6,23,.08); }
html[data-theme="light"] .btn{ background:#e9edf3; color:#0f172a; border:1px solid var(--div); }
html[data-theme="light"] .btn.primary{ background:linear-gradient(180deg,#2b68ff,#2352d6); color:#fff; border:none; box-shadow:0 6px 20px rgba(43,104,255,.20); }
html[data-theme="light"] #filtrosAvancados{ background: #f8f9fc !important; border: 1px dashed rgba(15,23,42,.18) !important; box-shadow: 0 6px 18px rgba(2,6,23,.06); }
html[data-theme="light"] #filtrosAvancados input[type="text"], html[data-theme="light"] #filtrosAvancados input[type="number"], html[data-theme="light"] #filtrosAvancados select{ background: #ffffff !important; color: #0f172a !important; border: 1px solid rgba(15,23,42,.18) !important; }
html[data-theme="light"] #filtrosAvancados .chip{ background: #eef2f7 !important; color: #0f172a !important; border: 1px solid rgba(15,23,42,.18) !important; }
html[data-theme="light"] #filtrosAvancados .chip.on{ outline: 2px solid var(--accent); background: #e7efff; }

@media (max-width: 720px){
  .relatorios-header{ position: static; padding-top: 6px; gap: 10px; }
  .filters-toolbar{ display: grid; grid-template-columns: 1fr; gap: 10px; padding: 10px; border-radius: 12px; }
  .filters-toolbar .left, .filters-toolbar .right{ width: 100%; display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-start; }
  .presets{ width: 100%; display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 6px; padding-bottom: 4px; -webkit-overflow-scrolling: touch; }
  .presets .btn{ flex: 0 0 auto; padding: 8px 12px; border-radius: 999px; font-size: 13px; }
  .date-pickers{ width: 100%; display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 6px; }
  .date-pickers .input{ width: 100%; padding: 8px 10px; border-radius: 10px; }
  #btnAplicar{ width: 100%; justify-content: center; padding: 10px 12px; border-radius: 12px; }
  .filters-toolbar .right .split{ display:none; }
  .filters-toolbar .right .btn{ flex: 1 1 auto; justify-content: center; padding: 9px 10px; border-radius: 10px; }
  .filters-toolbar .right .btn span{ display:none; }
}
/* Adicione isso para dar feedback visual de clique */
.kpi-card {
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
}
.kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.15);
}
</style>
</body>
</html>