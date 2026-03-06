<?php
// login.php - V10 OS
session_start();
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | V10 OS</title>
    <link rel="icon" href="./images/favicon2.ico">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* --- CÓPIA EXATA DAS VARIÁVEIS DA HOME --- */
        :root {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --primary: #38bdf8;
            --primary-dark: #0284c7;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border: #334155;
            --gradient-hero: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            --gradient-btn: linear-gradient(90deg, #0ea5e9, #2563eb);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--gradient-hero);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden; 
        }

        /* --- EFEITO DE FUNDO (ORB GLOW) --- */
        body::before {
            content: '';
            position: absolute;
            top: -10%; 
            right: -10%;
            width: 600px; 
            height: 600px;
            background: var(--primary);
            filter: blur(180px);
            opacity: 0.15;
            border-radius: 50%;
            z-index: 0;
            animation: pulseGlow 8s infinite alternate;
        }

        @keyframes pulseGlow {
            0% { opacity: 0.15; transform: scale(1); }
            100% { opacity: 0.25; transform: scale(1.1); }
        }

        /* --- CONTAINER CENTRAL --- */
        .login-wrapper {
            width: 100%;
            max-width: 440px;
            padding: 20px;
            z-index: 1; 
            animation: fadeUp 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* --- CARD DE LOGIN --- */
        .login-card {
            /* IMPORTANTE: position relative para ancorar a borda3d */
            position: relative; 
            background: rgba(30, 41, 59, 0.9); /* Um pouco mais opaco para esconder a linha da borda atrás */
            backdrop-filter: blur(12px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 40px 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            /* Garante que o conteúdo fique acima da borda3d */
            z-index: 10; 
        }

        /* --- BORDA 3D CORRIGIDA --- */
        .borda3d {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 2px solid var(--primary); /* Usa a cor primária */
            border-radius: 24px; /* Mesmo raio do card */
            
            /* O segredo: joga para trás e rotaciona */
            z-index: -1; 
            
            /* Glow bonito */
            box-shadow: 0 0 30px rgba(56, 189, 248, 0.3);
            pointer-events: none; /* Não atrapalha cliques */
            transition: transform 0.3s ease;
        }
        
        /* Efeito extra: Borda se mexe levemente ao passar o mouse no card
        .login-card:hover .borda3d {
            transform: rotate(-6deg) scale(1.05);
        }
 */
        .brand-area { text-align: center; margin-bottom: 30px; }
        .brand-logo { height: 50px; width: auto; margin-bottom: 15px; }
        h1 { font-family: 'Space Grotesk', sans-serif; font-size: 1.75rem; color: var(--text-main); margin-bottom: 5px; }
        p.subtitle { color: var(--text-muted); font-size: 0.95rem; }

        /* --- FORMULÁRIO --- */
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-size: 0.9rem; color: var(--text-muted); font-weight: 500; }
        .input-wrapper { position: relative; }

        input {
            width: 100%;
            padding: 14px 16px;
            background: #0f172a;
            border: 1px solid var(--border);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            outline: none;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }

        input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15); }

        .toggle-pass {
            position: absolute; right: 15px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--text-muted);
            cursor: pointer; font-size: 1rem; transition: color 0.2s;
        }
        .toggle-pass:hover { color: var(--text-main); }

        .options-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; font-size: 0.9rem; }
        .checkbox-container { display: flex; align-items: center; gap: 8px; cursor: pointer; color: var(--text-muted); user-select: none; }
        .checkbox-container input { width: auto; accent-color: var(--primary); }
        .forgot-link { color: var(--primary); text-decoration: none; font-weight: 500; transition: 0.2s; }
        .forgot-link:hover { text-decoration: underline; color: var(--primary-dark); }

        .btn-login {
            width: 100%; padding: 14px; background: var(--gradient-btn); color: white;
            border: none; border-radius: 12px; font-size: 1rem; font-weight: 600;
            cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;
            display: flex; justify-content: center; align-items: center; gap: 10px;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(14, 165, 233, 0.4); }
        .btn-login:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }

        .card-footer { margin-top: 25px; text-align: center; font-size: 0.95rem; color: var(--text-muted); border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px; }
        .card-footer a { color: var(--text-main); font-weight: 600; text-decoration: none; }
        .card-footer a:hover { color: var(--primary); }

        .alert-box {
            display: none; padding: 12px; border-radius: 8px;
            background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5; font-size: 0.9rem; margin-bottom: 20px;
            text-align: center; align-items: center; gap: 8px;
        }
        .alert-box.show { display: flex; justify-content: center; }

        .footer-copy { text-align: center; margin-top: 30px; color: var(--text-muted); font-size: 0.8rem; opacity: 0.5; }
    </style>
</head>
<body>

    <div class="login-wrapper">
        <div class="login-card">
            <div class="borda3d"></div>

            <div class="brand-area">
                <img src="images/v10os-brilho.svg" alt="V10 OS" class="brand-logo">
                <h1>Bem-vindo</h1>
                <p class="subtitle">Faça login para gerenciar sua assistência.</p>
            </div>

            <div id="alertMsg" class="alert-box">
                <i class="fa-solid fa-circle-exclamation"></i> <span id="msgText"></span>
            </div>

            <form id="formLogin">
                <div class="form-group">
                    <label for="user">E-mail ou Usuário</label>
                    <div class="input-wrapper">
                        <input type="text" id="user" name="identifier" placeholder="Ex: admin" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="pass">Senha</label>
                    <div class="input-wrapper">
                        <input type="password" id="pass" name="password" placeholder="••••••••" required>
                        <button type="button" class="toggle-pass" onclick="togglePass()">
                            <i class="fa-regular fa-eye-slash" id="iconPass"></i>
                        </button>
                    </div>
                </div>

                <div class="options-row">
                    <label class="checkbox-container">
                        <input type="checkbox" id="remember">
                        <span>Lembrar de mim</span>
                    </label>
                    <a href="#" class="forgot-link" onclick="alert('Entre em contato com o suporte para redefinir.'); return false;">Esqueceu a senha?</a>
                </div>

                <button type="submit" class="btn-login" id="btnSubmit">
                    <span>Entrar no Sistema</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <div class="card-footer">
                Não tem uma conta? <a href="home.php#planos">Assinar agora</a>
            </div>
        </div>
        
        <div class="footer-copy">
            &copy; <?= date('Y') ?> V10 OS. Todos os direitos reservados.
        </div>
    </div>

    <script>
        function togglePass() {
            const input = document.getElementById('pass');
            const icon = document.getElementById('iconPass');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        }

        document.getElementById('formLogin').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const user = document.getElementById('user').value;
            const pass = document.getElementById('pass').value;
            const remember = document.getElementById('remember').checked ? 1 : 0;
            
            const btn = document.getElementById('btnSubmit');
            const alertBox = document.getElementById('alertMsg');
            const msgText = document.getElementById('msgText');

            alertBox.classList.remove('show');
            const originalBtnContent = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Validando...';

            try {
                const response = await fetch('includes/auth_api.php?action=login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ identifier: user, password: pass, remember: remember })
                });

                const data = await response.json();

                if (data.ok) {
                    btn.innerHTML = '<i class="fa-solid fa-check"></i> Sucesso!';
                    btn.style.background = '#10b981'; 
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 500);
                } else {
                    throw new Error(data.error || 'Credenciais inválidas.');
                }

            } catch (error) {
                msgText.textContent = error.message;
                alertBox.classList.add('show');
                btn.disabled = false;
                btn.innerHTML = originalBtnContent;
                
                const card = document.querySelector('.login-card');
                card.animate([
                    { transform: 'translateX(0)' },
                    { transform: 'translateX(-5px)' },
                    { transform: 'translateX(5px)' },
                    { transform: 'translateX(0)' }
                ], { duration: 300 });
            }
        });
    </script>
</body>
</html>