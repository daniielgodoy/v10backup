<?php
session_start();

// ==========================================
// CONFIGURAÇÃO: SUA SENHA AQUI
// ==========================================
$SENHA_MESTRA = '123456'; 
// ==========================================

// Lógica de Logout
if (isset($_GET['sair'])) {
    session_destroy();
    header("Location: cadastro.php");
    exit;
}

// Lógica de Login
$erro = '';
if (isset($_POST['senha_login'])) {
    if ($_POST['senha_login'] === $SENHA_MESTRA) {
        $_SESSION['usuario_logado'] = true;
        header("Location: cadastro.php");
        exit;
    } else {
        $erro = 'Senha incorreta!';
    }
}

// Se NÃO estiver logado
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso Restrito</title>
    <link rel="shortcut icon" href="favicon2.ico" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; font-family: 'Inter', sans-serif; background: #f4f6f8; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .login-card { background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); width: 100%; max-width: 350px; text-align: center; }
        h2 { margin-top: 0; color: #333; }
        input { width: 100%; padding: 12px; margin: 15px 0; border: 2px solid #dfe4ea; border-radius: 8px; box-sizing: border-box; font-size: 1rem; }
        button { width: 100%; padding: 12px; background: #333; color: #fff; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; }
        button:hover { background: #000; }
        .error { color: red; font-size: 0.9rem; margin-bottom: 10px; display: block; }
    </style>
</head>
<body>
    <div class="login-card">
        <div style="font-size: 3rem; margin-bottom: 10px;">🔒</div>
        <h2>Área Restrita</h2>
        <form method="POST">
            <?php if($erro): ?><span class="error"><?= $erro ?></span><?php endif; ?>
            <input type="password" name="senha_login" placeholder="Digite a senha de acesso" autofocus required>
            <button type="submit">ENTRAR</button>
        </form>
    </div>
</body>
</html>
<?php
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro Turbo - Estoque</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f6f8; --card: #ffffff; --input-bg: #f9fafb; --border: #dfe4ea;
            --primary: #2ecc71; --primary-dark: #27ae60; --text: #2c3e50;
            --focus-border: #2ecc71;
        }
        body { margin: 0; padding: 20px; font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); }
        .container { max-width: 700px; margin: 0 auto; }
        .card { background: var(--card); padding: 30px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); border: 1px solid #eee; }
        
        .header-flex { display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; }
        h1 { margin: 0; color: #333; font-size: 1.6rem; letter-spacing: -0.5px; }
        .btn-logout { font-size: 0.8rem; color: #e74c3c; text-decoration: none; font-weight: 600; border: 1px solid #e74c3c; padding: 4px 10px; border-radius: 4px; }
        
        .status-badge { font-size: 0.85rem; background: #e0f7fa; color: #006064; padding: 6px 10px; border-radius: 6px; display: inline-block; margin-top: 5px; font-weight: 600; }

        /* GRIDS OTIMIZADAS */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        .form-grid-3 { display: grid; grid-template-columns: 1fr 1fr 0.8fr; gap: 15px; margin-bottom: 15px; }

        label { display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 6px; color: #444; text-transform: uppercase; letter-spacing: 0.5px; }
        
        /* Inputs maiores para facilitar clique/toque */
        input, select, textarea { 
            width: 100%; padding: 14px; border: 2px solid var(--border); border-radius: 8px; 
            background: var(--input-bg); font-size: 1rem; font-family: inherit; box-sizing: border-box; transition: 0.15s; 
        }
        
        /* Efeito de foco mais forte para saber onde está digitando */
        input:focus, select:focus, textarea:focus { 
            outline: none; border-color: var(--focus-border); background: #fff; 
            box-shadow: 0 4px 12px rgba(46, 204, 113, 0.15); transform: translateY(-1px);
        }

        .upload-area { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 25px; }
        .file-box { border: 2px dashed var(--border); border-radius: 8px; height: 90px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 0.7rem; color: #999; cursor: pointer; position: relative; overflow: hidden; background: #fff; transition: 0.2s; }
        .file-box:hover { background: #fafafa; border-color: #ccc; }
        .file-box input { position: absolute; top:0; left:0; width:100%; height:100%; opacity:0; cursor: pointer; }
        .file-box.has-file { border-color: var(--primary); color: var(--primary); background: #eafff2; font-weight: bold; }

        .btn-save { 
            width: 100%; padding: 18px; background: var(--primary); color: white; border: none; 
            border-radius: 10px; font-size: 1.2rem; font-weight: 700; cursor: pointer; 
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.4); transition: 0.2s; 
        }
        .btn-save:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 6px 20px rgba(46, 204, 113, 0.6); }

        .feedback-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255,255,255,0.95); display: flex; align-items: center; justify-content: center; flex-direction: column; z-index: 100; opacity: 0; pointer-events: none; transition: 0.2s; }
        .feedback-overlay.show { opacity: 1; pointer-events: all; }
        .check-icon { font-size: 5rem; color: var(--primary); margin-bottom: 10px; animation: popIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        
        @keyframes popIn { 0% { transform: scale(0); } 100% { transform: scale(1); } }

        /* Destaque para o Título */
        .titulo-input { font-size: 1.2rem; font-weight: 600; border-color: #b2bec3; }
        .titulo-input:focus { border-color: #0984e3; box-shadow: 0 4px 12px rgba(9, 132, 227, 0.2); }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="header-flex">
            <div>
                <h1>Cadastro Rápido ⚡</h1>
                <span class="status-badge" id="counter">Sessão atual: 0 itens</span>
            </div>
            <a href="?sair=true" class="btn-logout">Sair</a>
        </div>
        
        <form id="formCadastro">
            
            <div style="margin-bottom: 20px;">
                <label style="font-size: 0.9rem; color: #000;">1. Título do Produto</label>
                <input type="text" name="titulo" class="titulo-input move-next" placeholder="Digite o nome completo do produto..." autofocus autocomplete="off">
            </div>

            <div class="form-grid">
                <div>
                    <label>2. Personagem</label>
                    <input type="text" name="personagem" class="move-next" placeholder="Ex: Homem Aranha">
                </div>
                <div>
                    <label>3. Modelo</label>
                    <input type="text" name="modelo" class="move-next" placeholder="Ex: Rodinha 3D">
                </div>
            </div>

            <div class="form-grid-3">
                <div>
                    <label>4. Valor À Vista (R$)</label>
                    <input type="number" id="inpValor" name="valor" class="move-next" step="0.01" placeholder="0,00">
                </div>
                <div>
                    <label>5. Total Parc. (R$)</label>
                    <input type="number" id="inpParcelado" name="valor_parcelado" class="move-next" step="0.01" placeholder="Ex: 240.00">
                </div>
                <div>
                    <label>6. Parc.</label>
                    <input type="number" name="parcelas" class="move-next" value="3" min="1" max="12">
                </div>
            </div>

            <div class="form-grid">
                <div>
                    <label>7. Tipo</label>
                    <select name="tipo" class="move-next">
                        <option value="avulso">Avulso (Unitário)</option>
                        <option value="kit">Kit Completo</option>
                    </select>
                </div>
                <div>
                    <label>8. Estilo</label>
                    <select name="estilo" class="move-next">
                        <option value="rodinha">De Rodinha</option>
                        <option value="costas">De Costas</option>
                        <option value="outros">Outros</option>
                    </select>
                </div>
            </div>

            <div class="form-grid">
                <div>
                    <label>9. Cor Principal</label>
                    <input type="text" name="cor_1" class="move-next" placeholder="Ex: Preto">
                </div>
                <div>
                    <label>10. Cor Secundária</label>
                    <input type="text" name="cor_2" class="move-next" placeholder="Opcional">
                </div>
            </div>

            <div class="form-grid">
                <div>
                     <label>Quantidade</label>
                    <input type="number" name="quantidade" class="move-next" value="1">
                </div>
                 <div>
                      <label>Destaque</label>
                    <select name="destaque" class="move-next">
                        <option value="0">Normal</option>
                        <option value="1">⭐ Topo</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <label>Fotos (Clique para adicionar)</label>
                <div class="upload-area">
                    <div class="file-box" id="box1">
                        <span>📷 Capa</span>
                        <input type="file" name="foto1" accept="image/*" capture="environment" onchange="markFile(this, 'box1')">
                    </div>
                    <div class="file-box" id="box2">
                        <span>📷 Foto 2</span>
                        <input type="file" name="foto2" accept="image/*" capture="environment" onchange="markFile(this, 'box2')">
                    </div>
                    <div class="file-box" id="box3">
                        <span>📷 Foto 3</span>
                        <input type="file" name="foto3" accept="image/*" capture="environment" onchange="markFile(this, 'box3')">
                    </div>
                    <div class="file-box" id="box4">
                        <span>📷 Foto 4</span>
                        <input type="file" name="foto4" accept="image/*" capture="environment" onchange="markFile(this, 'box4')">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-save" tabindex="99">💾 SALVAR PRODUTO (ENTER)</button>
        </form>
    </div>
</div>

<div class="feedback-overlay" id="overlay">
    <div class="check-icon">✓</div>
    <h2>Salvo!</h2>
    <p>Pronto para o próximo...</p>
</div>

<script>
    let cadastradosCount = 0;
    const form = document.getElementById('formCadastro');
    const overlay = document.getElementById('overlay');
    const counterDisplay = document.getElementById('counter');
    const inputsMove = document.querySelectorAll('.move-next');
    const inpValor = document.getElementById('inpValor');
    const inpParcelado = document.getElementById('inpParcelado');

    // 1. LÓGICA DE NAVEGAÇÃO COM ENTER (SPEED RUN)
    inputsMove.forEach((input, index) => {
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault(); // Não envia o form
                const nextInput = inputsMove[index + 1];
                if (nextInput) {
                    nextInput.focus();
                } else {
                    // Se for o último input de texto, foca no botão de salvar
                    form.querySelector('.btn-save').focus();
                }
            }
        });
    });

    // 2. INDICADOR DE ARQUIVO
    window.markFile = function(input, boxId) {
        const box = document.getElementById(boxId);
        if(input.files && input.files[0]) {
            box.classList.add('has-file');
            box.querySelector('span').textContent = "OK";
        } else {
            box.classList.remove('has-file');
        }
    }

    // 3. ENVIO DO FORMULÁRIO
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('.btn-save');
        const originalText = btn.innerText;
        btn.innerText = "Salvando..."; btn.disabled = true;

        const formData = new FormData(form);

        try {
            const resp = await fetch('api/salvar_produto.php', { method: 'POST', body: formData });
            const json = await resp.json();

            if(json.success) {
                overlay.classList.add('show');
                cadastradosCount++;
                counterDisplay.innerText = `Sessão atual: ${cadastradosCount} itens`;

                setTimeout(() => {
                    overlay.classList.remove('show');
                    
                    form.reset();
                    // Limpa visual dos uploads
                    const spans = ["📷 Capa", "📷 Foto 2", "📷 Foto 3", "📷 Foto 4"];
                    document.querySelectorAll('.file-box').forEach((b, index) => {
                        b.classList.remove('has-file');
                        b.querySelector('span').textContent = spans[index];
                    });
                    
                    // VOLTA O FOCO PARA O TÍTULO IMEDIATAMENTE
                    document.querySelector('input[name="titulo"]').focus();
                    
                    btn.innerText = originalText; btn.disabled = false;
                }, 600); // Tempo mais curto para ser mais rapido
            } else {
                alert('Erro: ' + (json.error || 'Desconhecido'));
                btn.innerText = originalText; btn.disabled = false;
            }
        } catch (err) {
            console.error(err); alert('Erro de conexão.');
            btn.innerText = originalText; btn.disabled = false;
        }
    });
</script>

</body>
</html>