<?php
session_start();

// Se não houver sessão, tenta restaurar pelo cookie
if (!isset($_SESSION['usuario_logado'])) {
    if (!empty($_COOKIE['usuario_logado']) && !empty($_COOKIE['usuario_id'])) {
        $_SESSION['usuario_logado'] = $_COOKIE['usuario_logado'];
        $_SESSION['id'] = $_COOKIE['usuario_id'];
    } else {
        header("Location: index.php");
        exit();
    }
}

// ===== Conexão com o banco v10 =====
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "v10";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset('utf8mb4');

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function findPdfLink(int $pedidoId): string {
  $dir = __DIR__ . "/pedidos";
  if (!is_dir($dir)) return "#";

  $glob = glob($dir . "/pedido_{$pedidoId}*.pdf");
  if (!$glob || count($glob) === 0) return "#";

  usort($glob, function($a, $b) {
    $aEdit = stripos($a, '(editado).pdf') !== false;
    $bEdit = stripos($b, '(editado).pdf') !== false;
    if ($aEdit === $bEdit) return filemtime($b) <=> filemtime($a);
    return $bEdit <=> $aEdit;
  });

  $full = $glob[0];
  $rel  = 'pedidos/' . basename($full);
  $ver  = @filemtime($full) ?: time();
  return $rel . '?v=' . $ver;
}

// ================== Exclusão de pedido (apaga PDF também) ==================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete"])) {
    $pedidoId = (int)$_POST["delete"];

    $del = $conn->prepare("DELETE FROM pedidos WHERE id = ?");
    $del->bind_param("i", $pedidoId);
    $del->execute();
    $del->close();

    // Remove PDFs (original e editado), se existirem
    $base  = __DIR__ . "/pedidos/pedido_{$pedidoId}";
    $paths = [$base . ".pdf", $base . " (editado).pdf"];
    foreach ($paths as $p) {
        if (file_exists($p)) { @unlink($p); }
    }

    header("Location: pedidos.php");
    exit;
}

// ================== Datalists (clientes que já possuem pedidos) ==================
$clientesRes = $conn->query("
  SELECT DISTINCT c.nome, c.numero
  FROM pedidos p
  JOIN clientes c ON c.id = p.cliente_id
  ORDER BY c.nome ASC
");

// categorias (para dropdown)
$catsRes = $conn->query("SELECT nome FROM categorias ORDER BY nome ASC");

// ================== Captura filtros (GET) ==================
$F = [
  'pedido_id' => (int)($_GET['pedido_id'] ?? 0),

  // ✅ Campo único: "Nome (Número)" ou só "Nome" / só "Número"
  'cliente'   => trim((string)($_GET['cliente'] ?? '')),

  // data (fica só no modal)
  'data_inicio' => trim((string)($_GET['data_inicio'] ?? '')),
  'data_fim'    => trim((string)($_GET['data_fim'] ?? '')),

  // item
  'item_q'    => trim((string)($_GET['item_q'] ?? '')),
  'categoria' => trim((string)($_GET['categoria'] ?? '')),
  'marca'     => trim((string)($_GET['marca'] ?? '')),
  'modelo'    => trim((string)($_GET['modelo'] ?? '')),
  'qualidade' => trim((string)($_GET['qualidade'] ?? '')),

  // ranges
  'preco_min' => trim((string)($_GET['preco_min'] ?? '')),
  'preco_max' => trim((string)($_GET['preco_max'] ?? '')),
  'qtd_min'   => trim((string)($_GET['qtd_min'] ?? '')),
  'qtd_max'   => trim((string)($_GET['qtd_max'] ?? '')),
  'total_min' => trim((string)($_GET['total_min'] ?? '')),
  'total_max' => trim((string)($_GET['total_max'] ?? '')),
];

// conta filtros ativos (pra badge)
$activeCount = 0;
foreach ($F as $k => $v) {
  if ($k === 'pedido_id') { if ($v > 0) $activeCount++; }
  else if ($v !== '') $activeCount++;
}

// ================== Monta WHERE dinâmico ==================
$where  = ["1=1"];
$params = [];
$types  = "";

// Pedido #
if ($F['pedido_id'] > 0) {
  $where[]  = "p.id = ?";
  $params[] = $F['pedido_id'];
  $types   .= "i";
}

// ✅ Cliente (campo único): procura por nome OU número.
// Se vier "Nome (Número)", usa os dois.
// Se vier só texto, usa o mesmo texto nos dois.
if ($F['cliente'] !== '') {
  $raw = $F['cliente'];

  $nomeTermo = trim(preg_replace('/\s*\([^)]+\)\s*$/', '', $raw));
  $numTermo  = '';
  if (preg_match('/\(([^)]+)\)\s*$/', $raw, $m)) {
    $numTermo = trim($m[1]);
  }

  $where[] = "(c.nome LIKE ? OR c.numero LIKE ?)";
  if ($numTermo !== '') {
    $params[] = "%" . $nomeTermo . "%"; $types .= "s";
    $params[] = "%" . $numTermo  . "%"; $types .= "s";
  } else {
    $params[] = "%" . $raw . "%"; $types .= "s";
    $params[] = "%" . $raw . "%"; $types .= "s";
  }
}

// Data (somente no modal)
if ($F['data_inicio'] !== '' && $F['data_fim'] !== '') {
  $where[]  = "p.criado_em BETWEEN ? AND ?";
  $params[] = $F['data_inicio'] . " 00:00:00";
  $params[] = $F['data_fim']    . " 23:59:59";
  $types   .= "ss";
} elseif ($F['data_inicio'] !== '') {
  $where[]  = "p.criado_em >= ?";
  $params[] = $F['data_inicio'] . " 00:00:00";
  $types   .= "s";
} elseif ($F['data_fim'] !== '') {
  $where[]  = "p.criado_em <= ?";
  $params[] = $F['data_fim'] . " 23:59:59";
  $types   .= "s";
}

// Itens (EXISTS para não duplicar pedidos)
$itemWhere  = ["pi.pedido_id = p.id"];
$itemParams = [];
$itemTypes  = "";

if ($F['categoria'] !== '') {
  $itemWhere[]  = "pi.categoria = ?";
  $itemParams[] = $F['categoria'];
  $itemTypes   .= "s";
}
if ($F['marca'] !== '') {
  $itemWhere[]  = "pi.marca LIKE ?";
  $itemParams[] = "%" . $F['marca'] . "%";
  $itemTypes   .= "s";
}
if ($F['modelo'] !== '') {
  $itemWhere[]  = "pi.modelo LIKE ?";
  $itemParams[] = "%" . $F['modelo'] . "%";
  $itemTypes   .= "s";
}
if ($F['qualidade'] !== '') {
  $itemWhere[]  = "pi.qualidade LIKE ?";
  $itemParams[] = "%" . $F['qualidade'] . "%";
  $itemTypes   .= "s";
}
if ($F['item_q'] !== '') {
  $itemWhere[] = "(pi.categoria LIKE ? OR pi.marca LIKE ? OR pi.modelo LIKE ? OR pi.qualidade LIKE ?)";
  $like = "%" . $F['item_q'] . "%";
  $itemParams[] = $like; $itemTypes .= "s";
  $itemParams[] = $like; $itemTypes .= "s";
  $itemParams[] = $like; $itemTypes .= "s";
  $itemParams[] = $like; $itemTypes .= "s";
}
if ($F['preco_min'] !== '' && is_numeric($F['preco_min'])) {
  $itemWhere[]  = "pi.preco >= ?";
  $itemParams[] = (float)$F['preco_min'];
  $itemTypes   .= "d";
}
if ($F['preco_max'] !== '' && is_numeric($F['preco_max'])) {
  $itemWhere[]  = "pi.preco <= ?";
  $itemParams[] = (float)$F['preco_max'];
  $itemTypes   .= "d";
}
if ($F['qtd_min'] !== '' && is_numeric($F['qtd_min'])) {
  $itemWhere[]  = "pi.quantidade >= ?";
  $itemParams[] = (int)$F['qtd_min'];
  $itemTypes   .= "i";
}
if ($F['qtd_max'] !== '' && is_numeric($F['qtd_max'])) {
  $itemWhere[]  = "pi.quantidade <= ?";
  $itemParams[] = (int)$F['qtd_max'];
  $itemTypes   .= "i";
}

if (count($itemWhere) > 1) {
  $where[]  = "EXISTS (SELECT 1 FROM pedido_itens pi WHERE " . implode(" AND ", $itemWhere) . ")";
  $params   = array_merge($params, $itemParams);
  $types   .= $itemTypes;
}

// Total do pedido (subquery)
$totalExpr = "(SELECT COALESCE(SUM(pi2.quantidade * pi2.preco),0) FROM pedido_itens pi2 WHERE pi2.pedido_id = p.id)";
if ($F['total_min'] !== '' && is_numeric($F['total_min'])) {
  $where[]  = "$totalExpr >= ?";
  $params[] = (float)$F['total_min'];
  $types   .= "d";
}
if ($F['total_max'] !== '' && is_numeric($F['total_max'])) {
  $where[]  = "$totalExpr <= ?";
  $params[] = (float)$F['total_max'];
  $types   .= "d";
}

// ===== Query principal =====
$sql = "
SELECT
  p.id,
  p.criado_em,
  c.nome   AS cliente_nome,
  c.numero AS cliente_numero,
  $totalExpr AS total_valor,
  (SELECT COUNT(*) FROM pedido_itens pi3 WHERE pi3.pedido_id = p.id) AS itens_count
FROM pedidos p
JOIN clientes c ON c.id = p.cliente_id
WHERE " . implode(" AND ", $where) . "
ORDER BY p.criado_em DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
  <title>Pedidos</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #add8ec;
      padding: 20px;
    }
    h1 {
      text-align: center;
      margin-bottom: 16px;
      color: #333;
    }

    /* Topbar */
    .topbar{
      display:flex;
      gap:10px;
      justify-content:center;
      align-items:center;
      margin-bottom:18px;
      flex-wrap:wrap;
    }
    .btn{
      border: none;
      padding: 10px 14px;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 700;
      background: #007bff;
      color: #fff;
      box-shadow: 0 4px 10px rgba(0,0,0,.08);
      transition: transform .12s, background .2s;

      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      line-height: 1;
      text-decoration: none;
    }

    .btn:hover{
      background:#0056b3;
      transform: translateY(-1px);
    }

    .btn.secondary{ background:#6c757d; }
    .btn.secondary:hover{ background:#545b62; }

    .btn.btn-link:visited{ color:#fff; }
    .btn.btn-link:active{ transform: translateY(0); }

    .badge{
      display:inline-block;
      margin-left:8px;
      background:rgba(255,255,255,.2);
      padding:2px 8px;
      border-radius:999px;
      font-size:12px;
      vertical-align:middle;
    }

    /* Cards */
    .pedido {
      background: #fff;
      border-radius: 10px;
      padding: 15px;
      margin-bottom: 10px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      transition: transform 0.2s;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap:12px;
    }
    .pedido:hover { transform: scale(1.01); }
    .pedido h2 {
      margin: 0;
      font-size: 16px;
      color: #007bff;
    }
    .pedido small {
      color: #555;
      display: block;
      margin-top: 6px;
      line-height: 1.35;
    }
    .pedido .info { flex: 1; min-width: 0; }

    /* Actions */
    .lixeira {
      background: none;
      border: none;
      font-size: 20px;
      cursor: pointer;
      color: #dc3545;
      transition: transform 0.2s, color 0.2s;
      margin-left: 6px;
    }
    .lixeira:hover { transform: scale(1.2); color: #a71d2a; }

    .edit-btn {
      margin-left: 6px;
      text-decoration: none;
      font-size: 18px;
      cursor: pointer;
    }

    /* ===== Modal (apenas) ===== */
    .modal-backdrop{
      position:fixed;
      inset:0;
      background:rgba(0,0,0,.45);
      display:none;
      align-items:center;
      justify-content:center;
      padding:16px;
      z-index:9999;
    }

    .modal{
      width:min(920px, calc(100vw - 32px));
      background:#fff;
      border-radius:16px;
      box-shadow:0 20px 60px rgba(0,0,0,.25);
      overflow:hidden;
    }

    .modal-header{
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:14px 16px;
      background:linear-gradient(90deg, #007bff, #2f93ff);
      color:#fff;
    }
    .modal-header h3{
      margin:0;
      font-size:16px;
      letter-spacing:.2px;
    }

    .modal-close{
      background:rgba(255,255,255,.18);
      border:none;
      color:#fff;
      font-size:20px;
      width:36px;
      height:36px;
      border-radius:10px;
      cursor:pointer;
    }

    .modal-body{
      padding:16px;
      max-height:80vh;
      overflow:auto;
      -webkit-overflow-scrolling: touch;
    }

    .grid{
      display:grid;
      grid-template-columns: repeat(12, minmax(0, 1fr));
      gap:14px;
      align-items:start;
    }

    .field{ grid-column: span 6; min-width:0; }
    .field.col-12{ grid-column: span 12; }
    .field.col-6 { grid-column: span 6; }
    .field.col-4 { grid-column: span 4; }
    .field.col-3 { grid-column: span 3; }
    .field.col-9 { grid-column: span 9; }

    label{
      display:block;
      font-weight:700;
      color:#333;
      font-size:13px;
      margin-bottom:6px;
    }

    input, select{
      width:100%;
      box-sizing:border-box;
      min-width:0;
      padding:10px 10px;
      border:1px solid #cfcfcf;
      border-radius:10px;
      font-size:14px;
      outline:none;
      background:#fff;
    }

    input:focus, select:focus{
      border-color:#007bff;
      box-shadow:0 0 0 4px rgba(0,123,255,.15);
    }

    .modal-footer{
      display:flex;
      gap:10px;
      justify-content:flex-end;
      padding:14px 16px;
      border-top:1px solid #eee;
      background:#fafafa;
      flex-wrap:wrap;
    }

    @media (max-width: 720px){
      .modal-backdrop{ padding:10px; align-items:flex-end; }
      .modal{
        width:100%;
        border-radius:16px 16px 0 0;
      }
      .modal-body{ max-height:78vh; }

      .field,
      .field.col-3,
      .field.col-4,
      .field.col-6,
      .field.col-9{
        grid-column: span 12;
      }
    }

    /* Igualar altura dos botões da TOPBAR (sem mexer na largura) */
    .topbar .btn{
      height: 40px;
      padding: 0 14px;
      font-size: 14px;
    }
  </style>
</head>
<body>
  <?php include "navbar.php"; ?>

  <h1>📋 Pedidos</h1>

  <div class="topbar">
    <button class="btn" id="openFilters">
      🔎 Filtro avançado
      <?php if ($activeCount > 0): ?>
        <span class="badge"><?= (int)$activeCount ?></span>
      <?php endif; ?>
    </button>

    <a class="btn btn-link secondary" href="pedidos.php">Limpar</a>
  </div>

  <!-- MODAL FILTRO -->
  <div class="modal-backdrop" id="filtersBackdrop" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="filtersTitle">
      <div class="modal-header">
        <h3 id="filtersTitle">Filtro avançado de pedidos</h3>
        <button class="modal-close" id="closeFilters" title="Fechar">✕</button>
      </div>

      <form method="get" class="modal-body">
        <div class="grid">
          <div class="field col-3">
            <label>Nº do pedido</label>
            <input type="number" name="pedido_id" min="1" value="<?=h($F['pedido_id'] ?: '')?>" placeholder="Ex: 2068">
          </div>

          <!-- ✅ CAMPO ÚNICO (nome + número juntos) -->
          <div class="field col-9">
            <label>Cliente (nome + número)</label>
            <input list="lista_clientes" name="cliente" value="<?=h($F['cliente'])?>" placeholder="Ex: Daniel (5512...)">
            <datalist id="lista_clientes">
              <?php while ($c = $clientesRes->fetch_assoc()):
                $nome = trim((string)$c['nome']);
                $num  = trim((string)$c['numero']);
                $lbl  = ($num !== '') ? "{$nome} ({$num})" : $nome;
              ?>
                <option value="<?=h($lbl)?>"></option>
              <?php endwhile; ?>
            </datalist>
          </div>

          <div class="field col-3">
            <label>Data início</label>
            <input type="date" name="data_inicio" value="<?=h($F['data_inicio'])?>">
          </div>

          <div class="field col-3">
            <label>Data fim</label>
            <input type="date" name="data_fim" value="<?=h($F['data_fim'])?>">
          </div>

          <div class="field col-6">
            <label>Item (busca geral: categoria/marca/modelo/qualidade)</label>
            <input type="text" name="item_q" value="<?=h($F['item_q'])?>" placeholder="Ex: tela, iPhone, oled...">
          </div>

          <div class="field col-4">
            <label>Categoria do item</label>
            <select name="categoria">
              <option value="">— Todas —</option>
              <?php while ($c = $catsRes->fetch_assoc()): ?>
                <?php $val = (string)$c['nome']; ?>
                <option value="<?=h($val)?>" <?=($F['categoria']===$val?'selected':'')?>><?=h($val)?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="field col-4">
            <label>Marca</label>
            <input type="text" name="marca" value="<?=h($F['marca'])?>" placeholder="Ex: Samsung">
          </div>

          <div class="field col-4">
            <label>Modelo</label>
            <input type="text" name="modelo" value="<?=h($F['modelo'])?>" placeholder="Ex: a32">
          </div>

          <div class="field col-6">
            <label>Qualidade</label>
            <input type="text" name="qualidade" value="<?=h($F['qualidade'])?>" placeholder="Ex: oled s/aro">
          </div>

          <div class="field col-3">
            <label>Qtd mín</label>
            <input type="number" name="qtd_min" min="0" value="<?=h($F['qtd_min'])?>" placeholder="0">
          </div>
          <div class="field col-3">
            <label>Qtd máx</label>
            <input type="number" name="qtd_max" min="0" value="<?=h($F['qtd_max'])?>" placeholder="10">
          </div>

          <div class="field col-3">
            <label>Preço mín (item)</label>
            <input type="number" step="0.01" name="preco_min" value="<?=h($F['preco_min'])?>" placeholder="0.00">
          </div>
          <div class="field col-3">
            <label>Preço máx (item)</label>
            <input type="number" step="0.01" name="preco_max" value="<?=h($F['preco_max'])?>" placeholder="9999.99">
          </div>

          <div class="field col-3">
            <label>Total mín (pedido)</label>
            <input type="number" step="0.01" name="total_min" value="<?=h($F['total_min'])?>" placeholder="0.00">
          </div>
          <div class="field col-3">
            <label>Total máx (pedido)</label>
            <input type="number" step="0.01" name="total_max" value="<?=h($F['total_max'])?>" placeholder="9999.99">
          </div>
        </div>

        <div class="modal-footer">
          <a class="btn secondary" href="pedidos.php" style="text-decoration:none;">🧹 Limpar</a>
          <button class="btn" type="submit">✅ Aplicar filtro</button>
        </div>
      </form>
    </div>
  </div>

  <?php
  if ($result->num_rows > 0) {
      while ($row = $result->fetch_assoc()) {
          $pedidoId = (int)$row["id"];

          $link = findPdfLink($pedidoId);
          $onclick = ($link !== "#") ? " onclick=\"window.open('".h($link)."','_blank')\"" : "";

          $total = (float)($row['total_valor'] ?? 0);
          $itensCount = (int)($row['itens_count'] ?? 0);

          echo "<div class='pedido'{$onclick}>";
          echo "  <div class='info'>";
          echo "    <h2>" . h($row['cliente_nome']) . " #" . $pedidoId . "</h2>";
          echo "    <small>📅 " . date('d/m/Y H:i', strtotime($row['criado_em'])) . " | 📞 " . h($row['cliente_numero']) . "</small>";
          echo "    <small>🧾 Itens: " . $itensCount . " | 💰 Total: R$ " . number_format($total, 2, ',', '.') . "</small>";
          if ($link === "#") {
            echo "    <small style='color:#a00'>⚠️ PDF não encontrado</small>";
          }
          echo "  </div>";

          echo "  <a href='editarpedido.php?id=$pedidoId' class='edit-btn' onclick=\"event.stopPropagation()\">✏️</a>";

          echo "  <form method='post' onsubmit=\"return confirm('Excluir este pedido?')\" style='margin:0; display:inline;'>";
          echo "    <input type='hidden' name='delete' value='$pedidoId'>";
          echo "    <button type='submit' class='lixeira' onclick=\"event.stopPropagation()\">🗑️</button>";
          echo "  </form>";

          echo "</div>";
      }
  } else {
      echo "<p>Nenhum pedido encontrado.</p>";
  }

  $stmt->close();
  $conn->close();
  ?>

  <script>
    const backdrop = document.getElementById('filtersBackdrop');
    const openBtn  = document.getElementById('openFilters');
    const closeBtn = document.getElementById('closeFilters');

    function openModal(){
      backdrop.style.display = 'flex';
      backdrop.setAttribute('aria-hidden', 'false');
      const first = backdrop.querySelector('input, select, button');
      if (first) first.focus();
    }
    function closeModal(){
      backdrop.style.display = 'none';
      backdrop.setAttribute('aria-hidden', 'true');
    }

    openBtn.addEventListener('click', openModal);
    closeBtn.addEventListener('click', closeModal);

    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) closeModal();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && backdrop.style.display === 'flex') closeModal();
    });
  </script>
</body>
</html>
