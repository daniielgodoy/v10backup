<?php
include "navbar.php";

$mysqli = new mysqli("localhost", "root", "", "v10");
if ($mysqli->connect_errno) { die("Erro DB: " . $mysqli->connect_error); }

$pedido_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($pedido_id <= 0) { die("Pedido inválido."); }

/* ===== Pedido + cliente (v10) ===== */
$sqlPed = "
  SELECT p.id, p.cliente_id, p.criado_em, c.nome AS cliente_nome, c.numero AS cliente_numero
  FROM pedidos p
  JOIN clientes c ON c.id = p.cliente_id
  WHERE p.id = ?
  LIMIT 1
";
$st = $mysqli->prepare($sqlPed);
$st->bind_param("i", $pedido_id);
$st->execute();
$pedido = $st->get_result()->fetch_assoc();
$st->close();

if (!$pedido) { die("Pedido não encontrado."); }

/* ===== Itens do pedido (v10) ===== */
$sqlItens = "
  SELECT id, categoria, marca, modelo, qualidade, quantidade, preco
  FROM pedido_itens
  WHERE pedido_id = ?
  ORDER BY id ASC
";
$st2 = $mysqli->prepare($sqlItens);
$st2->bind_param("i", $pedido_id);
$st2->execute();
$itensDB = $st2->get_result()->fetch_all(MYSQLI_ASSOC);
$st2->close();

/* ===== Catálogo dinâmico (categorias + itens) ===== */
$pecas = [];
$resCat = $mysqli->query("SELECT id, nome FROM categorias ORDER BY nome ASC");
while ($cat = $resCat->fetch_assoc()) {
  $slug = strtolower(trim($cat["nome"]));
  $pecas[$slug] = [];

  $stI = $mysqli->prepare("SELECT modelo, qualidade, preco FROM itens WHERE categoria_id = ? ORDER BY modelo ASC");
  $stI->bind_param("i", $cat["id"]);
  $stI->execute();
  $rsI = $stI->get_result();
  while ($row = $rsI->fetch_assoc()) {
    $pecas[$slug][] = [
      "modelo"    => $row["modelo"],
      "qualidade" => $row["qualidade"],
      "preco"     => (float)$row["preco"]
    ];
  }
  $stI->close();
}

/* ===== Lista de clientes para o datalist ===== */
$clientesList = [];
$rcli = $mysqli->query("SELECT id, nome, numero FROM clientes ORDER BY nome ASC");
while ($c = $rcli->fetch_assoc()) {
  $clientesList[] = $c; // id, nome, numero
}

$cliente_nome   = $pedido["cliente_nome"];
$cliente_numero = $pedido["cliente_numero"];
$cliente_id     = (int)$pedido["cliente_id"];

// normaliza itens para o front
$itensFront = array_map(function($i){
  return [
    "tipo"       => $i["categoria"],
    "modelo"     => $i["modelo"],
    "qualidade"  => $i["qualidade"] ?? "",
    "quantidade" => (int)$i["quantidade"],
    "preco"      => (string)$i["preco"] // unitário
  ];
}, $itensDB);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar Pedido #<?= (int)$pedido_id ?></title>
<style>
body { font-family: Arial, sans-serif; background: #f7f7f7; margin: 0; padding: 20px; }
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
.item button { background: #dc3545; border: none; border-radius: 6px; padding: 6px 12px; color: #fff; cursor: pointer; float: right; }
.item button:hover { background: #b02a37; }
.client-tip { color:#555; font-size:12px; margin-top:4px; }
</style>
</head>
<body>
<div class="container">
  <h2>Editar Pedido #<?= (int)$pedido_id ?></h2>

  <!-- Cliente (AGORA EDITÁVEL) -->
  <div class="form-group">
    <label>Cliente</label>
    <input list="clientesList" id="clienteInput" placeholder="ID - Nome (número)"
           value="<?= htmlspecialchars($cliente_id) . ' - ' . htmlspecialchars($cliente_nome) . ' (' . htmlspecialchars($cliente_numero) . ')' ?>">
    <datalist id="clientesList">
      <?php foreach ($clientesList as $c): 
        $label = $c["id"] . " - " . $c["nome"] . " (" . $c["numero"] . ")";
      ?>
        <option value="<?= htmlspecialchars($label) ?>"></option>
      <?php endforeach; ?>
    </datalist>
    <div class="client-tip">Dica: comece digitando o nome; selecione a linha para definir o cliente.</div>
  </div>

  <!-- Passo 1: Escolher categoria -->
  <div id="step1" class="step active">
    <h3>Escolha a categoria</h3>
    <?php foreach ($pecas as $cat => $lista): ?>
      <button type="button" onclick="escolherTipo('<?= htmlspecialchars($cat) ?>')">
        <?= ucfirst(str_replace("_", " ", htmlspecialchars($cat))) ?>
      </button>
    <?php endforeach; ?>
  </div>

  <!-- Passo 2: Campos -->
  <div id="step2" class="step">
    <h3>Adicionar/Editar Peça</h3>
    <div id="campos"></div>
    <button type="button" onclick="adicionarItem()">Adicionar Peça</button>
    <button type="button" onclick="voltar()">Voltar</button>
  </div>

  <!-- Lista de itens -->
  <div id="itens-lista"></div>

  <button id="btnSalvar" type="button" onclick="salvarAlteracoes()">Salvar Alterações</button>
</div>

<script>
const pedidoId   = <?= (int)$pedido_id ?>;
const pecas      = <?= json_encode($pecas, JSON_UNESCAPED_UNICODE) ?>;
let itens        = <?= json_encode($itensFront, JSON_UNESCAPED_UNICODE) ?>;
let tipoAtual    = "";

// extrai o ID do cliente a partir do input "ID - Nome (numero)"
function parseClienteId() {
  const v = (document.getElementById("clienteInput").value || "").trim();
  // formato esperado: "123 - Nome (numero)"
  const idStr = v.split(" - ")[0];
  const id = parseInt(idStr, 10);
  return Number.isFinite(id) ? id : null;
}

function escolherTipo(tipo) {
  tipoAtual = tipo;
  document.getElementById("step1").classList.remove("active");
  document.getElementById("step2").classList.add("active");
  montarCampos();

  // 🧩 Corrigido: só auto-carrega modelo/qualidade se o usuário ainda NÃO tiver itens dessa categoria
  const jaTem = itens.some(i => i.tipo === tipoAtual);
  if (!jaTem) {
    const lista = pecas[tipoAtual] || [];
    if (lista.length > 0) {
      document.getElementById("pecaSelect").value = lista[0].modelo;
      atualizarQualidades();
    }
  }
}


function voltar() {
  document.getElementById("step2").classList.remove("active");
  document.getElementById("step1").classList.add("active");
}

function montarCampos() {
  let html = "";

  // peça (modelo) como combobox
  html += `<div class="form-group">
    <label>Peça (Modelo)</label>
    <input list="pecaList" id="pecaSelect" placeholder="Digite ou selecione...">
    <datalist id="pecaList">`;
  (pecas[tipoAtual] || []).forEach(p => {
    const nome = p.modelo;
    html += `<option value="${nome}" data-preco="${p.preco}" data-qualidade="${p.qualidade||""}"></option>`;
  });
  html += `</datalist></div>`;

  // qualidade (aparece se houver variações)
  html += `<div class="form-group" id="qualidadeBox" style="display:none;">
    <label>Qualidade</label>
    <input list="qualidadeList" id="qualidadeSelect" placeholder="Digite ou selecione...">
    <datalist id="qualidadeList"></datalist>
  </div>`;

  html += `
    <div class="form-group"><label>Quantidade</label><input type="number" id="quantidade" value="1" min="1"></div>
    <div class="form-group"><label>Preço (unitário)</label><input type="text" id="preco" readonly></div>
    <div class="form-group"><label>Total (pré-visualização)</label><input type="text" id="preco_total" readonly></div>
  `;

  document.getElementById("campos").innerHTML = html;
  document.getElementById("pecaSelect").addEventListener("input", atualizarQualidades);
}

function atualizarQualidades() {
  const pecaNome   = document.getElementById("pecaSelect").value;
  const precoInput = document.getElementById("preco");
  const totalInput = document.getElementById("preco_total");
  const box        = document.getElementById("qualidadeBox");
  const list       = document.getElementById("qualidadeList");
  const qtyEl      = document.getElementById("quantidade");

  if (!pecaNome) {
    precoInput.value = "";
    totalInput.value = "";
    list.innerHTML   = "";
    box.style.display= "none";
    return;
  }

  const lista = (pecas[tipoAtual] || []).filter(p => p.modelo === pecaNome);

  const qualidades = lista.filter(p => p.qualidade && p.qualidade.trim() !== "")
                         .map(p => ({ q: p.qualidade, preco: p.preco }));

  if (qualidades.length > 0) {
    list.innerHTML = qualidades.map(q => `<option value="${q.q}" data-preco="${q.preco}"></option>`).join("");
    box.style.display = "block";

    const unit = parseFloat(qualidades[0].preco || 0) || 0;
    const qty  = parseInt(qtyEl.value, 10) || 1;
    precoInput.value = unit.toFixed(2);
    totalInput.value = (unit * qty).toFixed(2);

    document.getElementById("qualidadeSelect").addEventListener("input", function() {
      const qVal = this.value;
      const sel  = qualidades.find(x => x.q === qVal);
      const unit2= sel ? parseFloat(sel.preco||0) : unit;
      const qty2 = parseInt(qtyEl.value, 10) || 1;
      precoInput.value = unit2.toFixed(2);
      totalInput.value = (unit2 * qty2).toFixed(2);
    });
  } else {
    // sem variação de qualidade
    box.style.display = "none";
    const unit = lista.length ? parseFloat(lista[0].preco || 0) : 0;
    const qty  = parseInt(qtyEl.value, 10) || 1;
    precoInput.value = unit.toFixed(2);
    totalInput.value = (unit * qty).toFixed(2);
  }

  qtyEl.oninput = function() {
    const unit = parseFloat(precoInput.value.replace(",", ".") || 0) || 0;
    const qty  = parseInt(qtyEl.value, 10) || 1;
    totalInput.value = (unit * qty).toFixed(2);
  };
}

function adicionarItem() {
  const peca = document.getElementById("pecaSelect").value.trim();
  if (!peca) { alert("Selecione a peça (modelo)."); return; }
let qualidade = (document.getElementById("qualidadeSelect")?.value || "").trim();

// se o usuário não mexeu na qualidade, tenta buscar a qualidade padrão associada ao modelo selecionado
if (!qualidade) {
  const lista = (pecas[tipoAtual] || []).filter(p => p.modelo === peca);
  if (lista.length === 1 && lista[0].qualidade) {
    qualidade = lista[0].qualidade;
  }
}
  const quantidade= parseInt(document.getElementById("quantidade").value, 10) || 1;
  const precoUnit  = parseFloat((document.getElementById("preco").value || "0").replace(",", ".")) || 0;

  itens.push({
    tipo: tipoAtual,
    modelo: peca,
    qualidade: qualidade,
    quantidade: quantidade,
    preco: precoUnit.toFixed(2) // unitário
  });
  atualizarLista();
}

function removerItem(idx) {
  itens.splice(idx, 1);
  atualizarLista();
}

function atualizarLista() {
  const div = document.getElementById("itens-lista");
  if (!itens.length) { div.innerHTML = ""; return; }

  let html = "<h3>Itens do Pedido</h3>";
  itens.forEach((i, idx) => {
    const total = (parseFloat(i.preco) * (parseInt(i.quantidade,10)||1)).toFixed(2);
    html += `
      <div class="item">
        #${idx+1} - ${i.tipo.toUpperCase()} ${i.modelo} ${i.qualidade? "(" + i.qualidade + ")" : ""} 
        - Qtd: ${i.quantidade} - R$ ${total}
        <button type="button" onclick="removerItem(${idx})">Excluir</button>
      </div>
    `;
  });
  div.innerHTML = html;
}

// carrega a lista inicial
atualizarLista();

// ===== Salvar (POST em salvar_edicao.php) =====
async function salvarAlteracoes() {
  const novoClienteId = parseClienteId();
  if (!novoClienteId) {
    alert("Selecione um cliente válido no campo de cliente (formato: ID - Nome (número)).");
    return;
  }
  if (!itens.length) { alert("Adicione pelo menos uma peça."); return; }
// ... dentro de salvarAlteracoes ...
  try {
    const resp = await fetch("salvar_edicao.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ pedido_id: pedidoId, cliente_id: novoClienteId, itens })
    });

    // --- MUDANÇA PARA DEBUG ---
    const textoBruto = await resp.text(); // Pega o texto cru, não JSON
    console.log("Resposta do Servidor:", textoBruto);

    let data;
    try {
        data = JSON.parse(textoBruto); // Tenta converter manualmente
    } catch (errJson) {
        // SE DER ERRO AQUI, É PORQUE O PHP RETORNOU ERRO DE CÓDIGO
        alert("❌ ERRO FATAL NO PHP:\n" + textoBruto);
        return;
    }
    // --------------------------

    if (data && data.sucesso) {
      alert("✅ Pedido atualizado!");
      location.href = "pedidos.php";
    } else {
      alert("⚠️ Erro ao salvar: " + (data.erro || "desconhecido"));
    }
  } catch (e) {
    alert("⚠️ Falha de Conexão: " + e.message);
  }
// ...
}
</script>
</body>
</html>
