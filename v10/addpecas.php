<?php
include "navbar.php";
session_start();

// Restaura sessão por cookie se necessário
if (!isset($_SESSION['usuario_logado'])) {
    if (!empty($_COOKIE['usuario_logado']) && !empty($_COOKIE['usuario_id'])) {
        $_SESSION['usuario_logado'] = $_COOKIE['usuario_logado'];
        $_SESSION['id'] = $_COOKIE['usuario_id'];
    } else {
        header("Location: index.php");
        exit();
    }
}

// ===== Conexão v10 =====
$mysqli = new mysqli("localhost", "root", "", "v10");
if ($mysqli->connect_error) {
    die("Erro ao conectar ao banco: " . $mysqli->connect_error);
}

// Carrega TODAS as categorias (dinâmico)
$categorias = [];
$res = $mysqli->query("SELECT id, nome FROM categorias ORDER BY nome ASC");
while ($r = $res->fetch_assoc()) {
    $categorias[] = $r;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta charset="UTF-8">
  <title>Adicionar Peças</title>
  <style>
    body {
      font-family: "Segoe UI", Tahoma, sans-serif;
      background: #add8ec;
      margin: 0;
      padding: 20px;
    }
    h1 {
      text-align: center;
      margin-bottom: 25px;
      font-weight: 600;
      color: #333;
    }
    .step {
      max-width: 600px;
      margin: 0 auto;
      background: #fff;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.08);
      animation: fadeIn 0.4s ease-in-out;
    }
    .step h2 {
      margin-bottom: 20px;
      font-size: 20px;
      font-weight: 500;
      color: #444;
      text-align: center;
    }
    .buttons {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
      gap: 12px;
    }
    .buttons button {
      padding: 12px;
      border: none;
      border-radius: 8px;
      background: #007bff;
      color: #fff;
      font-size: 15px;
      cursor: pointer;
      transition: background 0.3s, transform 0.1s;
      animation: fadeIn 0.3s ease-in-out;
    }
    .buttons button:hover {
      background: #0056b3;
      transform: translateY(-2px);
    }
    form {
      display: flex;
      flex-direction: column;
      gap: 18px;
      margin-top: 10px;
    }
    label {
      font-weight: 500;
      color: #555;
      margin-bottom: 6px;
      display: block;
    }
    input, select {
      padding: 10px 12px;
      border: 1px solid #ccc;
      border-radius: 6px;
      width: 100%;
      font-size: 14px;
      transition: border 0.2s;
      box-sizing: border-box;
    }
    input:focus, select:focus {
      border-color: #007bff;
      outline: none;
    }
    .actions {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 10px;
    }
    .actions button {
      padding: 10px 18px;
      border: none;
      border-radius: 6px;
      font-size: 14px;
      cursor: pointer;
      color: #fff;
      transition: background 0.3s;
    }
    .actions .back {
      background: #6c757d;
    }
    .actions .back:hover {
      background: #565e64;
    }
    .actions .save {
      background: #28a745;
    }
    .actions .save:hover {
      background: #1e7e34;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(15px); }
      to { opacity: 1; transform: translateY(0); }
    }
    /* Até tablets / celulares grandes */
    @media (max-width: 1200px) {
      .buttons { grid-template-columns: repeat(3, 1fr); }
    }
    /* Até celulares médios */
    @media (max-width: 768px) {
      .buttons { grid-template-columns: repeat(2, 1fr); }
      .actions { flex-direction: column; }
      .actions button { width: 100%; }
    }
    /* Até celulares pequenos */
    @media (max-width: 480px) {
      .buttons { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<h1>Adicionar Peças</h1>

<!-- Passo 1: escolher a categoria (dinâmico do banco) -->
<div id="step1" class="step">
  <h2>Deseja adicionar qual peça?</h2>
  <div class="buttons">
    <?php if (empty($categorias)): ?>
      <div style="grid-column: 1/-1; text-align:center; color:#555;">
        Nenhuma categoria cadastrada.
      </div>
    <?php else: ?>
      <?php foreach ($categorias as $cat): ?>
        <button onclick="escolherCategoria(<?= (int)$cat['id'] ?>, '<?= htmlspecialchars($cat['nome'], ENT_QUOTES) ?>')">
          <?= htmlspecialchars($cat['nome']) ?>
        </button>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Passo 2: formulário único para qualquer categoria -->
<div id="step2" class="step" style="display:none;">
  <h2 id="formTitle"></h2>
  <form id="formAdd" method="POST" action="salvarpeca.php">
    <input type="hidden" name="categoria_id" id="categoria_id">
    <div>
      <label>Categoria</label>
      <input type="text" id="categoria_nome" disabled>
    </div>
    <div>
      <label>Marca (opcional)</label>
      <input type="text" name="marca" placeholder="Ex.: Motorola, Apple, Samsung...">
    </div>
    <div>
      <label>Modelo</label>
      <input type="text" name="modelo" required placeholder="Ex.: G10, iPhone 11, Note 14 Pro...">
    </div>
    <div>
      <label>Qualidade (opcional)</label>
      <input type="text" name="qualidade" placeholder="Ex.: Original, Premium, Genérica...">
    </div>
    <div>
      <label>Preço (unitário)</label>
      <input type="text" name="preco" required oninput="this.value=this.value.replace(/[^0-9.,]/g,'')" placeholder="Ex.: 59,90">
    </div>
    <div class="actions">
      <button type="button" class="back" onclick="voltar()">Voltar</button>
      <button type="submit" class="save">Salvar</button>
    </div>
  </form>
</div>

<script>
function escolherCategoria(id, nome) {
  // Passo 1 -> Passo 2
  document.getElementById("step1").style.display = "none";
  document.getElementById("step2").style.display = "block";

  // Preenche cabeçalho e campos ocultos
  document.getElementById("categoria_id").value = id;
  document.getElementById("categoria_nome").value = nome;
  document.getElementById("formTitle").innerText = "Adicionar em: " + nome;
}

function voltar() {
  document.getElementById("step2").style.display = "none";
  document.getElementById("step1").style.display = "block";
}
</script>

</body>
</html>
