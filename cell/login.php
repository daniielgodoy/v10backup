<?php
// login.php - login da vitrine V10
session_start();

// Se já estiver logado, manda pra vitrine
if (!empty($_SESSION['usuario_logado']) && !empty($_SESSION['id'])) {
    header('Location: vitrine.php');
    exit;
}

$erro = "";

// Processa o POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['user'] ?? '');
    $senha   = $_POST['senha'] ?? '';

    if ($usuario === '' || $senha === '') {
        $erro = "Informe usuário e senha.";
    } else {
        // Conexão usando v10/mysqli.php
// Aponta para o arquivo novo que criamos dentro da pasta api
        require_once __DIR__ . '/api/conexao.php';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn->set_charset('utf8mb4');

        try {
            // Consulta simples: user + senha em texto puro
            $sql = "SELECT id, user 
                    FROM login_vitrine
                    WHERE user = ? AND senha = ?
                    LIMIT 1";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ss', $usuario, $senha);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($user = $result->fetch_assoc()) {
                // Login OK
                $_SESSION['usuario_logado'] = $user['user'];
                $_SESSION['id']             = $user['id'];

                // Cookies opcionais (se quiser manter padrão)
                setcookie('usuario_logado', $_SESSION['usuario_logado'], time() + (86400 * 30), '/');
                setcookie('usuario_id', $user['id'], time() + (86400 * 30), '/');

header('Location: ./'); // volta pra index sem mostrar index na URL
                exit;
            } else {
                $erro = "Usuário ou senha inválidos.";
            }

        } catch (Exception $e) {
            $erro = "Erro ao acessar o banco de dados.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <title>Entrar • Vitrine V10</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <!-- Fonte -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --bg-body: #070815;
      --card-bg: #101322;
      --card-border: #1c2032;
      --input-bg: #0c1020;
      --input-border: #262b40;
      --text-main: #f5f5ff;
      --text-soft: #a5aac7;
      --accent: #4f7cff;
      --accent-soft: rgba(79, 124, 255, 0.16);
      --error: #ff6b6b;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: radial-gradient(circle at top, #182035 0, #050610 65%);
      font-family: "Poppins", system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
      color: var(--text-main);
    }

    .auth-wrapper {
      width: 100%;
      max-width: 420px;
      padding: 1.5rem;
    }

    .auth-card {
      background: linear-gradient(145deg, rgba(255,255,255,0.02), rgba(0,0,0,0.5));
      border-radius: 18px;
      padding: 2.2rem 2rem 2rem;
      border: 1px solid rgba(255,255,255,0.04);
      box-shadow:
        0 22px 60px rgba(0,0,0,0.75),
        0 0 0 1px rgba(255,255,255,0.02);
      backdrop-filter: blur(16px);
    }

    .logo-area {
      display: flex;
      align-items: center;
      gap: 0.9rem;
      margin-bottom: 1.5rem;
    }

    .logo-badge {
      width: 46px;
      height: 46px;
      border-radius: 14px;
      background: rgba(255,255,255,0.02);
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      box-shadow: 0 10px 25px rgba(0,0,0,0.6);
    }

    .logo-badge img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
    }

    .logo-text-main {
      font-size: 1.05rem;
      font-weight: 600;
      letter-spacing: 0.05em;
      text-transform: uppercase;
    }

    .logo-text-sub {
      font-size: 0.75rem;
      color: var(--text-soft);
    }

    .auth-title {
      font-size: 1.45rem;
      font-weight: 600;
      margin-bottom: 0.3rem;
    }

    .auth-subtitle {
      font-size: 0.85rem;
      color: var(--text-soft);
      margin-bottom: 1.5rem;
    }

    .form-group {
      margin-bottom: 1rem;
    }

    label {
      display: block;
      font-size: 0.78rem;
      font-weight: 500;
      margin-bottom: 0.35rem;
      color: var(--text-soft);
    }

    .input-wrapper {
      position: relative;
    }

    .input-wrapper span.icon {
      position: absolute;
      left: 0.8rem;
      top: 50%;
      transform: translateY(-50%);
      font-size: 0.9rem;
      color: var(--text-soft);
    }

    input[type="text"],
    input[type="password"] {
      width: 100%;
      padding: 0.7rem 0.9rem 0.7rem 2.1rem;
      border-radius: 10px;
      border: 1px solid var(--input-border);
      background: var(--input-bg);
      color: var(--text-main);
      font-size: 0.85rem;
      outline: none;
      transition: border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
    }

    input[type="text"]::placeholder,
    input[type="password"]::placeholder {
      color: rgba(165,170,199,0.7);
    }

    input[type="text"]:focus,
    input[type="password"]:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 1px rgba(79,124,255,0.45);
      background: #0d1123;
    }

    .row-remember {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.2rem;
      font-size: 0.78rem;
      color: var(--text-soft);
      gap: 0.75rem;
    }

    .row-remember label span {
      margin-left: 0.35rem;
      cursor: pointer;
    }

    .row-remember input[type="checkbox"] {
      accent-color: var(--accent);
      cursor: pointer;
    }

    .btn-submit {
      width: 100%;
      padding: 0.75rem 1rem;
      border-radius: 999px;
      border: none;
      background: linear-gradient(135deg, #4f7cff, #8f5bff);
      color: #fff;
      font-weight: 600;
      font-size: 0.9rem;
      cursor: pointer;
      box-shadow:
        0 14px 35px rgba(0,0,0,0.75),
        0 0 0 1px rgba(255,255,255,0.05);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
      transition: transform 0.1s ease, box-shadow 0.1s ease, filter 0.1s ease;
    }

    .btn-submit span.icon {
      font-size: 1rem;
    }

    .btn-submit:hover {
      transform: translateY(-1px);
      filter: brightness(1.04);
      box-shadow:
        0 18px 45px rgba(0,0,0,0.85),
        0 0 0 1px rgba(255,255,255,0.05);
    }

    .btn-submit:active {
      transform: translateY(0);
      box-shadow:
        0 10px 25px rgba(0,0,0,0.7),
        0 0 0 1px rgba(255,255,255,0.05);
    }

    .auth-footer {
      margin-top: 1.2rem;
      text-align: center;
      font-size: 0.78rem;
      color: var(--text-soft);
    }

    .error-box {
      margin-bottom: 1rem;
      font-size: 0.78rem;
      color: var(--error);
      background: rgba(255, 107, 107, 0.08);
      border-radius: 10px;
      padding: 0.55rem 0.75rem;
      border: 1px solid rgba(255, 107, 107, 0.35);
    }

    @media (max-width: 480px) {
      .auth-card {
        padding: 1.8rem 1.4rem 1.5rem;
      }
    }
  </style>
</head>
<body>
  <div class="auth-wrapper">
    <div class="auth-card">
      <div class="logo-area">
        <div class="logo-badge">
          <img src="/v10/images/logo.png" alt="Logo V10">
        </div>
        <div>
          <div class="logo-text-main">Vitrine V10</div>
          <div class="logo-text-sub">Acesso à vitrine de celulares</div>
        </div>
      </div>

      <h1 class="auth-title">Entrar</h1>
      <p class="auth-subtitle">Use seu usuário e senha cadastrados na vitrine.</p>

      <?php if ($erro): ?>
        <div class="error-box">
          <?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <div class="form-group">
          <label for="user">Usuário</label>
          <div class="input-wrapper">
            <span class="icon">👤</span>
            <input
              type="text"
              id="user"
              name="user"
              placeholder="seu_usuario"
              required
              value="<?php echo htmlspecialchars($_POST['user'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
            >
          </div>
        </div>

        <div class="form-group">
          <label for="senha">Senha</label>
          <div class="input-wrapper">
            <span class="icon">🔒</span>
            <input
              type="password"
              id="senha"
              name="senha"
              placeholder="Sua senha"
              required
            >
          </div>
        </div>

        <div class="row-remember">
          <label>
            <input type="checkbox" name="lembrar" checked>
            <span>Manter conectado neste dispositivo</span>
          </label>
        </div>

        <button type="submit" class="btn-submit">
          <span class="icon">➡️</span>
          <span>Entrar</span>
        </button>
      </form>

      <div class="auth-footer">
        <span>Você será redirecionado para a página da vitrine ao entrar.</span>
      </div>
    </div>
  </div>
</body>
</html>
