<?php
session_start();

// Se já estiver logado pela sessão ou cookie, manda direto para pedidos.php
if (isset($_SESSION['usuario_logado']) || !empty($_COOKIE['usuario_logado'])) {
    // Garante que a sessão seja restaurada a partir do cookie também
    if (!isset($_SESSION['usuario_logado']) && !empty($_COOKIE['usuario_logado'])) {
        $_SESSION['usuario_logado'] = $_COOKIE['usuario_logado'];
        $_SESSION['id'] = $_COOKIE['usuario_id'] ?? null;
    }
    header("Location: pedidos.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login V10</title>
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #add8ec;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 400px;
            margin: 50px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        div#img {
            text-align: center;
            color: #444;
            margin-bottom: 20px;
        }
        div#img img {
            width: 100%;
        }
        label {
            display: block;
            margin: 15px 0 5px;
            font-weight: bold;
        }
        input {
            width: 95%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        button {
            width: 100%;
            padding: 15px;
            background-color: #007BFF;
            color: white;
            font-size: 18px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <div id="img"><img src="v102.jpg" alt=""></div>
        <form action="login.php" method="POST">
            <label for="usuario">Usuário</label>
            <input type="text" id="usuario" name="usuario" required placeholder="Digite seu usuário">

            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" required placeholder="Digite sua senha">

            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>
