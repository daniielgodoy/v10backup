<?php
include "navbar.php";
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

// ==== Conexão v10 ====
$mysqli = new mysqli("localhost", "root", "", "v10");
if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8mb4");

// Buscar clientes
$clientes = $mysqli->query("SELECT id, nome FROM clientes ORDER BY nome ASC")->fetch_all(MYSQLI_ASSOC);

// Helper para slug de categoria (ex.: "Fone de ouvido" -> "fone_de_ouvido")
function slug_cat($s) {
    $s = trim(mb_strtolower($s, 'UTF-8'));
    $s = preg_replace('/\s+/', '_', $s);
    $s = preg_replace('/[^a-z0-9_]/', '', $s);
    return $s;
}

// ===== 1) Carrega TODAS as categorias (mesmo sem itens) =====
$categorias = $mysqli->query("SELECT id, nome FROM categorias ORDER BY nome ASC")->fetch_all(MYSQLI_ASSOC);
$labels = [];          // slug => Nome legível
foreach ($categorias as $cat) {
    $slug = slug_cat($cat['nome']);
    $labels[$slug] = $cat['nome'];
}

// ===== 2) Carrega itens existentes e agrupa por categoria (JOIN) =====
$sqlItens = "
SELECT 
  i.id,
  c.nome AS categoria,
  i.marca,
  i.modelo,
  i.qualidade,
  i.preco
FROM itens i
JOIN categorias c ON c.id = i.categoria_id
ORDER BY c.nome ASC, i.modelo ASC, i.qualidade ASC
";
$res = $mysqli->query($sqlItens);
$pecas = [];     // mapa: slug => [ {id, marca, nome/modelo, qualidade, preco}... ]
while ($row = $res->fetch_assoc()) {
    $slug = slug_cat($row['categoria']);
    if (!isset($pecas[$slug])) $pecas[$slug] = [];
    $pecas[$slug][] = [
        "id"        => (int)$row["id"],
        "marca"     => $row["marca"] ?? "",
        "nome"      => $row["modelo"] ?? "", // compatibilidade com HTML
        "modelo"    => $row["modelo"] ?? "",
        "qualidade" => $row["qualidade"] ?? "",
        "preco"     => (float)$row["preco"],
    ];
}

// Garante que TODAS categorias existam no array $pecas (mesmo vazias)
foreach ($labels as $slug => $_) {
    if (!isset($pecas[$slug])) $pecas[$slug] = [];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta charset="UTF-8">
<title>Adicionar Pedido</title>
<style>
body { font-family: Arial, sans-serif; background: #add8ec; margin: 0; padding: 20px; }
.container { max-width: 900px; margin: auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }
h2 { margin-bottom: 20px; color: #333; }
.step { display: none; }
.step.active { display: block; animation: fadeIn 0.5s; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
.form-group { margin-bottom: 15px; }
label { display: block; font-weight: bold; margin-bottom: 6px; }
select, input { width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #ccc; }
button { padding: 10px 18px; margin-top: 10px; border: none; border-radius: 6px; background: #007BFF; color: white; font-size: 15px; cursor: pointer; transition: background 0.2s; }
button:hover { background: #0056b3; }
#itens-lista { margin-top: 20px; padding: 10px; border-radius: 6px; background: #fafafa; border: 1px solid #ddd; }
.item { padding: 8px; margin-bottom: 5px; border-bottom: 1px solid #eee; }
.cat-grid { display:flex; flex-wrap:wrap; gap:10px; }
.cat-grid button { background:#f3f6ff; color:#0b3b8f; border:1px solid #cdd8ff; }
.cat-grid button:hover { background:#e7efff; }
.msg-vazia { padding: 10px; background: #fff5d1; border:1px solid #f3d36b; border-radius:8px; color:#7a5f00; margin-bottom: 10px; }
</style>
</head>
<body>
<div class="container">
    <h2>Adicionar Pedido Manualmente</h2>

    <!-- Cliente -->
    <div class="form-group">
        <label>Cliente</label>
        <input list="clientesList" id="clienteSelect" placeholder="Digite ou selecione...">
        <datalist id="clientesList">
            <?php foreach ($clientes as $c): ?>
              <option value="<?= $c['id'] ?> - <?= htmlspecialchars($c['nome']) ?>"></option>
            <?php endforeach; ?>
        </datalist>
    </div>

    <!-- Passo 1: Categorias (sempre a partir de 'categorias') -->
    <div id="step1" class="step active">
        <h3>Escolha a categoria</h3>
        <div class="cat-grid">
        <?php foreach ($labels as $slug => $rotulo): ?>
            <button type="button" onclick="escolherTipo('<?= htmlspecialchars($slug) ?>')">
                <?= htmlspecialchars($rotulo) ?>
            </button>
        <?php endforeach; ?>
        </div>
        <?php if (empty($labels)): ?>
            <p style="color:#a00;margin-top:10px;">⚠️ Nenhuma categoria cadastrada. Adicione em <code>categorias</code>.</p>
        <?php endif; ?>
    </div>

    <!-- Passo 2: Item -->
    <div id="step2" class="step">
        <h3>Adicionar Item</h3>
        <div id="campos"></div>
        <button id="btnAdd" onclick="adicionarItem()">Adicionar ao Pedido</button>
        <button onclick="voltar()">Voltar</button>
    </div>

    <!-- Lista -->
    <div id="itens-lista"></div>

    <button onclick="finalizarPedido()">Finalizar Pedido</button>
</div>

<script>
let tipoAtual = "";
let itens = [];
const pecas  = <?= json_encode($pecas, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;
const labels = <?= json_encode($labels, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;

function escolherTipo(tipo) {
  tipoAtual = tipo;
  document.getElementById("step1").classList.remove("active");
  document.getElementById("step2").classList.add("active");
  montarCampos();
}

function voltar() {
  document.getElementById("step2").classList.remove("active");
  document.getElementById("step1").classList.add("active");
}

function montarCampos() {
  const lista = pecas[tipoAtual] || [];
  const campos = document.getElementById("campos");
  const btnAdd = document.getElementById("btnAdd");

  // Se categoria ainda não tem itens cadastrados
  if (lista.length === 0) {
    campos.innerHTML = `
      <div class="msg-vazia">
        ⚠️ Esta categoria ainda não possui itens cadastrados.
      </div>
    `;
    btnAdd.disabled = true;
    return;
  } else {
    btnAdd.disabled = false;
  }

  let html = "";

  // Campo item (modelo) com datalist
  html += `<div class="form-group">
    <label>Item</label>
    <input list="pecaList" id="pecaSelect" placeholder="Digite ou selecione...">
    <datalist id="pecaList">`;

  // Agrupa por modelo para facilitar escolha e depois oferece qualidades/marca
  const modelosSet = new Map();
  for (const p of lista) {
    const key = (p.nome || p.modelo).trim();
    if (!modelosSet.has(key)) modelosSet.set(key, []);
    modelosSet.get(key).push(p);
  }

  for (const [modelo, arr] of modelosSet.entries()) {
    const preco = arr[0]?.preco ?? "";
    const qual  = arr[0]?.qualidade ?? "";
    const marca = arr[0]?.marca ?? "";
    const hint  = [marca, qual].filter(Boolean).join(" - ");
    html += `<option value="${modelo}" data-preco="${preco}" label="${hint}"></option>`;
  }

  html += `</datalist></div>`;

  // Qualidade combobox
  html += `<div class="form-group" id="qualidadeBox" style="display:none;">
      <label>Qualidade</label>
      <input list="qualidadeList" id="qualidadeSelect" placeholder="Digite ou selecione...">
      <datalist id="qualidadeList"></datalist>
    </div>`;

  // Marca combobox (opcional)
  html += `<div class="form-group" id="marcaBox" style="display:none;">
      <label>Marca</label>
      <input list="marcaList" id="marcaSelect" placeholder="(opcional)">
      <datalist id="marcaList"></datalist>
    </div>`;

  // Quantidade + Preço
  html += `
    <div class="form-group"><label>Quantidade</label><input type="number" id="quantidade" value="1" min="1"></div>
    <div class="form-group"><label>Preço</label><input type="text" id="preco" readonly></div>
  `;

  campos.innerHTML = html;

  // Listener
  document.getElementById("pecaSelect").addEventListener("input", atualizarVariantes);
}

function atualizarVariantes() {
  const lista = pecas[tipoAtual] || [];
  const pecaNome  = document.getElementById("pecaSelect").value.trim();
  const precoInput= document.getElementById("preco");
  const qBox      = document.getElementById("qualidadeBox");
  const qList     = document.getElementById("qualidadeList");
  const mBox      = document.getElementById("marcaBox");
  const mList     = document.getElementById("marcaList");

  // limpa
  precoInput.value = "";
  if (qList) qList.innerHTML = "";
  if (mList) mList.innerHTML = "";
  if (qBox) qBox.style.display = "none";
  if (mBox) mBox.style.display = "none";

  if (!pecaNome) return;

  const matches = lista.filter(p => (p.nome === pecaNome) || (p.modelo === pecaNome));
  if (matches.length === 0) return;

  // popula qualidades únicas p/ este modelo
  const qualSet  = Array.from(new Set(matches.map(p => p.qualidade).filter(q => q && q.trim())));
  const marcaSet = Array.from(new Set(matches.map(p => p.marca).filter(m => m && m.trim())));

  if (qualSet.length > 0) {
    qList.innerHTML = qualSet.map(q => {
      const match = matches.find(p => (p.qualidade || "") === q);
      const preco = match ? match.preco : matches[0].preco;
      return `<option value="${q}" data-preco="${preco}"></option>`;
    }).join("");
    qBox.style.display = "block";
  }

  if (marcaSet.length > 0) {
    mList.innerHTML = marcaSet.map(m => `<option value="${m}"></option>`).join("");
    mBox.style.display = "block";
  }

  // Preço padrão (primeira linha)
  precoInput.value = matches[0].preco;

  // Atualiza preço ao trocar qualidade
  const qSel = document.getElementById("qualidadeSelect");
  if (qSel) {
    qSel.addEventListener("input", function() {
      const qVal = this.value;
      const match = matches.find(p => (p.qualidade || "") === qVal);
      if (match) precoInput.value = match.preco;
    });
  }
}

function adicionarItem() {
  const peca       = document.getElementById("pecaSelect")?.value.trim();
  if (!peca) { alert("Selecione o item!"); return; }
  const qualidade  = (document.getElementById("qualidadeSelect")?.value || "").trim();
  const marca      = (document.getElementById("marcaSelect")?.value || "").trim();
  const quantidade = parseInt(document.getElementById("quantidade").value) || 1;
  const precoUnit  = parseFloat(document.getElementById("preco").value) || 0;

  itens.push({
    tipo: tipoAtual,        // slug da categoria (ex.: "tela", "bateria", "carregador")
    modelo: peca,
    qualidade,
    marca,
    quantidade,
    preco_unit: precoUnit
  });

  atualizarLista();
}

function atualizarLista() {
  const div = document.getElementById("itens-lista");
  if (itens.length === 0) { div.innerHTML = ""; return; }
  let html = "<h3>Itens do Pedido</h3>";
  itens.forEach((i, idx) => {
    const subtotal = (i.quantidade * i.preco_unit).toFixed(2);
    const rotulo = (labels[i.tipo] || i.tipo).toUpperCase();
    html += `
      <div class="item">
        #${idx+1} - ${rotulo} ${i.marca ? i.marca + " " : ""}${i.modelo} ${i.qualidade ? "(" + i.qualidade + ")" : ""}
        - Qtd:
        <input type="number" min="1" value="${i.quantidade}" style="width:60px" onchange="atualizarQtd(${idx}, this.value)">
        - R$ ${subtotal}
        <button onclick="removerItem(${idx})" style="margin-left:10px; color:red; border:none; background:none; font-weight:bold; cursor:pointer;">X</button>
      </div>`;
  });
  div.innerHTML = html;
}

function atualizarQtd(idx, novaQtd) {
  novaQtd = parseInt(novaQtd) || 1;
  itens[idx].quantidade = novaQtd;
  atualizarLista();
}

function removerItem(idx) {
  itens.splice(idx, 1);
  atualizarLista();
}

function finalizarPedido() {
  const clienteTexto = document.getElementById("clienteSelect").value.trim();
  if (!clienteTexto) { alert("Selecione um cliente!"); return; }
  const clienteId = clienteTexto.split(" - ")[0];
  if (!clienteId || isNaN(clienteId)) { alert("Cliente inválido!"); return; }

  if (itens.length === 0) { alert("Adicione ao menos um item!"); return; }

  fetch("salvarpedido.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ cliente_id: clienteId, itens })
  })
  .then(res => res.text())
  .then(txt => {
    console.log("Resposta bruta:", txt);
    try {
      const data = JSON.parse(txt);
      if (data.sucesso) {
        alert("✅ Pedido #" + data.pedido_id + " adicionado com sucesso!");
        window.location.href = "pedidos.php";
      } else {
        alert("⚠️ Erro: " + (data.erro || "não foi possível salvar"));
      }
    } catch (e) {
      alert("⚠️ JSON inválido retornado do servidor:\n" + txt);
    }
  })
  .catch(err => {
    alert("⚠️ Falha ao salvar pedido: " + err);
  });
}
</script>
</body>
</html>
