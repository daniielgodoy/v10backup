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

// ==== Conexão v10 ====
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$mysqli = new mysqli("localhost", "root", "", "v10");
if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8mb4");

/* =========================
   Flash messages (sessão)
   ========================= */
function flash_set(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function flash_get(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function normalize_whatsapp_num(string $raw): string {
    $numero = preg_replace("/\D/", "", $raw); // só dígitos
    return $numero;
}

// ---------- Adicionar cliente ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add"])) {
    $nomeRaw   = trim($_POST["nome"] ?? "");
    $numeroRaw = $_POST["numero"] ?? "";

    $nome   = $nomeRaw;
    $numero = normalize_whatsapp_num($numeroRaw);

    if ($nome !== "" && $numero !== "") {
        $numeroDb = $numero . "@s.whatsapp.net";

        try {
            $stmt = $mysqli->prepare("INSERT INTO clientes (nome, numero) VALUES (?, ?)");
            $stmt->bind_param("ss", $nome, $numeroDb);
            $stmt->execute();
            $stmt->close();

            flash_set('success', '✅ Cliente adicionado com sucesso!');
        } catch (mysqli_sql_exception $e) {
            // 1062 = Duplicate entry
            if ((int)$e->getCode() === 1062) {
                flash_set('error', "⚠️ Esse telefone já está cadastrado: {$numero}");
            } else {
                flash_set('error', "❌ Erro ao adicionar cliente: " . $e->getMessage());
            }
        }

        header("Location: clientes.php");
        exit;
    } else {
        flash_set('error', "⚠️ Preencha nome e número.");
        header("Location: clientes.php");
        exit;
    }
}

// ---------- Editar cliente ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit"])) {
    $id       = intval($_POST["id"] ?? 0);
    $nomeRaw  = trim($_POST["nome"] ?? "");
    $numRaw   = $_POST["numero"] ?? "";

    $nome   = $nomeRaw;
    $numero = normalize_whatsapp_num($numRaw);

    if ($id > 0 && $nome !== "" && $numero !== "") {
        $numeroDb = $numero . "@s.whatsapp.net";

        try {
            $stmt = $mysqli->prepare("UPDATE clientes SET nome=?, numero=? WHERE id=?");
            $stmt->bind_param("ssi", $nome, $numeroDb, $id);
            $stmt->execute();
            $stmt->close();

            flash_set('success', '✅ Cliente atualizado com sucesso!');
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1062) {
                flash_set('error', "⚠️ Não foi possível salvar: esse telefone já está cadastrado: {$numero}");
            } else {
                flash_set('error', "❌ Erro ao atualizar cliente: " . $e->getMessage());
            }
        }
    } else {
        flash_set('error', "⚠️ Dados inválidos para salvar.");
    }

    header("Location: clientes.php");
    exit;
}

// ---------- Excluir cliente ----------
if (isset($_GET["delete"])) {
    $id = intval($_GET["delete"]);

    if ($id > 0) {
        $mysqli->begin_transaction();
        try {
            // 1) Apaga todos os pedidos vinculados a esse cliente
            if ($stmt = $mysqli->prepare("DELETE FROM pedidos WHERE cliente_id = ?")) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }

            // 2) Agora apaga o próprio cliente
            if ($stmt = $mysqli->prepare("DELETE FROM clientes WHERE id = ?")) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }

            $mysqli->commit();
            flash_set('success', "🗑 Cliente excluído com sucesso!");
        } catch (mysqli_sql_exception $e) {
            $mysqli->rollback();
            flash_set('error', "❌ Erro ao excluir cliente: " . $e->getMessage());
        }
    }

    header("Location: clientes.php");
    exit;
}

// ---------- Buscar clientes ----------
$busca = isset($_GET["busca"]) ? trim($_GET["busca"]) : "";
if ($busca !== "") {
    $like = "%$busca%";
    $stmt = $mysqli->prepare("SELECT id, nome, numero FROM clientes WHERE nome LIKE ? OR numero LIKE ? ORDER BY id ASC");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $mysqli->query("SELECT id, nome, numero FROM clientes ORDER BY id ASC");
}

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta charset="UTF-8">
  <title>Gerenciar Clientes</title>
  <style>
    body {
      font-family: "Segoe UI", sans-serif;
      background: #add8ec;
      margin: 0;
      padding: 20px;
    }
    h1 {
      text-align: center;
      margin-bottom: 20px;
      font-weight: 600;
      color: #333;
    }

    .flash {
      max-width: 800px;
      margin: 0 auto 16px;
      padding: 12px 14px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      font-size: 14px;
    }
    .flash.success { background: #e8fff0; border: 1px solid #b8f1cc; color: #145a2a; }
    .flash.error   { background: #fff0f0; border: 1px solid #f4bcbc; color: #7a1b1b; }

    .search {
      text-align: center;
      margin: 20px 0;
    }
    .search input {
      padding: 10px;
      width: 280px;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 14px;
      max-width: 90%;
    }

    .card {
      background: #fff;
      border-radius: 10px;
      padding: 15px 20px;
      margin: 10px auto;
      max-width: 800px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .card form {
      display: flex;
      gap: 10px;
      flex: 1;
      align-items: center;
      flex-wrap: wrap;
    }
    .card input {
      padding: 8px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
      flex: 1;
      min-width: 120px;
    }
    .actions {
      display: flex;
      gap: 8px;
    }
    .actions button,
    .actions a {
      padding: 8px 12px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 14px;
      text-decoration: none;
      display: inline-block;
    }
    .edit { background: #ffc107; color: #fff; }
    .edit:hover { background: #e0a800; }
    .delete { background: #dc3545; color: #fff; }
    .delete:hover { background: #c82333; }

    .add-form {
      max-width: 800px;
      margin: 0 auto 30px;
      background: #fff;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .add-form h2 {
      margin-bottom: 15px;
      font-size: 18px;
      color: #333;
    }
    .add-form input {
      padding: 10px;
      margin: 8px 0;
      width: 100%;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
    }
    .add-form button {
      padding: 10px 15px;
      border: none;
      border-radius: 6px;
      background: #28a745;
      color: #fff;
      cursor: pointer;
      font-size: 15px;
    }
    .add-form button:hover { background: #1e7e34; }

    @media (max-width: 768px) {
      .card {
        flex-direction: column;
        align-items: stretch;
        gap: 12px;
      }
      .card form {
        flex-direction: column;
        align-items: stretch;
      }
      .card input {
        width: 100%;
      }
      .actions {
        justify-content: flex-end;
      }
    }
  </style>
</head>
<body>
  <h1>Gerenciar Clientes</h1>

  <?php if ($flash): ?>
    <div class="flash <?= htmlspecialchars($flash['type']) ?>">
      <?= htmlspecialchars($flash['msg']) ?>
    </div>
  <?php endif; ?>

  <div class="add-form">
    <h2>Adicionar Cliente</h2>
    <form method="post">
      <input type="text" name="nome" placeholder="Nome" required>
      <input type="text" name="numero" placeholder="Número (somente dígitos) (ex: 5512999999999)" required>
      <button type="submit" name="add">Adicionar</button>
    </form>
  </div>

  <div class="search">
    <form method="get">
      <input type="text" name="busca" placeholder="Buscar por nome ou número" value="<?= htmlspecialchars($busca) ?>">
    </form>
  </div>

  <?php while ($row = $result->fetch_assoc()):
    $numeroSemSufixo = str_replace("@s.whatsapp.net", "", $row["numero"]);
  ?>
    <div class="card">
      <form method="post">
        <input type="text" name="nome" value="<?= htmlspecialchars($row["nome"]) ?>" required>
        <input type="text" name="numero" value="<?= htmlspecialchars($numeroSemSufixo) ?>" required>
        <input type="hidden" name="id" value="<?= (int)$row["id"] ?>">
        <div class="actions">
          <button type="submit" name="edit" class="edit">Salvar</button>
          <a href="?delete=<?= (int)$row["id"] ?>" class="delete" onclick="return confirm('Excluir cliente?')">🗑</a>
        </div>
      </form>
    </div>
  <?php endwhile; ?>

</body>
</html>
