<?php
// home.php - V10 OS (Versão 3.4 - Clarity Update)
declare(strict_types=1);

require_once __DIR__ . '/includes/mysqli.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
if (isset($conn)) {
    $conn->set_charset('utf8mb4');
}

function format_price_br(int $cents): string {
    return 'R$ ' . number_format($cents / 100, 2, ',', '.');
}

// --- Carregamento de Planos ---
$plans = [];
try {
    if (isset($conn)) {
        // Ordena por preço (assumindo que o mensal é mais barato que o anual no valor total da transação)
        $sql = "SELECT id, code, name, description, price_cents, currency, interval_unit, interval_count 
                FROM plans WHERE price_cents > 0 ORDER BY price_cents ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $plans[] = $row;
        }
        $stmt->close();
    }
} catch (Throwable $e) {
    $plans = [];
}

// --- CONFIGURAÇÃO DE FUNCIONALIDADES ---
// Lista expandida apenas com sub-funções REAIS citadas no seu HTML (Sessão Funcionalidades)
$commonFeatures = [
    'Gestão de OS e Clientes',
    'Mensagens WhatsApp Automáticas',
    'Financeiro Completo',
    'Gestão de Equipe', // Solicitado
    'Relatórios Completos',
    'Assinatura Digital na OS',      // Recurso real citado no HTML
];

// --- CONFIGURAÇÃO EXPLÍCITA DOS NOMES E PERÍODOS ---
$staticPlans = [
    0 => [ // Primeiro plano (Mais barato/Mensal)
        'name' => 'Plano Mensal',
        'label_period' => '/mês',
        'icon' => 'fa-calendar-days',
        'highlight' => false,
        'features' => $commonFeatures
    ],
    1 => [ // Segundo plano (Mais caro/Anual)
        'name' => 'Plano Anual',
        'label_period' => '/ano',
        'icon' => 'fa-crown',
        'highlight' => true, 
        // Adiciona o Suporte Prioritário EXCLUSIVAMENTE neste plano
        'features' => array_merge($commonFeatures, ['Suporte Prioritário'])
    ],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V10 OS | Sistema para Assistência Técnica</title>
    <link rel="icon" href="./images/favicon2.ico">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        :root {
            /* Paleta Dark SaaS */
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --bg-card-hover: #334155;
            --primary: #38bdf8;
            --primary-dark: #0284c7;
            --primary-glow: rgba(56, 189, 248, 0.3);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border: #334155;
            
            --gradient-hero: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            --gradient-btn: linear-gradient(90deg, #0ea5e9, #2563eb);
        }

        html { scroll-behavior: smooth; }
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            line-height: 1.6;
            overflow-x: hidden;
        }

        h1, h2, h3, .brand { font-family: 'Space Grotesk', sans-serif; }
        a { text-decoration: none; color: inherit; transition: 0.3s; }
        ul { list-style: none; }

        /* --- Navbar --- */
        .navbar {
            position: fixed;
            top: 0; left: 0; width: 100%;
            padding: 1.2rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(12px);
            z-index: 1000;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            transition: all 0.3s ease;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .brand-logo {
            height: 50px;
            width: auto;
            display: block;
        }

        .nav-links { display: flex; gap: 2rem; align-items: center; }
        .nav-links a { font-weight: 500; font-size: 0.95rem; }
        .nav-links a:hover { color: var(--primary); transform: translateY(-2px); }
        
        .btn-login {
            border: 1px solid var(--border);
            padding: 0.5rem 1.5rem;
            border-radius: 8px;
            font-size: 0.9rem;
            background: rgba(255,255,255,0.05);
        }
        .btn-login:hover {
            background: rgba(255,255,255,0.1);
            border-color: var(--primary);
        }

        /* --- Hero Section --- */
        .hero {
            position: relative;
            min-height: 100vh;
            padding: 140px 5% 80px;
            background: var(--gradient-hero);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 50px;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -20%; right: -10%;
            width: 600px; height: 600px;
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

        .hero-content { flex: 1; max-width: 600px; z-index: 1; }

        .tag {
            display: inline-block;
            background: rgba(56, 189, 248, 0.1);
            color: var(--primary);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 20px;
            border: 1px solid rgba(56, 189, 248, 0.2);
        }

        .hero h1 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            line-height: 1.1;
            margin-bottom: 20px;
            background: linear-gradient(to right, #fff, #94a3b8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            font-size: 1.1rem;
            color: var(--text-muted);
            margin-bottom: 35px;
        }

        .hero-btns { display: flex; gap: 15px; }

        .btn-primary {
            background: var(--gradient-btn);
            color: white;
            padding: 14px 32px;
            border-radius: 8px;
            font-weight: 600;
            box-shadow: 0 10px 30px -10px var(--primary-dark);
            border: none;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .btn-primary:hover { transform: translateY(-4px); box-shadow: 0 20px 40px -10px var(--primary-dark); }

        .btn-outline {
            background: transparent;
            color: var(--text-main);
            border: 1px solid var(--border);
            padding: 14px 32px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
        }
        .btn-outline:hover { border-color: var(--primary); color: var(--primary); background: rgba(56,189,248,0.05); }

        .hero-image {
            flex: 1;
            z-index: 1;
            position: relative;
            display: flex;
            justify-content: center;
        }

        @keyframes floatMockup {
            0% { transform: perspective(1000px) rotateY(-5deg) rotateX(2deg) translateY(0px); }
            50% { transform: perspective(1000px) rotateY(-5deg) rotateX(2deg) translateY(-20px); }
            100% { transform: perspective(1000px) rotateY(-5deg) rotateX(2deg) translateY(0px); }
        }

        .mockup {
            width: 100%;
            max-width: 850px; 
            border-radius: 12px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255,255,255,0.1);
            background: #1e293b;
            animation: floatMockup 6s ease-in-out infinite;
            transition: transform 0.5s ease;
        }
        
        /* --- Features --- */
        .features { padding: 100px 5%; background: var(--bg-body); }
        .section-header { text-align: center; margin-bottom: 60px; max-width: 700px; margin-left: auto; margin-right: auto; }
        .section-header h2 { font-size: 2.5rem; margin-bottom: 15px; }
        .section-header p { color: var(--text-muted); }
        .feature-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; }
        
        .feature-card {
            background: var(--bg-card); padding: 30px; border-radius: 16px; border: 1px solid var(--border);
            transition: all 0.4s ease; position: relative; overflow: hidden;
        }
        .feature-card::after {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: radial-gradient(circle at top right, rgba(56, 189, 248, 0.1), transparent 40%);
            opacity: 0; transition: opacity 0.4s;
        }
        .feature-card:hover { border-color: var(--primary); transform: translateY(-10px); background: var(--bg-card-hover); }
        .feature-card:hover::after { opacity: 1; }
        .feature-icon {
            width: 50px; height: 50px; background: rgba(56, 189, 248, 0.1); border-radius: 10px;
            display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 1.5rem;
            margin-bottom: 20px; transition: transform 0.3s;
        }
        .feature-card:hover .feature-icon { transform: scale(1.1) rotate(5deg); }
        .feature-card h3 { margin-bottom: 10px; font-size: 1.25rem; }
        .feature-card p { color: var(--text-muted); font-size: 0.95rem; }

        /* --- Pricing --- */
        .pricing { 
            padding: 100px 5%; 
            background: linear-gradient(to bottom, var(--bg-body), #0b1120); 
        }

        .pricing-grid { 
            display: flex; 
            justify-content: center; 
            gap: 30px; 
            flex-wrap: wrap; 
            max-width: 1000px; 
            margin: 0 auto; 
        }

        .plan-card {
            background: var(--bg-card); 
            border-radius: 24px; 
            padding: 40px; 
            border: 1px solid var(--border);
            display: flex; 
            flex-direction: column; 
            position: relative; 
            transition: all 0.4s ease;
            flex: 1;
            min-width: 300px;
            max-width: 400px;
            box-shadow: 0 0 40px rgba(14, 165, 233, 0.1);
            cursor: default; 
        }

        .plan-card:hover { 
            transform: translateY(-10px) scale(1.05) !important; 
            border-color: rgba(56, 189, 248, 0.5);
            cursor: default;
            z-index: 10; 
        }

        .plan-card.highlight {
            background: linear-gradient(145deg, #1e293b, #0f172a); 
            box-shadow: 0 0 40px rgba(14, 165, 233, 0.1); 
            z-index: 2;
        }

        .plan-card.highlight:hover { 
            box-shadow: 0 0 50px rgba(14, 165, 233, 0.2);
        }

        .plan-header { margin-bottom: 30px; text-align: center; }
        
        .plan-icon { font-size: 2rem; color: var(--text-muted); margin-bottom: 15px; }
        .plan-card.highlight .plan-icon { color: var(--primary); }
        
        .plan-title { font-size: 1.8rem; font-weight: 700; margin-bottom: 10px; color: var(--primary); }
        
        .plan-price { font-size: 3rem; font-weight: 700; color: var(--text-main); }
        
        /* Ajuste do período para ficar bem visível */
        .plan-price span { 
            font-size: 1.2rem; 
            color: var(--text-muted); 
            font-weight: 600; 
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .plan-features { margin-bottom: 30px; flex: 1; }
        .plan-features li { margin-bottom: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 10px; font-size: 0.95rem; }
        .plan-features li i { color: var(--primary); font-size: 0.8rem; }

        .btn-plan {
            width: 100%; padding: 15px; border-radius: 12px; border: 1px solid var(--border);
            background: transparent; color: var(--text-main); font-weight: 600; cursor: pointer; transition: 0.3s;
        }
        .plan-card.highlight .btn-plan { background: var(--primary); border-color: var(--primary); color: white; }
        .btn-plan:hover { opacity: 0.9; transform: scale(1.02); }

        .popular-badge {
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--gradient-btn);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.4);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* --- Footer --- */
        .footer { padding: 60px 5%; border-top: 1px solid var(--border); text-align: center; color: var(--text-muted); font-size: 0.9rem; }

        /* --- Responsive --- */
        @media (max-width: 768px) {
            .navbar { padding: 1rem; }
            .nav-links { display: none; } 
            .hero { flex-direction: column; padding-top: 100px; text-align: center; }
            .hero-btns { justify-content: center; }
            .mockup { margin-top: 40px; transform: none; animation: none; }
            .plan-card.highlight { transform: scale(1); }
        }

        /* --- Modals --- */
        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px);
            display: flex; align-items: center; justify-content: center; z-index: 2000; padding: 20px;
            opacity: 0; pointer-events: none; transition: opacity 0.3s ease;
        }
        .modal-backdrop.show { opacity: 1; pointer-events: all; }
        .modal-content {
            background: var(--bg-card); border: 1px solid var(--border); width: 100%; max-width: 500px;
            border-radius: 20px; padding: 30px; position: relative; box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            transform: scale(0.9) translateY(20px); opacity: 0; transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .modal-backdrop.show .modal-content { transform: scale(1) translateY(0); opacity: 1; }
        .modal-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .modal-close {
            position: absolute; top: 20px; right: 20px; background: none; border: none; color: var(--text-muted);
            font-size: 1.5rem; cursor: pointer; transition: 0.2s;
        }
        .modal-close:hover { color: var(--text-main); transform: rotate(90deg); }
        .modal-body p { color: var(--text-muted); margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 0.9rem; color: var(--text-muted); }
        .form-group input {
            width: 100%; padding: 12px; background: #0f172a; border: 1px solid var(--border);
            border-radius: 8px; color: white; outline: none; transition: 0.3s;
        }
        .form-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.2); }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .modal-backdrop[hidden] { display: none !important; }
        .borda3d {
          position: fixed;
          width: 100%;
          height: 100%;
          border: 5px solid #2563eb;
          transform: scale(1.07) rotate(-3deg);
          z-index: -1;
          border-radius: 12px;
          box-shadow: 0 10px 100px -10px var(--primary-dark), inset 0 10px 100px -10px var(--primary-dark);
        }
    </style>
</head>
<body id="topo">

    <nav class="navbar" data-aos="fade-down" data-aos-duration="800">
        <div class="brand">
            <img src="images/v10os-brilho.svg" alt="V10 OS Logo" class="brand-logo">
        </div>
        <div class="nav-links">
            <a href="#topo">Início</a>
            <a href="#funcionalidades">Funcionalidades</a>
            <a href="#planos">Planos</a>
            <a href="login.php" class="btn-login">Login</a>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content" data-aos="fade-right" data-aos-duration="1000">
            <span class="tag" data-aos="zoom-in" data-aos-delay="200">Nova Versão 3.0</span>
            <h1 data-aos="fade-up" data-aos-delay="300">O Sistema Operacional da sua Assistência.</h1>
            <p data-aos="fade-up" data-aos-delay="500">Gerencie ordens de serviço, clientes, equipe e financeiro em um único lugar. O V10 OS transforma o caos da bancada em lucro organizado.</p>
            <div class="hero-btns" data-aos="fade-up" data-aos-delay="700">
                <a href="#planos" class="btn-primary">Ver Planos</a>
                <a href="#funcionalidades" class="btn-outline">Saiba Mais</a>
            </div>
        </div>
<div class="hero-image" data-aos="fade-left" data-aos-duration="1000" data-aos-delay="200">
    <div class="mockup">
      <div class="borda3d"></div>
        <img src="images/dash-painel.png" alt="Dashboard V10 OS" style="width: 100%; height: auto; display: block; border-radius: 12px;">
    </div>
</div>
    </section>

    <section id="funcionalidades" class="features">
        <div class="section-header" data-aos="fade-up">
            <h2>Tudo o que você precisa</h2>
            <p>Ferramentas poderosas desenvolvidas especificamente para o dia a dia de assistências técnicas.</p>
        </div>

        <div class="feature-grid">
            <div class="feature-card" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-icon"><i class="fa-solid fa-file-signature"></i></div>
                <h3>Ordens de Serviço</h3>
                <p>Crie e gerencie Ordens de Serviço de forma intuitiva. Adicione O.S em segundos e finalize o atendimento com assinatura digital — tudo digital, sem papel e sem complicações.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-icon"><i class="fa-brands fa-whatsapp"></i></div>
                <h3>Notificações WhatsApp</h3>
                <p>Ofereça uma experiência premium: seu cliente recebe atualizações em tempo real e acompanha cada etapa do reparo sem precisar perguntar.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-icon"><i class="fa-solid fa-chart-pie"></i></div>
                <h3>Relatórios & Financeiro</h3>
                <p>Transforme suas ordens de serviço em dados estratégicos. Acesse relatórios detalhados sobre a maioria das suas operações e identifique onde estão seus melhores resultados.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="400">
                <div class="feature-icon"><i class="fa-solid fa-users"></i></div>
                <h3>Gestão de Equipe</h3>
                <p>Gestão segura e transparente: automatize o cálculo de comissões, defina níveis de acesso para sua equipe e acompanhe cada alteração no sistema com o log de auditoria</p>
            </div>
        </div>
    </section>

    <section id="planos" class="pricing">
        <div class="section-header" data-aos="fade-up">
            <h2>Planos Transparentes</h2>
            <p>Escolha a opção que melhor se adapta ao tamanho da sua assistência.</p>
        </div>

        <div class="pricing-grid">
            <?php if (empty($plans)): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 40px; background: var(--bg-card); border-radius: 12px;" data-aos="zoom-in">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size: 2rem; color: #f59e0b; margin-bottom: 10px;"></i>
                    <p>Nenhum plano cadastrado no banco de dados.</p>
                </div>
            <?php else: ?>
<?php foreach ($plans as $index => $plan): 
    $price = $plan['price_cents'];
    
    // Configurações forçadas do array estático para garantir MENSAL vs ANUAL
    $name = $staticPlans[$index]['name'] ?? $plan['name'];
    $intervalLabel = $staticPlans[$index]['label_period'] ?? '';
    
    $isHighlight = $staticPlans[$index]['highlight'] ?? false;
    $features = $staticPlans[$index]['features'] ?? ['Acesso Completo'];
    $icon = $staticPlans[$index]['icon'] ?? 'fa-box';
    $delay = ($index + 1) * 150;
    
    $planDataJson = htmlspecialchars(json_encode([
        'id' => $plan['id'], 'name' => $plan['name'], 'price' => format_price_br((int)$price), 'code' => $plan['code']
    ]), ENT_QUOTES, 'UTF-8');
?>
    <div class="plan-card <?= $isHighlight ? 'highlight' : '' ?>" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
        
        <?php if($isHighlight): ?>
            <div class="popular-badge">Mais Econômico</div>
        <?php endif; ?>

        <div class="plan-header">
            <div class="plan-icon"><i class="fa-solid <?= $icon ?>"></i></div>
            <h3 class="plan-title"><?= htmlspecialchars($name) ?></h3>
            <div class="plan-price"><?= format_price_br((int)$price) ?> <span><?= $intervalLabel ?></span></div>
        </div>
        
        <ul class="plan-features">
            <?php foreach ($features as $f): ?>
                <li><i class="fa-solid fa-check"></i> <?= $f ?></li>
            <?php endforeach; ?>
        </ul>
        
        <button class="btn-plan js-select-plan" data-plan="<?= $planDataJson ?>">
            <?= $isHighlight ? 'Assinar Agora' : 'Assinar Agora' ?>
        </button>
    </div>
<?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <footer class="footer" data-aos="fade-in">
        <p>&copy; <?= date('Y') ?> V10 OS - Sistema de Gestão Inteligente. Todos os direitos reservados.</p>
    </footer>

    <div class="modal-backdrop" id="modalConfirm">
        <div class="modal-content">
            <button class="modal-close" id="closeConfirm">&times;</button>
            <div class="modal-header"><h2>Confirmar Plano</h2></div>
            <div class="modal-body">
                <p>Você selecionou o <strong id="lblPlanName" style="color: var(--primary)"></strong>.</p>
                <p style="font-size: 1.5rem; font-weight: 700; color: white;" id="lblPlanPrice"></p>
                <p style="font-size: 0.9rem;">O acesso é liberado imediatamente após o pagamento.</p>
            </div>
            <div class="modal-footer">
                <button class="btn-outline" style="padding: 10px 20px; border:none; color: var(--text-muted);" id="btnCancelConfirm">Cancelar</button>
                <button class="btn-primary" id="btnGoToRegister">Continuar</button>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="modalRegister">
        <div class="modal-content">
            <button class="modal-close" id="closeRegister">&times;</button>
            <div class="modal-header"><h2>Crie sua Conta</h2><p style="font-size: 0.9rem; margin-top: 5px;">Dados para acesso administrativo.</p></div>
            <form action="includes/stripe_checkout.php" method="POST" id="formCheckout">
                <input type="hidden" name="plan_id" id="inputPlanId">
                <input type="hidden" name="plan_code" id="inputPlanCode">
                <div class="modal-body" style="margin-top: 20px;">
                    <div class="form-group"><label>Nome Completo</label><input type="text" name="customer_name" required placeholder="Seu nome"></div>
                    <div class="form-group"><label>E-mail (Login)</label><input type="email" name="customer_email" required placeholder="seu@email.com"></div>
                    <div class="form-group"><label>Nome da Loja</label><input type="text" name="shop_name" placeholder="Ex: Tech Fix"></div>
                    <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div><label>Senha</label><input type="password" name="customer_password" required minlength="6"></div>
                        <div><label>Confirmar</label><input type="password" name="customer_password_confirm" required minlength="6"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline" id="btnBackToConfirm">Voltar</button>
                    <button type="submit" class="btn-primary">Ir para Pagamento <i class="fa-solid fa-lock"></i></button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ once: true, offset: 100, easing: 'ease-out-cubic' });

        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.style.display = 'flex';
            setTimeout(() => { modal.classList.add('show'); }, 10);
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            modal.classList.remove('show');
            setTimeout(() => { modal.style.display = 'none'; }, 300);
        }

        const modalConfirmId = 'modalConfirm';
        const modalRegisterId = 'modalRegister';
        let selectedPlan = null;

        document.getElementById(modalConfirmId).style.display = 'none';
        document.getElementById(modalRegisterId).style.display = 'none';

        document.querySelectorAll('.js-select-plan').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const data = JSON.parse(btn.dataset.plan);
                selectedPlan = data;
                // Ajuste aqui para pegar o nome correto do visual (Mensal/Anual)
                // Como o data.name vem do banco, e o visual vem do PHP static, 
                // para o modal ficar perfeito, idealmente passariamos o nome visual.
                // Mas vamos manter o do banco para integridade ou usar o texto do card.
                const cardTitle = btn.closest('.plan-card').querySelector('.plan-title').textContent;
                
                document.getElementById('lblPlanName').textContent = cardTitle;
                document.getElementById('lblPlanPrice').textContent = data.price;
                document.getElementById('inputPlanId').value = data.id;
                document.getElementById('inputPlanCode').value = data.code;
                openModal(modalConfirmId);
            });
        });

        document.getElementById('closeConfirm').onclick = () => closeModal(modalConfirmId);
        document.getElementById('btnCancelConfirm').onclick = () => closeModal(modalConfirmId);
        document.getElementById('btnGoToRegister').onclick = () => {
            closeModal(modalConfirmId);
            setTimeout(() => { openModal(modalRegisterId); }, 300);
        };
        document.getElementById('closeRegister').onclick = () => closeModal(modalRegisterId);
        document.getElementById('btnBackToConfirm').onclick = () => {
            closeModal(modalRegisterId);
            setTimeout(() => { openModal(modalConfirmId); }, 300);
        };
        document.getElementById('formCheckout').onsubmit = (e) => {
            const p1 = document.querySelector('[name="customer_password"]').value;
            const p2 = document.querySelector('[name="customer_password_confirm"]').value;
            if(p1 !== p2) { e.preventDefault(); alert('As senhas não coincidem!'); }
        };
        window.onclick = (e) => {
            if (e.target.id == modalConfirmId) closeModal(modalConfirmId);
            if (e.target.id == modalRegisterId) closeModal(modalRegisterId);
        };
    </script>
</body>
</html>