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

include "navbar.php";

// ===== Conexão v10 =====
$conn = new mysqli("localhost", "root", "", "v10");
if ($conn->connect_error) die("Erro: " . $conn->connect_error);

// ===== Helpers =====
function h($s){ return htmlspecialchars($s ?? "", ENT_QUOTES, 'UTF-8'); }
function precoNormalize($v){ return floatval(str_replace(",", ".", $v)); }

// ====== Atualização / Exclusão ======
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"])) {
    $acao = $_POST["acao"];
    $id   = intval($_POST["id"] ?? 0);

    if ($acao === "delete" && $id > 0) {
        $stmt = $conn->prepare("DELETE FROM itens WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: pecas.php?" . $_SERVER['QUERY_STRING']);
        exit;
    }

    if ($acao === "update" && $id > 0) {
        $marca     = trim($_POST["marca"] ?? "");
        $modelo    = trim($_POST["modelo"] ?? "");
        $qualidade = trim($_POST["qualidade"] ?? "");
        $preco     = precoNormalize($_POST["preco"] ?? "0");

        // Não deixa salvar vazio
        if ($modelo !== "" && $preco > 0) {
            $stmt = $conn->prepare("UPDATE itens SET marca=?, modelo=?, qualidade=?, preco=? WHERE id=?");
            $stmt->bind_param("sssdi", $marca, $modelo, $qualidade, $preco, $id);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: pecas.php?" . $_SERVER['QUERY_STRING']);
        exit;
    }
}

// ====== Carrega categorias (auto) ======
$categorias = [];
$resCat = $conn->query("SELECT id, nome FROM categorias ORDER BY nome ASC");
while ($r = $resCat->fetch_assoc()) {
    $categorias[] = $r;
}

// ====== Filtros ======
$busca = isset($_GET["busca"]) ? trim($_GET["busca"]) : "";
$categoria_id = intval($_GET["categoria_id"] ?? 0);

// Monta where dinâmico
$whereParts = [];
$params = [];
$types = "";

// Filtra por categoria (se selecionar)
if ($categoria_id > 0) {
    $whereParts[] = "i.categoria_id = ?";
    $params[] = $categoria_id;
    $types .= "i";
}

// Busca por palavras inteiras (marca, modelo, qualidade)
$tokens = array_values(array_filter(preg_split('/\s+/', $busca)));
if (count($tokens) > 0) {
    foreach ($tokens as $tk) {
        $re = '[[:<:]]' . preg_quote($tk, '/') . '[[:>:]]';
        $whereParts[] = "(i.marca REGEXP ? OR i.modelo REGEXP ? OR i.qualidade REGEXP ?)";
        $params[] = $re; $params[] = $re; $params[] = $re;
        $types .= "sss";
    }
}

$where = "";
if ($whereParts) $where = "WHERE " . implode(" AND ", $whereParts);

// ====== Busca itens + categorias; agrupa por categoria no PHP ======
$sql = "
SELECT 
  i.id, i.categoria_id, i.marca, i.modelo, i.qualidade, i.preco,
  c.nome AS categoria
FROM itens i
JOIN categorias c ON c.id = i.categoria_id
$where
ORDER BY c.nome ASC, i.modelo ASC, i.qualidade ASC, i.id ASC
";
$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

$porCategoria = []; // [catId => ['nome'=>..., 'itens'=>[...]]]
while ($row = $res->fetch_assoc()) {
    $cid = (int)$row["categoria_id"];
    if (!isset($porCategoria[$cid])) {
        $porCategoria[$cid] = ["nome" => $row["categoria"], "itens" => []];
    }
    $porCategoria[$cid]["itens"][] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gerenciar Peças</title>
  <style>
body {
  font-family: Arial, sans-serif;
  background: #add8ec; 
  margin: 20px;
}
.filtro {
  background: #fff;
  padding: 15px;
  margin-bottom: 25px;
  border-radius: 8px;
  box-shadow: 0 3px 6px rgba(0,0,0,0.1);
  display: flex;
  gap: 10px;
}
.filtro input[type='text'] {
  flex: 1;
  padding: 8px;
  border: 1px solid #ccc;
  border-radius: 6px;
}
.filtro select {
  padding: 8px;
  border: 1px solid #ccc;
  border-radius: 6px;
}
.filtro button {
  padding: 8px 14px;
  border: none;
  background: #007bff;
  color: white;
  border-radius: 6px;
  cursor: pointer;
}
.tabela-wrapper {
  width: 100%;
  overflow-x: auto; /* scroll horizontal em telas pequenas */
}
.tabela-pecas {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 30px;
  box-shadow: 0 3px 8px rgba(0,0,0,0.1);
  border-radius: 8px;
  overflow: hidden;
  min-width: 400px; /* evita quebrar inputs demais */
}
.tabela-pecas th {
  background: #007bff;
  color: white;
  padding: 10px;
  text-align: left;
  font-size: 14px;
}
.tabela-pecas td {
  padding: 6px;
  background: #fff;
}
.tabela-pecas tr:nth-child(even) td {
  background: #f9f9f9;
}
.tabela-pecas input[type='text'] {
  width: 100%;
  padding: 6px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 13px;
}
.acoes {
  gap: 6px;
  justify-content: center;
}
.btn-salvar, .btn-deletar {
  border: none;
  padding: 6px 10px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 15px;
  transition: transform 0.2s, opacity 0.2s;
}
.btn-salvar {
  background: #28a745;
  color: white;
}
.btn-salvar:hover { transform: scale(1.1); opacity: 0.9; }
.btn-deletar {
  background: #dc3545;
  color: white;
}
.btn-deletar:hover { transform: scale(1.1); opacity: 0.9; }

.btn-limpar {
  display: inline-block;
  padding: 8px 14px;
  background: #6c757d;
  color: white;
  text-decoration: none;
  border-radius: 6px;
  transition: transform 0.2s, opacity 0.2s;
}
.btn-limpar:hover {
  transform: scale(1.05);
  opacity: 0.9;
}

/* ===== Responsividade ===== */
@media (max-width: 768px) {
  body { margin: 10px; padding: 5px; }
  .filtro { flex-direction: column; }
  .filtro input[type='text'], .filtro select, .filtro button, .btn-limpar {
    width: 100%;
  }
  .btn-limpar {
    width: 92%;
    display: inline-block;
    text-align: center;
  }
  .tabela-pecas th, .tabela-pecas td {
    font-size: 12px;
    padding: 5px;
  }
  .tabela-pecas input[type='text'] {
    font-size: 12px;
    padding: 5px;
  }
}
  </style>
</head>
<body>

<!-- Filtro (CSS idêntico ao anterior) -->
<form method="get" class="filtro">
  <input type="text" name="busca" placeholder="🔎 Buscar peça (marca, modelo, qualidade)" value="<?=h($busca)?>">
  <select name="categoria_id">
    <option value="0">Todas as categorias</option>
    <?php foreach ($categorias as $c): ?>
      <option value="<?=$c['id']?>" <?= $categoria_id === (int)$c['id'] ? 'selected' : '' ?>>
        <?=h($c['nome'])?>
      </option>
    <?php endforeach; ?>
  </select>
  <button type="submit">Filtrar</button>
  <a href="pecas.php" class="btn-limpar">Limpar</a>
</form>

<?php
// ====== Listagem agrupada por categoria (sem ID e sem formulário de adicionar) ======
if (empty($porCategoria)) {
    echo "<div class='tabela-wrapper'><p><em>Nenhum item encontrado.</em></p></div>";
} else {
    // preservar ordem de categorias conforme tabela categorias
    $ordem = [];
    foreach ($categorias as $c) $ordem[(int)$c['id']] = $c['nome'];

    uksort($porCategoria, function($a,$b) use($ordem){
        return strcasecmp($ordem[$a] ?? '', $ordem[$b] ?? '');
    });

    foreach ($porCategoria as $cid => $bloco) {
        echo "<h2>📦 " . h($bloco['nome']) . "</h2>";
        echo "<div class='tabela-wrapper'><table class='tabela-pecas'>";
        echo "<tr>
                <th>Marca</th>
                <th>Modelo</th>
                <th>Qualidade</th>
                <th>Preço</th>
                <th>Ações</th>
              </tr>";

        foreach ($bloco['itens'] as $row) {
            echo "<tr><form method='post'>";
            echo "<td><input type='text' name='marca' value='".h($row['marca'])."'></td>";
            echo "<td><input type='text' name='modelo' value='".h($row['modelo'])."'></td>";
            echo "<td><input type='text' name='qualidade' value='".h($row['qualidade'])."'></td>";
            echo "<td><input type='text' name='preco' value='".h(number_format((float)$row['preco'], 2, ',', ''))."'></td>";
            echo "<td class='acoes'>
                    <input type='hidden' name='id' value='".intval($row['id'])."'>
                    <input type='hidden' name='acao' value='update'>
                    <button type='submit' class='btn-salvar'>💾</button>
                  </form>
                  <form method='post' style='display:inline' onsubmit=\"return confirm('Excluir este item?')\">
                    <input type='hidden' name='id' value='".intval($row['id'])."'>
                    <input type='hidden' name='acao' value='delete'>
                    <button type='submit' class='btn-deletar'>🗑️</button>
                  </form>
                  </td>";
            echo "</tr>";
        }

        echo "</table></div>";
    }
}

$conn->close();
?>
</body>
</html>
