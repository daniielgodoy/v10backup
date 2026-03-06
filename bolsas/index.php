<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <title>Vitrine Kids - Bolsas Escolares</title>
  
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <link rel="shortcut icon" href="faviconbolsas.ico" type="image/x-icon">

  <link id="themeStylesheet" rel="stylesheet" href="vitrine_celulares_light.css"><link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

  <style>
    /* --- VARIÁVEIS --- */
    :root {
        --bg-loading: #f0f0f0;
    }
    [data-theme="dark"] {
        --bg-loading: #2c2c2c;
    }

    /* --- ANIMAÇÃO DE LOADING (SPINNER) --- */
    .spinner-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 4rem 0;
        width: 100%;
        grid-column: 1 / -1; /* Ocupa toda a largura do grid */
    }
    .spinner {
        width: 40px;
        height: 40px;
        border: 4px solid rgba(0,0,0,0.1);
        border-left-color: var(--primary);
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    @keyframes spin { 100% { transform: rotate(360deg); } }

    /* --- ANIMAÇÃO FADE-IN (ENTRADA SUAVE) --- */
    .fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
        opacity: 0;
        transform: translateY(20px);
    }
    @keyframes fadeInUp {
        to { opacity: 1; transform: translateY(0); }
    }

    /* --- ESTILOS GERAIS --- */
    header.topbar .logo-area { display: flex; align-items: center; gap: 0.75rem; }
    header.topbar .logo-area .logo-badge {
      width: 44px; height: 44px; border-radius: 12px; padding: 0;
      background: transparent !important; box-shadow: none !important;
      display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0;
    }
    header.topbar .logo-area .logo-badge img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .product-battery { display: none !important; }

    /* --- BADGES --- */
    .badge-kit {
      position: absolute; bottom: 8px; right: 8px;
      background-color: #8e44ad; color: #fff;
      font-size: 0.7rem; font-weight: 700;
      padding: 4px 8px; border-radius: 6px;
      z-index: 2; box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    /* --- TAGS FILTER --- */
    .filter-tags-container { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .filter-tag-btn {
      background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main);
      padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; cursor: pointer; transition: all 0.2s;
    }
    .filter-tag-btn:hover { border-color: var(--primary); }
    .filter-tag-btn.active { background: rgba(125, 250, 125, 1); color: #fff; border-color: var(--primary); }

    /* --- FULLSCREEN OVERLAY --- */
    .fullscreen-overlay {
      display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
      background: rgba(0,0,0,0.95); z-index: 99999;
      justify-content: center; align-items: center;
      flex-direction: column; touch-action: none; overflow: hidden;
    }
    .fullscreen-overlay.open { display: flex; animation: fadeIn 0.3s forwards; }
    .fullscreen-overlay img {
      max-width: 95%; max-height: 85vh; object-fit: contain; border-radius: 8px;
      box-shadow: 0 0 20px rgba(0,0,0,0.5);
      transition: transform 0.1s linear; transform-origin: center center;
    }
    .fullscreen-close {
      position: absolute; top: 20px; right: 20px;
      color: #fff; font-size: 2rem; cursor: pointer;
      background: rgba(255,255,255,0.1); width: 50px; height: 50px;
      border-radius: 50%; display: flex; align-items: center; justify-content: center;
      z-index: 100000;
    }
    #modalVisual img { cursor: zoom-in; }

    /* --- CSS DO CARD E IMAGEM --- */
    .product-card {
        cursor: pointer;
        transition: transform 0.2s;
        display: flex;
        flex-direction: column;
        height: 100%;
        background: var(--bg-card); 
        border: 1px solid var(--border-color);
        border-radius: 12px;
        overflow: hidden;
        position: relative;
    }
    .product-card:hover { transform: translateY(-2px); }

/* --- SUBSTITUA O BLOCO ANTERIOR POR ESTE --- */

    .product-image-wrapper {
        margin: 0; /* Remove o espaço branco em volta */
        width: 100%; /* Ocupa a largura total do card */
        padding-top: 100%; /* Mantém o formato quadrado */
        background: #fff;
        border-radius: 10px; /* Remove o arredondamento interno */
        /* Adiciona uma linha sutil para separar a imagem do título abaixo */
        border-bottom: 1px solid #eef2f5; 
        position: relative; overflow: hidden;
    }

    .product-image-wrapper img {
        position: absolute; top: 0; left: 0; width: 100%; height: 100%;
        /* AQUI ESTÁ O SEGREDO: Mudei de 'contain' para 'cover'.
           Isso força a imagem a preencher todo o espaço disponível. */
        object-fit: cover; 
        transition: transform 0.3s;
    }
    /* ----------------------------------------- */
    .product-image-wrapper::after {
        content: "";
        position: absolute;
        top: 50%; left: 50%;
        width: 24px; height: 24px;
        margin-left: -12px; margin-top: -12px;
        border: 2px solid #ccc;
        border-top-color: #888;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
        z-index: 0;
    }

    
    .product-image-wrapper img.loaded { opacity: 1; }

    .product-title {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin-bottom: 0.5rem;
        font-weight: 600;
        line-height: 1.3;
        min-height: 2.6em;
        margin-top: 10px;
        padding: 0 10px;
    }

    .product-meta { padding: 0 10px; margin-bottom: 5px; font-size: 0.85rem; color: var(--text-muted); }

    /* --- PREÇOS --- */
    .product-price {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 2px;
        margin-top: auto; 
        padding: 0.5rem 10px;
    }
    .price-row-cash {
        display: flex;
        align-items: baseline;
        gap: 5px;
        font-weight: 700;
        color: var(--primary); 
        font-size: 1.1rem;
    }
    .price-row-cash small { font-size: 0.7em; }
    .price-tag-cash {
        font-size: 0.75rem;
        font-weight: 400;
        color: #27ae60; 
        background: rgba(39, 174, 96, 0.1);
        padding: 2px 6px;
        border-radius: 4px;
    }
    .price-row-installments {
        font-size: 0.8rem;
        color: var(--text-muted);
        font-weight: 500;
    }
    .price-row-installments strong, .price-row-installments b{ color: var(--text-main); }
    
/* --- NOVOS BOTÕES AMIGÁVEIS (CORRIGIDO COR DO TEXTO) --- */
    .card-footer { padding: 0 15px 15px; }
    
    .card-footer-right { 
        display: flex; 
        gap: 10px; 
    }
    
    .btn {
        flex: 1; 
        border: none; 
        padding: 10px 8px; 
        border-radius: 14px; 
        font-family: var(--font-title); 
        font-weight: 700; 
        cursor: pointer; 
        text-transform: uppercase; 
        font-size: 0.8rem;
        
        /* ADICIONADO: Força a cor branca na base */
        color: #ffffff !important; 
        
        display: flex; 
        align-items: center; 
        justify-content: center;
        gap: 6px;
        position: relative;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
    }

    /* Efeito de brilho */
    .btn::after {
        content: '';
        position: absolute;
        top: 0; left: -120%;
        width: 100%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
        transform: skewX(-20deg);
        transition: 0.5s;
    }
    .btn:hover::after { left: 120%; transition: 0.5s ease-in-out; }

    /* Estado Hover Geral */
    .btn:hover { 
        transform: translateY(-4px) scale(1.02); 
        color: #ffffff !important; /* Garante branco no hover também */
    }
    
    .btn:active { transform: translateY(0); box-shadow: none !important; }

    /* --- CORES ESPECÍFICAS (COM !IMPORTANT) --- */

    /* BOTÃO VER */
    .btn-primary { 
        background: var(--secondary); 
        color: #ffffff !important; /* FORÇA BRUTA NO BRANCO */
        box-shadow: 0 4px 10px rgba(78, 205, 196, 0.4); 
        border-bottom: 3px solid rgba(0,0,0,0.1); 
    }
    .btn-primary:hover {
        background: #46b8b0;
        box-shadow: 0 8px 15px rgba(78, 205, 196, 0.6);
        color: #ffffff !important;
    }

    /* BOTÃO WHATSAPP */
    .btn-whatsapp { 
        background: #25D366; 
        color: #ffffff !important; /* FORÇA BRUTA NO BRANCO */
        box-shadow: 0 4px 10px rgba(37, 211, 102, 0.4);
        border-bottom: 3px solid rgba(0,0,0,0.1);
    }
    .btn-whatsapp:hover {
        background: #22c35e;
        box-shadow: 0 8px 15px rgba(37, 211, 102, 0.6);
        color: #ffffff !important;
    }
    /* --- HEADER DA VITRINE (AJUSTADO) --- */
    .content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap; /* Quebra linha no mobile se precisar */
        gap: 10px;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid var(--border-color);
    }
    .content-header-title {
        white-space: nowrap;
    }

    /* --- PAGINAÇÃO (GERAL) --- */
    .pagination-container {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 5px;
        margin: 1.5rem 0;
        flex-wrap: wrap;
    }
    .page-btn {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        color: var(--text-main);
        min-width: 36px; height: 36px;
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        cursor: pointer; font-weight: 600;
        font-family: 'Inter', sans-serif;
        transition: all 0.2s;
    }
    .page-btn:hover:not(:disabled) { border-color: var(--primary); color: var(--primary); }
    
    .page-btn:disabled { opacity: 0.5; cursor: not-allowed; }

    /* --- PAGINAÇÃO ATIVA (CORRIGIDO PARA ALTO CONTRASTE) --- */
    .page-btn.active {
        background-color: #007bff; /* Azul forte para modo claro */
        color: #fff;
        border-color: #007bff;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(0,123,255,0.4);
        transform: scale(1.05); /* Leve aumento para destaque */
        z-index: 1;
    }
    /* Sobrescrita para Modo Escuro */
    [data-theme="dark"] .page-btn.active {
        background-color: #ffffff; /* Fundo branco no escuro */
        color: #000000;            /* Texto preto */
        border-color: #ffffff;
        box-shadow: 0 0 8px rgba(255,255,255,0.5); /* Glow branco */
    }

    /* --- PAGINAÇÃO TOPO (COMPACTA) --- */
    #paginationTop {
        margin: 0 1rem; /* Remove margem vertical */
        padding: 0;
        flex: 1; /* Ocupa o espaço central */
    }
    #paginationTop .page-btn {
        min-width: 30px; 
        height: 30px;
        font-size: 0.8rem;
        border-radius: 6px;
    }
/* --- ANIMAÇÃO DE INTRODUÇÃO (SPLASH SCREEN) --- */
    .intro-overlay {
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        z-index: 999999; /* Fica acima de tudo */
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        transition: opacity 0.8s ease-out, visibility 0.8s;
    }

    /* Classe para esconder a intro */
    .intro-overlay.hide {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }

/* ... outros estilos acima ... */

    .intro-content {
        text-align: center;
        padding: 20px;
        /* Adicionei um max-width para garantir que não estoure em telas muito pequenas */
        max-width: 90%; 
    }

    .intro-logo {
        /* ALTERADO AQUI: De 120px para 220px */
        width: 220px; 
        height: auto;
        margin-bottom: 20px;
        opacity: 0;
        transform: scale(0.5);
        animation: logoPopIn 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }

    /* ... restante do CSS ... */

    .intro-text {
        opacity: 0;
        transform: translateY(20px);
        animation: textSlideUp 0.8s ease-out 0.5s forwards; /* Começa 0.5s depois da logo */
    }

    .intro-title {
        font-family: 'Poppins', sans-serif;
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary, #333);
        margin: 0;
        line-height: 1.2;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .intro-subtitle {
        font-family: 'Inter', sans-serif;
        font-size: 1.1rem;
        color: #555;
        margin-top: 10px;
        font-weight: 500;
    }

    /* Keyframes */
    @keyframes logoPopIn {
        to { opacity: 1; transform: scale(1); }
    }
    @keyframes textSlideUp {
        to { opacity: 1; transform: translateY(0); }
    }
    /* --- SELO DE DESTAQUE (Estrela Premium / Adesivo) --- */
    .badge-highlight {
      position: absolute;
      top: -4px;  /* Sobe um pouquinho para ficar bem na borda */
      left: 8px;
      z-index: 5;
      
      /* Esconde o texto, mostra só o ícone */
      font-size: 0; 
      color: transparent;
      background: transparent;
      padding: 0;
      border: none;
      box-shadow: none;
    }

    .badge-highlight::before {
      content: '★'; 
      font-size: 2.4rem; /* Tamanho generoso */
      color: #ffc107;    /* Amarelo Ouro Vibrante */
      
      /* O SEGREDO DA BELEZA: 
          As primeiras sombras criam uma borda branca sólida (efeito sticker).
          A última sombra cria a profundidade no fundo. */
      text-shadow: 
        0px 0px 3px #ffffff, 
        0px 0px 3px #ffffff, 
        0px 2px 6px rgba(0,0,0,0.4);
        
      /* Garante visibilidade */
      visibility: visible;
      
      /* Um leve filtro para deixar a cor mais "quente" */
      filter: drop-shadow(0 0 1px rgba(255, 193, 7, 0.5));
    }
    
  </style>
  <style>
    /* --- VARIÁVEIS DO TEMA (PALETA INFANTIL VIBRANTE) --- */
    :root {
        --bg-body: #f7f9fc;
        --bg-loading: #f0f8ff; 
        --primary: #FF6B6B;    /* Vermelho Salmão (Destaque principal) */
        --secondary: #4ECDC4;  /* Turquesa (Botões e detalhes) */
        --accent: #FFE66D;     /* Amarelo (Estrelas e Alertas) */
        --text-main: #2D3436;
        --text-muted: #636e72;
        --bg-card: #ffffff;
        --border-color: #dfe6e9;
        
        /* Fontes Específicas */
        --font-title: 'Fredoka', sans-serif; /* Fonte gordinha para títulos */
        --font-body: 'Nunito', sans-serif;   /* Fonte legível para textos */
    }

    /* --- GERAL --- */
    body {
        font-family: var(--font-body);
        background-color: var(--bg-body);
        color: var(--text-main);
        /* Padrão de bolinhas (Polka Dots) suave no fundo */
        background-image: radial-gradient(#dbe9f6 2px, transparent 2px);
        background-size: 20px 20px;
    }

    h1, h2, h3, button, .logo-main, .price-row-cash {
        font-family: var(--font-title); /* Aplica a fonte divertida nos destaques */
        letter-spacing: 0.5px;
    }

    /* --- NAVBAR (ESTILO NUVEM/ARREDONDADO) --- */
    header.topbar {
        background: #ffffff;
        border-bottom: 3px solid #eef2f5;
        border-radius: 0 0 30px 30px; /* Arredonda apenas embaixo */
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        padding: 1rem;
        position: sticky; top: 0; z-index: 100;
        display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap;
    }

    /* Logo Badge */
    header.topbar .logo-area .logo-badge {
        width: 50px; height: 50px; 
        border-radius: 50%; 
        background: #fff; 
        border: 2px solid var(--secondary); /* Borda colorida */
        padding: 5px;
        display: flex; align-items: center; justify-content: center;
    }

    /* Barra de Busca (Pílula) */
    .search-wrapper {
        flex: 1; max-width: 500px;
        background: #f1f2f6;
        border-radius: 50px;
        border: 2px solid transparent;
        display: flex; align-items: center; padding: 5px 20px;
        transition: 0.3s;
    }
    .search-wrapper:focus-within {
        background: #fff;
        border-color: var(--secondary);
        box-shadow: 0 0 0 4px rgba(78, 205, 196, 0.2);
    }
    .search-wrapper input {
        border: none; background: transparent; width: 100%; padding: 8px; outline: none;
        font-family: var(--font-body); font-weight: 600; color: var(--text-main);
    }

    /* --- CARD DE PRODUTO (EFEITO ADESIVO 3D) --- */
    .product-card {
        cursor: pointer;
        background: #fff;
        /* O Segredo do estilo Sticker: Borda grossa + Sombra sólida */
        border: 2px solid #eef2f5;
        border-radius: 25px;
        box-shadow: 0 6px 0 #eef2f5; /* Sombra sólida cinza */
        margin-bottom: 10px; /* Espaço para a sombra não encostar */
        transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275); /* Efeito elástico */
        display: flex; flex-direction: column; overflow: hidden; position: relative;
    }

    .product-card:hover {
        transform: translateY(-6px); /* Sobe quando passa o mouse */
        border-color: var(--secondary);
        box-shadow: 0 10px 0 var(--secondary); /* A sombra fica colorida */
    }
    .product-image-wrapper {
        position: relative;
        width: 100%;
        padding-top: 125%; 
        background: var(--bg-loading);
        overflow: hidden;
    }
    
    .product-image-wrapper::after {
        content: "";
        position: absolute;
        top: 50%; left: 50%;
        width: 24px; height: 24px;
        margin-left: -12px; margin-top: -12px;
        border: 2px solid #ccc;
        border-top-color: #888;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
        z-index: 0;
    }

    .product-image-wrapper img {
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        object-fit: cover; 
        object-position: center center;
        opacity: 0; 
        transition: opacity 0.5s ease-in;
        z-index: 1; 
        background: var(--bg-card); 
    }
    
    .product-image-wrapper img.loaded { opacity: 1; }

    .product-title {
        padding: 0 15px; margin-top: 5px;
        font-size: 1.1rem; color: var(--text-main);
        line-height: 1.3; height: 2.6em; overflow: hidden;
    }
    .product-meta { padding: 0 15px; font-size: 0.85rem; color: var(--text-muted); font-weight: 700; }

    /* Preços */
    .product-price { padding: 10px 15px; margin-top: auto;}
    .price-row-cash { 
        color: var(--primary); font-size: 1.5rem; font-weight: 800; 
        text-shadow: 1px 1px 0 rgba(0,0,0,0.05);
    }
    .price-tag-cash {
        background: #dff9fb; color: #22a6b3; 
        font-size: 0.7rem; padding: 4px 8px; border-radius: 12px; 
        vertical-align: middle; text-transform: uppercase; font-weight: 700;
    }
    
/* --- BOTÕES DO CARD (COM EFEITO PULO) --- */
    .card-footer { 
        padding: 0 15px 15px; 
    }
    
    .card-footer-right { 
        display: flex; 
        gap: 8px; 
    }
    
    .btn {
        flex: 1; 
        border: none; 
        padding: 10px; 
        border-radius: 50px; /* Formato Pílula */
        font-family: var(--font-title); 
        font-weight: 700; 
        cursor: pointer; 
        text-transform: uppercase; 
        font-size: 0.8rem;
        
        display: flex; 
        align-items: center; 
        justify-content: center;
        gap: 6px; /* Espaço entre ícone e texto */
        
        /* A MÁGICA DO PULO: Transição elástica */
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.3s;
        position: relative;
    }

    /* O QUE FAZ SUBIR (HOVER) */
    .btn:hover { 
        /* Sobe 4 pixels e aumenta levemente */
        transform: translateY(-4px) scale(1.02); 
        z-index: 2;
    }
    
    /* Quando clica, ele desce */
    .btn:active { 
        transform: translateY(0); 
        box-shadow: none !important; 
    }
    
    /* --- CORES ESPECÍFICAS --- */

    /* Botão Ver (Cinza/Azulado ou sua cor secundária) */
    .btn-primary { 
        background: var(--secondary); 
        color: #fff; 
        box-shadow: 0 4px 0 rgba(0,0,0,0.1); 
    }
    .btn-primary:hover {
        background: #46b8b0; /* Um tom levemente mais claro/escuro no hover */
        box-shadow: 0 8px 10px rgba(78, 205, 196, 0.4); /* Sombra difusa colorida */
    }

    /* Botão WhatsApp (Verde Oficial) */
    .btn-whatsapp { 
        background: #25D366; 
        color: #fff; 
        box-shadow: 0 4px 0 rgba(0,0,0,0.1); 
    }
    .btn-whatsapp:hover {
        background: #20bd5a; 
        box-shadow: 0 8px 10px rgba(37, 211, 102, 0.4); /* Sombra difusa verde */
        
    }

    /* --- BADGES E ETIQUETAS --- */
    .badge-kit {
        position: absolute; bottom: 10px; right: 10px;
        background: var(--primary); color: #fff;
        font-family: var(--font-title); font-size: 0.8rem; padding: 5px 12px;
        border-radius: 20px;
        transform: rotate(-5deg); /* Tortinho para parecer adesivo colado */
        box-shadow: 0 3px 0 #c0392b; z-index: 2;
    }
    
    .badge-highlight {
        font-family: var(--font-title);
        background: transparent; color: transparent; /* Apenas o ícone CSS abaixo */
        position: absolute; top: -5px; left: 8px; z-index: 5;
    }
    .badge-highlight::before {
        content: '★'; font-size: 2.5rem; color: #ffeaa7;
        text-shadow: 0 2px 0 #fdcb6e, 0 0 5px rgba(0,0,0,0.1);
    }

    /* --- FILTROS (ESTILO GOMA) --- */
    .filter-tag-btn {
        background: #fff; border: 2px solid #eef2f5; color: var(--text-muted);
        padding: 8px 16px; border-radius: 20px; font-weight: 700;
        box-shadow: 0 4px 0 #eef2f5; margin-bottom: 4px; margin-right: 5px; cursor: pointer;
    }
    .filter-tag-btn:active { transform: translateY(4px); box-shadow: none; }
    .filter-tag-btn.active {
        background: var(--accent); color: #2d3436; border-color: var(--accent);
        box-shadow: 0 4px 0 #e1b12c;
    }

    /* --- PAGINAÇÃO (BOLINHAS) --- */
    .pagination-container { display: flex; gap: 5px; justify-content: center; margin: 20px 0; }
    .page-btn {
        width: 40px; height: 40px; border-radius: 50%;
        background: #fff; border: 2px solid #eef2f5;
        font-family: var(--font-title); font-weight: 700; color: var(--text-muted);
        box-shadow: 0 4px 0 #eef2f5; cursor: pointer; transition: 0.2s;
    }
    .page-btn:hover { transform: translateY(-2px); }
    .page-btn.active {
        background: var(--primary); color: #fff; border-color: var(--primary);
        box-shadow: 0 4px 0 #d63031; transform: scale(1.1);
    }

    /* --- MODAL --- */
    .modal-content {
        border-radius: 30px; 
        border: 5px solid var(--secondary); /* Borda grossa colorida */
        overflow: hidden;
    }
    
    /* --- LOADING SPINNER --- */
    .spinner {
        border: 5px solid rgba(0,0,0,0.05);
        border-left-color: var(--primary);
        border-radius: 50%; width: 50px; height: 50px;
        animation: spin 1s linear infinite;
    }
    @keyframes spin { 100% { transform: rotate(360deg); } }

    /* Responsivo */
    @media(max-width: 768px) {
        .logo-main { font-size: 1.1rem; }
        .product-card:hover { transform: none; box-shadow: 0 6px 0 #eef2f5; } /* Remove hover no mobile */
    }
</style>
<style>
    /* --- CORREÇÃO DEFINITIVA: COR BRANCA + ANIMAÇÃO DE PULO --- */
    
    /* 1. ESTILO BASE DOS DOIS BOTÕES */
    .product-card .card-footer .btn,
    .product-card .card-footer .btn-primary,
    .product-card .card-footer .btn-whatsapp {
        /* Garante Texto Branco */
        color: #ffffff !important;
        fill: #ffffff !important;
        
        /* Garante a transição suave (O "mola" da animação) */
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.3s !important;
        
        /* Garante que o botão obedeça o posicionamento */
        position: relative !important;
        z-index: 1;
    }

    /* 2. O QUE ACONTECE NO HOVER (QUANDO PASSA O MOUSE) */
    .product-card .card-footer .btn:hover,
    .product-card .card-footer .btn-primary:hover,
    .product-card .card-footer .btn-whatsapp:hover {
        /* AQUI ESTÁ O PULO: Sobe 5 pixels */
        transform: translateY(-5px) scale(1.02) !important;
        
        /* Mantém branco */
        color: #ffffff !important;
        
        /* Aumenta a sombra */
        box-shadow: 0 10px 20px rgba(0,0,0,0.15) !important;
        z-index: 10;
    }

    /* 3. GARANTIA EXTRA PARA TEXTOS INTERNOS */
    .product-card .card-footer .btn *,
    .product-card .card-footer .btn span {
        color: #ffffff !important;
    }
</style>
<style>
    /* --- CORREÇÃO INFALÍVEL DA BUSCA (TEXTO AFASTADO) --- */
    
    /* 1. O CONTAINER (CÁPSULA) */
    header.topbar .search-wrapper {
        position: relative !important; /* Necessário para segurar o ícone */
        display: flex !important;
        align-items: center !important;
        
        background: #ffffff !important;
        border: 3px solid #dfe6e9 !important;
        border-radius: 50px !important;
        
        /* Definimos altura fixa para centralizar tudo */
        height: 50px !important;
        padding: 0 !important; /* Remove padding do container, vamos usar no input */
        
        box-shadow: 0 5px 0 #dfe6e9 !important;
        transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
        width: 100% !important;
        max-width: 500px !important;
    }

    /* EFEITO AO CLICAR */
    header.topbar .search-wrapper:focus-within {
        border-color: var(--secondary) !important;
        box-shadow: 0 8px 0 var(--secondary) !important;
        transform: translateY(-4px) !important;
    }

    /* 2. ÍCONE DA LUPA (POSICIONADO ABSOLUTAMENTE) */
    header.topbar .search-wrapper .search-icon {
        position: absolute !important; /* Tira do fluxo e fixa */
        left: 20px !important; /* Distância da borda esquerda */
        top: 50% !important; /* Centraliza verticalmente */
        
        /* Centralização exata + Escala normal */
        transform: translateY(-50%) scale(1) !important; 
        
        font-size: 1.4rem !important;
        color: #b2bec3 !important;
        z-index: 10 !important; /* Fica acima de tudo */
        pointer-events: none !important; /* O clique passa por ele e vai pro input */
        transition: 0.3s !important;
        display: block !important;
        margin: 0 !important;
    }
    
    /* Animação da Lupa ao Focar */
    header.topbar .search-wrapper:focus-within .search-icon {
        color: var(--secondary) !important;
        /* Mantém centralizado (translateY) e adiciona efeito (scale/rotate) */
        transform: translateY(-50%) scale(1.1) rotate(-10deg) !important;
    }

    /* 3. CAMPO DE TEXTO (INPUT) COM ESPAÇO RESERVADO */
    header.topbar .search-wrapper input {
        border: none !important;
        outline: none !important;
        background: transparent !important;
        box-shadow: none !important;
        
        width: 100% !important;
        height: 100% !important;
        
        /* AQUI ESTÁ A MÁGICA: */
        /* Empurra o texto 55px para a direita para não bater no ícone */
        padding-left: 55px !important; 
        padding-right: 20px !important;
        
        margin: 0 !important;
        font-family: var(--font-body) !important;
        font-weight: 700 !important;
        font-size: 1rem !important;
        color: var(--text-main) !important;
    }
    
    header.topbar .search-wrapper input::placeholder {
        color: #b2bec3 !important;
        opacity: 0.8 !important;
    }
</style>
<style>
    /* --- CORREÇÃO FINAL: BOTÕES DO MODAL (ESTILO CARD) --- */
    
    /* Container dos botões */
    .modal-actions {
        display: flex !important;
        gap: 15px !important;
        padding-top: 20px !important;
    }

    /* Estilo compartilhado para Voltar e WhatsApp */
    #btnVoltarVitrine,
    #btnWhatsDetalhes {
        flex: 1 !important;
        border: none !important;
        border-radius: 50px !important; /* Pílula perfeita */
        padding: 15px !important;       /* Tamanho generoso */
        height: auto !important;
        
        /* Tipografia e Cor */
        font-family: 'Fredoka', sans-serif !important;
        font-weight: 700 !important;
        font-size: 1rem !important;
        text-transform: uppercase !important;
        color: #ffffff !important; /* TEXTO BRANCO OBRIGATÓRIO */
        
        /* Layout interno */
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 10px !important;
        
        /* Sombra 3D */
        box-shadow: 0 5px 0 rgba(0,0,0,0.1) !important;
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.3s !important;
        cursor: pointer !important;
    }

    /* Cores de Fundo */
    #btnVoltarVitrine { background: #b2bec3 !important; }
    #btnWhatsDetalhes { background: #25D366 !important; flex: 1.5 !important; }

    /* Efeito Hover (Pulo) */
    #btnVoltarVitrine:hover,
    #btnWhatsDetalhes:hover {
        transform: translateY(-5px) !important;
        color: #ffffff !important;
    }
    
    /* Glow Verde no WhatsApp */
    #btnWhatsDetalhes:hover {
        background: #20bd5a !important;
        box-shadow: 0 10px 20px rgba(37, 211, 102, 0.4) !important;
    }

    /* Garante que o ícone SVG fique branco */
    #btnWhatsDetalhes svg path {
        fill: #ffffff !important;
    }
</style>

</head>
<body>
<div id="introOverlay" class="intro-overlay">
  <div class="intro-content">
    <img src="/v10/images/logo.png" alt="Logo V10" class="intro-logo">
    
    <div class="intro-text">
      <h1 class="intro-title">VOLTA ÀS AULAS!</h1>
      <p class="intro-subtitle">Preço baixo e qualidade<br>para começar o ano bem.</p>
    </div>
  </div>
</div>
<div id="fullscreenOverlay" class="fullscreen-overlay">
  <div class="fullscreen-close" id="btnFechaFullscreen">✕</div>
  <img id="imgFullscreen" src="" alt="Tela Cheia" />
  <div style="color:#fff; margin-top:10px; font-size:0.9rem; position: absolute; bottom: 20px; pointer-events: none;">
    Faça o movimento de pinça para ampliar
  </div>
</div>

<header class="topbar">
  <div class="logo-area">
    <div class="logo-badge"><img src="/v10/images/logo.png" alt="Logo"></div>
    <div class="logo-text">
      <span class="logo-main">Vitrine Kids</span>
      <span class="logo-sub">Volta às aulas</span>
    </div>
  </div>

  <div class="search-wrapper">
    <span class="search-icon">🔍</span>
    <input type="text" id="searchInput" placeholder="Busque por personagem..." />
  </div>


</header>

<section class="filters-bar">
  <div class="title"><span>Filtrar</span></div>
  <div class="chip-select">
    <label for="ordenacaoSelect">Ordenar por</label>
    <select id="ordenacaoSelect">
      <option value="relevancia">Relevância</option>
      <option value="menor_preco">Menor preço</option>
      <option value="maior_preco">Maior preço</option>
      <option value="mais_recentes">Mais recentes</option>
    </select>
    <span class="chevron">▼</span>
  </div>
  <button type="button" class="btn-filtros-mobile" id="btnFiltrosMobile">
    <span>⚙️</span> <span>Filtros Completos</span>
  </button>
</section>

<main class="page-layout">
  
  <aside class="sidebar" id="sidebarFiltros">
    <h2>Filtros</h2>
    <small>Personalize sua busca.</small>

    <div class="filter-section">
      <div class="filter-section-title"><span>Composição</span></div>
      <div class="filter-pill-row" id="filtroTipoContainer">
        <button type="button" class="filter-pill active" data-valor="todos">Todos</button>
        <button type="button" class="filter-pill" data-valor="kit">Kits</button>
        <button type="button" class="filter-pill" data-valor="avulso">Avulsos</button>
      </div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title"><span>Modelo / Estilo</span></div>
      <div class="filter-pill-row" id="filtroEstiloContainer">
        <button type="button" class="filter-pill active" data-valor="todos">Todos</button>
        <button type="button" class="filter-pill" data-valor="rodinha">Rodinha</button>
        <button type="button" class="filter-pill" data-valor="costas">Costas</button>
        </div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title"><span>Público Alvo</span></div>
      <div class="filter-pill-row" id="filtroClassificacaoContainer">
        <button type="button" class="filter-pill active" data-valor="todos">Todos</button>
        <button type="button" class="filter-pill" data-valor="infantil">Infantil</button>
        <button type="button" class="filter-pill" data-valor="adulto">Adulto</button>
      </div>
    </div>
    <div class="filter-section">
      <div class="filter-section-title"><span>Marca / Personagens</span></div>
      <div class="filter-tags-container" id="filtroPersonagensContainer"></div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title"><span>Cor Predominante</span></div>
      <div class="color-dots" id="filtroCores"></div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title"><span>Preço (R$)</span></div>
      <div class="range-inputs">
        <input type="number" id="precoMin" placeholder="Mín." min="0" />
        <span>–</span>
        <input type="number" id="precoMax" placeholder="Máx." min="0" />
      </div>
    </div>

    <button type="button" class="btn-clear-filters" id="btnLimparFiltros">
      <span>✕</span> <span>Limpar todos os filtros</span>
    </button>
  </aside>

  <section class="content-area">
    <div class="content-header">
      <div class="content-header-title">
        <h1>Vitrine</h1>
        <span id="infoResumo">Carregando...</span>
      </div>

      <div class="pagination-container" id="paginationTop"></div>

      <div class="content-header-meta" id="infoOrdenacao">Relevância</div>
    </div>
    
    <div class="products-grid" id="productsGrid">
      </div>

    <div class="pagination-container" id="paginationBottom"></div>
  </section>
</main>

<div class="modal-overlay" id="modalDetalhes">
  <div class="modal-content">
    <button type="button" class="modal-close-btn" id="modalCloseBtn">✕</button>

    <div class="modal-visual" id="modalVisual">
      <span class="badge-highlight" id="modalBadgeDestaque" style="display:none;">DESTAQUE</span>
      <button type="button" class="slider-arrow slider-arrow-left" id="modalArrowPrev">‹</button>
      <button type="button" class="slider-arrow slider-arrow-right" id="modalArrowNext">›</button>

      <img id="modalFoto" src="" alt="Foto" title="Clique para ampliar" />
      <small id="modalCodigo">Ref: #000</small>
    </div>

    <div class="modal-info">
      <div class="modal-title" id="modalTitulo">Titulo</div>
      <div class="modal-subtitle" id="modalSubtitulo">Subtitulo</div>

      <div class="modal-specs-grid">
        <div class="modal-spec-item">
          <span class="modal-spec-label">Tipo</span>
          <span class="modal-spec-value" id="modalTipo">-</span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Estilo</span> <span class="modal-spec-value" id="modalEstilo">-</span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Público</span>
          <span class="modal-spec-value" id="modalClassificacao">-</span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Personagem</span>
          <span class="modal-spec-value" id="modalPersonagem">-</span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Cor</span>
          <span class="modal-spec-value" id="modalCor">-</span>
        </div>
      </div>

      <div class="modal-description" id="modalDescricaoCompleta"></div>
      <div class="modal-price-block" id="modalPrecoBlock"></div>

      <div class="modal-actions">
        <button type="button" class="btn-outline" id="btnVoltarVitrine">← Voltar</button>
        <button type="button" class="btn-outline btn-whatsapp" id="btnWhatsDetalhes">💬 Chamar no WhatsApp</button>
      </div>
    </div>
  </div>
</div>

<script>
  const WHATS_NUMERO = "5512981964272"; 
</script>

<script>
  // --- CONTROLE DA ANIMAÇÃO DE INTRODUÇÃO ---
  document.addEventListener("DOMContentLoaded", () => {
    const introOverlay = document.getElementById('introOverlay');
    
    // Tempo total que a animação fica na tela (2500ms = 2.5 segundos)
    setTimeout(() => {
      if(introOverlay) {
        introOverlay.classList.add('hide');
        
        // Opcional: Remover do DOM após o fade-out para liberar memória
        setTimeout(() => {
            introOverlay.remove();
        }, 1000); 
      }
    }, 2500); 
  });
  // --- TEMA E FUNÇÕES AUXILIARES ---
  const THEME_KEY = 'vitrine_kids_tema'; 
  const themeStylesheet = document.getElementById('themeStylesheet');
  const btnToggleTheme = document.getElementById('btnToggleTheme');
  const iconToggleTheme = document.getElementById('iconToggleTheme');
  const labelToggleTheme = document.getElementById('labelToggleTheme');

  function applyTheme(theme) {
    if (!themeStylesheet) return;
    if (theme === 'dark') {
      themeStylesheet.href = 'vitrine_celulares_dark.css'; 
      document.body.dataset.theme = 'dark';
      if(iconToggleTheme) iconToggleTheme.textContent = '🌙';
      if(labelToggleTheme) labelToggleTheme.textContent = 'Modo escuro';
    } else {
      themeStylesheet.href = 'vitrine_celulares_light.css';
      document.body.dataset.theme = 'light';
      if(iconToggleTheme) iconToggleTheme.textContent = '☀️';
      if(labelToggleTheme) labelToggleTheme.textContent = 'Modo claro';
    }
    localStorage.setItem(THEME_KEY, theme);
  }

  function initTheme() {
    let saved = localStorage.getItem(THEME_KEY) || 'light';
    applyTheme(saved);
    if (btnToggleTheme) {
      btnToggleTheme.addEventListener('click', () => {
        const current = document.body.dataset.theme || 'light';
        applyTheme(current === 'light' ? 'dark' : 'light');
      });
    }
  }

  // --- LÓGICA DE BUSCA ---
  function limparTexto(str) {
    return (str || "").toString().toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
  }

  function levenshtein(a, b) {
    const matriz = [];
    for (let i = 0; i <= b.length; i++) matriz[i] = [i];
    for (let j = 0; j <= a.length; j++) matriz[0][j] = j;
    for (let i = 1; i <= b.length; i++) {
      for (let j = 1; j <= a.length; j++) {
        if (b.charAt(i - 1) == a.charAt(j - 1)) matriz[i][j] = matriz[i - 1][j - 1];
        else matriz[i][j] = Math.min(matriz[i - 1][j - 1] + 1, matriz[i][j - 1] + 1, matriz[i - 1][j] + 1);
      }
    }
    return matriz[b.length][a.length];
  }

  function textoCombina(termoBusca, textoAlvo) {
    const busca = limparTexto(termoBusca);
    const alvo = limparTexto(textoAlvo);
    if (alvo.includes(busca)) return true;
    const buscaSemEspaco = busca.replace(/\s/g, '');
    const alvoSemEspaco = alvo.replace(/\s/g, '');
    if (alvoSemEspaco.includes(buscaSemEspaco)) return true;
    const palavrasBusca = busca.split(' ').filter(p => p.length > 2);
    const palavrasAlvo = alvo.split(' ');
    if (palavrasBusca.length === 0) return false;
    return palavrasBusca.every(pBusca => {
      return palavrasAlvo.some(pAlvo => {
        const erroMaximo = pBusca.length <= 4 ? 1 : 2;
        return levenshtein(pBusca, pAlvo) <= erroMaximo;
      });
    });
  }

  // --- DADOS E VARIÁVEIS ---
  let produtos = [];
  let produtosFiltrados = [];
  let paginaAtual = 1;
  const ITENS_POR_PAGINA = 12;

  const searchInput = document.getElementById("searchInput");
  const ordenacaoSelect = document.getElementById("ordenacaoSelect");
  const productsGrid = document.getElementById("productsGrid");
  
  // SELETORES DE PAGINAÇÃO (TOPO E RODAPÉ)
  const paginationTop = document.getElementById("paginationTop"); 
  const paginationBottom = document.getElementById("paginationBottom"); 
  
  const infoResumo = document.getElementById("infoResumo");
  const infoOrdenacao = document.getElementById("infoOrdenacao");
  
  const filtroTipoContainer = document.getElementById("filtroTipoContainer");
  const filtroEstiloContainer = document.getElementById("filtroEstiloContainer"); 

  // --- ADICIONADO: SELETOR NOVO CONTAINER ---
  const filtroClassificacaoContainer = document.getElementById("filtroClassificacaoContainer");
  // ------------------------------------------

  const filtroPersonagensContainer = document.getElementById("filtroPersonagensContainer");
  const filtroCores = document.getElementById("filtroCores");
  const precoMinInput = document.getElementById("precoMin");
  const precoMaxInput = document.getElementById("precoMax");

  const btnLimparFiltros = document.getElementById("btnLimparFiltros");
  const btnFiltrosMobile = document.getElementById("btnFiltrosMobile");
  const sidebarFiltros = document.getElementById("sidebarFiltros");

const COR_MAP = {
    // Cores Básicas
    "preto": "#212121",
    "branco": "#ffffff",
    "cinza": "#9e9e9e",
    "prata": "#c0c0c0",
    
    // Vermelhos e Rosas
    "vermelho": "#f44336",
    "vinho": "#880e4f",
    "rosa": "#e91e63",
    "pink": "#c2185b",
    "lilas": "#ce93d8",
    "roxo": "#9c27b0",
    
    // Azuis
    "azul": "#2196f3",
    "azul escuro": "#0d47a1",
    "azul marinho": "#1a237e",
    "azul claro": "#90caf9",
    "turquesa": "#00bcd4",
    
    // Verdes e Amarelos
    "verde": "#4caf50",
    "verde agua": "#009688",
    "amarelo": "#ffeb3b",
    "dourado": "#ffd700",
    "laranja": "#ff9800",
    "bege": "#f5f5dc",
    "marrom": "#795548",
    
    // Especiais
    "refletivo": "#b0bec5", // Um cinza azulado claro para simular refletivo
    "jeans": "#5c6bc0",     // Azul estilo jeans
    "colorido": "linear-gradient(45deg, #f44336, #ffeb3b, #2196f3)",
    "estampado": "linear-gradient(135deg, #e0e0e0 25%, #ffffff 25%, #ffffff 50%, #e0e0e0 50%, #e0e0e0 75%, #ffffff 75%, #ffffff 100%)",
    "camuflado": "linear-gradient(45deg, #558b2f, #33691e, #795548)"
  };

  function normalizarTexto(str) { return (str || "").toString().toLowerCase().trim(); }
  function formatarPrecoBR(valor) { return parseFloat(valor).toLocaleString("pt-BR", { style: "currency", currency: "BRL" }); }

  function resolverCaminhoFoto(pathFromDb) {
    let f = (pathFromDb || '').trim();
    if (!f) return 'https://via.placeholder.com/400x300?text=Sem+Foto';
    if (/^https?:\/\//i.test(f)) return f;
    return f; 
  }

  function getFotoUrls(produto) {
    const urls = [];
    if (produto.foto1) urls.push(resolverCaminhoFoto(produto.foto1));
    if (produto.foto2) urls.push(resolverCaminhoFoto(produto.foto2));
    if (produto.foto3) urls.push(resolverCaminhoFoto(produto.foto3));
    if (produto.foto4) urls.push(resolverCaminhoFoto(produto.foto4));
    if (urls.length === 0 && produto.foto_url) urls.push(resolverCaminhoFoto(produto.foto_url)); 
    if (urls.length === 0) urls.push('https://via.placeholder.com/400x300?text=Sem+Foto');
    return urls;
  }

  // --- RENDERIZAÇÃO DE SPINNER GERAL (LOADING) ---
  function renderLoading() {
    productsGrid.innerHTML = `
        <div class="spinner-container">
            <div class="spinner"></div>
            <div style="margin-top: 15px; color: var(--text-muted); font-size: 0.9rem;">Carregando produtos...</div>
        </div>
    `;
    paginationTop.innerHTML = "";
    paginationBottom.innerHTML = "";
  }

  // FUNÇÃO AUXILIAR PARA LIMPAR FILTROS VISUAIS
  function limparFiltrosVisuais() {
      // Limpa inputs de preço
      precoMinInput.value = ""; 
      precoMaxInput.value = "";
      
      // Reseta botões de Tipo/Estilo e agora Classificacao
      // --- ALTERADO AQUI: Inclui o container de classificação ---
      [filtroTipoContainer, filtroEstiloContainer, filtroClassificacaoContainer].forEach(c => {
        if(c) {
            c.querySelectorAll("button").forEach(b => b.classList.remove("active"));
            c.querySelector("button[data-valor='todos']").classList.add("active");
        }
      });
      
      // Limpa Personagens e Cores
      filtroPersonagensContainer.querySelectorAll(".active").forEach(e => e.classList.remove("active"));
      filtroCores.querySelectorAll(".active").forEach(e => e.classList.remove("active"));
  }

  // OTIMIZAÇÃO: Debounce para evitar muitas chamadas durante a digitação
  let debounceTimer;
  function debounce(func, delay) {
      return function() {
          const context = this;
          const args = arguments;
          clearTimeout(debounceTimer);
          debounceTimer = setTimeout(() => func.apply(context, args), delay);
      };
  }

  function aplicarFiltros(scroll = false) {
    const termoBusca = searchInput.value.trim();
    const ordenacao = ordenacaoSelect.value;
    const pMin = parseFloat(precoMinInput.value) || null;
    const pMax = parseFloat(precoMaxInput.value) || null;
    const tipoBtnAtivo = filtroTipoContainer.querySelector(".active");
    const filtroTipo = tipoBtnAtivo ? tipoBtnAtivo.dataset.valor : "todos";
    const estiloBtnAtivo = filtroEstiloContainer.querySelector(".active");
    const filtroEstilo = estiloBtnAtivo ? estiloBtnAtivo.dataset.valor : "todos";
    
    // --- ADICIONADO: PEGA VALOR DO NOVO FILTRO ---
    const classBtnAtivo = filtroClassificacaoContainer.querySelector(".active");
    const filtroClass = classBtnAtivo ? classBtnAtivo.dataset.valor : "todos";
    // ---------------------------------------------

    const personagensAtivos = Array.from(filtroPersonagensContainer.querySelectorAll(".active")).map(b => b.dataset.valor);
    const coresAtivas = Array.from(filtroCores.querySelectorAll(".active")).map(d => d.dataset.cor);

    let lista = produtos.filter(p => p.status === "em_estoque" && (p.quantidade > 0));

    if (termoBusca) {
      if (termoBusca.startsWith('#')) {
        const idProcurado = parseInt(termoBusca.replace('#', '').trim());
        if (!isNaN(idProcurado)) lista = lista.filter(p => p.id === idProcurado);
      } else {
        lista = lista.filter(p => {
            const textoProduto = `${p.titulo} ${p.personagem} ${p.modelo} ${p.cor_1 || ''} ${p.cor_2 || ''} ${p.tipo || ''} ${p.estilo || ''} ${p.descricao || ''}`;
            return textoCombina(termoBusca, textoProduto);
        });
      }
    }

    if (filtroTipo !== "todos") {
      lista = lista.filter(p => {
        const t = p.tipo ? normalizarTexto(p.tipo) : "avulso";
        return t === filtroTipo;
      });
    }

    if (filtroEstilo !== "todos") {
      lista = lista.filter(p => {
        const e = p.estilo ? normalizarTexto(p.estilo) : "outros";
        return e === filtroEstilo;
      });
    }

    // --- ADICIONADO: LÓGICA DO NOVO FILTRO ---
    if (filtroClass !== "todos") {
      lista = lista.filter(p => {
        const c = p.classificacao ? normalizarTexto(p.classificacao) : "outros";
        return c === filtroClass;
      });
    }
    // -----------------------------------------

    if (personagensAtivos.length > 0) lista = lista.filter(p => personagensAtivos.includes(p.personagem));
    
    if (coresAtivas.length > 0) {
        lista = lista.filter(p => {
            const c1 = p.cor_1 ? normalizarTexto(p.cor_1) : "";
            const c2 = p.cor_2 ? normalizarTexto(p.cor_2) : "";
            return coresAtivas.includes(c1) || coresAtivas.includes(c2);
        });
    }

    lista = lista.filter(p => {
      const v = parseFloat(p.valor || 0);
      if (pMin !== null && v < pMin) return false;
      if (pMax !== null && v > pMax) return false;
      return true;
    });

    if (ordenacao === "menor_preco") lista.sort((a,b) => a.valor - b.valor);
    else if (ordenacao === "maior_preco") lista.sort((a,b) => b.valor - a.valor);
    else if (ordenacao === "mais_recentes") lista.sort((a,b) => new Date(b.created_at) - new Date(a.created_at));
    else {
      lista.sort((a,b) => {
        const destA = a.destaque ? 1 : 0; const destB = b.destaque ? 1 : 0;
        if (destB !== destA) return destB - destA;
        return new Date(b.created_at) - new Date(a.created_at);
      });
      infoOrdenacao.textContent = "Relevância";
    }

    produtosFiltrados = lista;
    paginaAtual = 1; 
    renderizarProdutos();

    if(scroll) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  function criarFiltrosPersonagens(lista) {
    filtroPersonagensContainer.innerHTML = "";
    const personagens = Array.from(new Set(
      lista.filter(p => p.status === "em_estoque" && (p.quantidade > 0))
              .map(p => p.personagem).filter(Boolean)
    )).sort();

    personagens.forEach(pers => {
      const btn = document.createElement("button");
      btn.type = "button"; 
      btn.className = "filter-tag-btn"; 
      btn.textContent = pers; 
      btn.dataset.valor = pers;
      
      btn.onclick = () => {
        // --- LIMPEZA CRUZADA AO CLICAR NO FILTRO ---
        if(searchInput.value.trim() !== "") {
            searchInput.value = "";
        }

        const jaEstavaAtivo = btn.classList.contains("active");
        const todosBotoes = filtroPersonagensContainer.querySelectorAll(".filter-tag-btn");
        todosBotoes.forEach(b => b.classList.remove("active"));

        if (!jaEstavaAtivo) {
            btn.classList.add("active");
        }
        aplicarFiltros(true); 
      };

      filtroPersonagensContainer.appendChild(btn);
    });
  }

  function criarFiltrosCores(lista) {
    filtroCores.innerHTML = "";
    const coresSet = new Set();

    lista.filter(p => p.status === "em_estoque" && (p.quantidade > 0)).forEach(p => {
        if (p.cor_1) coresSet.add(normalizarTexto(p.cor_1));
        if (p.cor_2) coresSet.add(normalizarTexto(p.cor_2));
        if (!p.cor_1 && !p.cor_2 && p.cor) coresSet.add(normalizarTexto(p.cor)); 
    });

    const cores = Array.from(coresSet).sort();

    cores.forEach(cor => {
        if(!cor) return; 
        const div = document.createElement("div");
        div.className = "color-dot"; 
        div.dataset.cor = cor; 
        div.style.background = COR_MAP[cor] || "#eee"; 
        div.title = cor.charAt(0).toUpperCase() + cor.slice(1);
        
        div.onclick = () => { 
            // --- LIMPEZA CRUZADA AO CLICAR NO FILTRO ---
            if(searchInput.value.trim() !== "") {
                searchInput.value = "";
            }
            
            div.classList.toggle("active"); 
            aplicarFiltros(true); 
        };
        filtroCores.appendChild(div);
    });
  }

  function renderizarProdutos() {
    productsGrid.innerHTML = "";
    paginationTop.innerHTML = "";
    paginationBottom.innerHTML = ""; 

    if (produtosFiltrados.length === 0) {
      infoResumo.textContent = "Nenhum produto encontrado.";
      productsGrid.innerHTML = "<div style='padding:2rem;color:#888; grid-column: 1/-1; text-align:center;'>Nenhum resultado para sua busca.</div>";
      return;
    }

    infoResumo.textContent = `${produtosFiltrados.length} itens`;

    const totalItens = produtosFiltrados.length;
    const totalPaginas = Math.ceil(totalItens / ITENS_POR_PAGINA);
    
    if (paginaAtual > totalPaginas) paginaAtual = totalPaginas;

    const indiceInicial = (paginaAtual - 1) * ITENS_POR_PAGINA;
    const indiceFinal = indiceInicial + ITENS_POR_PAGINA;
    const produtosDaPagina = produtosFiltrados.slice(indiceInicial, indiceFinal);

    produtosDaPagina.forEach(produto => {
      const card = document.createElement("article");
      card.className = "product-card fade-in-up"; 
      card.onclick = (e) => {
        if (e.target.closest('button') || e.target.closest('.slider-arrow')) return;
        abrirModal(produto);
      };
      
      const wrapperImg = document.createElement("div");
      wrapperImg.className = "product-image-wrapper";
      const fotos = getFotoUrls(produto);
      
      const img = document.createElement("img");
      img.src = fotos[0]; 
      img._urls = fotos; 
      img.dataset.index = "0";
      img.onload = () => img.classList.add("loaded");
      
      wrapperImg.appendChild(img);

      if (produto.destaque) {
        const bd = document.createElement("span"); bd.className = "badge-highlight"; bd.textContent = "DESTAQUE"; 
        wrapperImg.appendChild(bd);
      }
      if (normalizarTexto(produto.tipo) === 'kit') {
        const bdKit = document.createElement("span"); bdKit.className = "badge-kit"; bdKit.textContent = "KIT COMPLETO"; 
        wrapperImg.appendChild(bdKit);
      }

      if (fotos.length > 1) {
        const prev = document.createElement("button"); prev.className="slider-arrow slider-arrow-left"; prev.textContent="‹";
        const next = document.createElement("button"); next.className="slider-arrow slider-arrow-right"; next.textContent="›";
        prev.onclick = (e) => { e.stopPropagation(); trocarFoto(wrapperImg, -1); };
        next.onclick = (e) => { e.stopPropagation(); trocarFoto(wrapperImg, 1); };
        wrapperImg.appendChild(prev); wrapperImg.appendChild(next);
      }

      const title = document.createElement("div"); 
      title.className = "product-title";
      const tituloDisplay = produto.titulo ? produto.titulo : `${produto.modelo} ${produto.personagem}`;
      title.innerHTML = `<span class="modelo">${tituloDisplay}</span>`;
      
      const meta = document.createElement("div"); meta.className = "product-meta";
      
      let textoCorDisplay = produto.cor_1 || "";
      if (produto.cor_2) {
          textoCorDisplay += " / " + produto.cor_2;
      }
      if (!textoCorDisplay && produto.cor) textoCorDisplay = produto.cor;

      if(textoCorDisplay) meta.innerHTML = `<span>Cor: ${textoCorDisplay}</span>`;

      const preco = document.createElement("div"); 
      preco.className = "product-price";
      
      const vVista = parseFloat(produto.valor || 0);
      const vParceladoTotal = parseFloat(produto.valor_parcelado || 0);
      const qtdParcelas = parseInt(produto.parcelas || 1);
      
      let htmlPreco = "";
      const valAVista = formatarPrecoBR(vVista).replace("R$", "").trim();
      htmlPreco += `<div class="price-row-cash">
                      <small>R$</small> ${valAVista} 
                      <span class="price-tag-cash">à vista</span>
                    </div>`;
      
      if (vParceladoTotal > 0 && qtdParcelas > 1) {
          const valParcela = vParceladoTotal / qtdParcelas;
          const valParcelaFmt = formatarPrecoBR(valParcela); 
          if (Math.abs(vParceladoTotal - vVista) < 0.10) {
             htmlPreco += `<div class="price-row-installments">em até <b>${qtdParcelas}x</b> sem juros de <strong>${valParcelaFmt}</strong></div>`;
          } else {
             htmlPreco += `<div class="price-row-installments">Em até <b>${qtdParcelas}x</b> de <strong>${valParcelaFmt}</strong></div>`;
          }
      }
      preco.innerHTML = htmlPreco;

      const footer = document.createElement("div"); footer.className = "card-footer";
      const fRight = document.createElement("div"); fRight.className="card-footer-right";
      
      const btnVer = document.createElement("button"); 
      btnVer.className = "btn btn-primary"; 
      btnVer.textContent = "Ver"; 
      btnVer.onclick = (e) => { e.stopPropagation(); abrirModal(produto); }; 

      const btnZap = document.createElement("button"); 
      btnZap.className = "btn btn-whatsapp"; 
      
      const svgZap = `
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle; margin-bottom: 2px;">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M18.403 5.633A8.919 8.919 0 0 0 12.053 3c-4.948 0-8.976 4.027-8.978 8.977 0 1.582.413 3.126 1.198 4.488L3 21.116l4.759-1.249a8.981 8.981 0 0 0 4.29 1.093h.004c4.947 0 8.975-4.027 8.977-8.977a8.926 8.926 0 0 0-2.627-6.35m-6.35 13.812h-.003a7.446 7.446 0 0 1-3.798-1.041l-.272-.162-2.824.741.753-2.753-.177-.282a7.448 7.448 0 0 1-1.141-3.971c.002-4.114 3.349-7.461 7.465-7.461a7.413 7.413 0 0 1 5.275 2.188 7.42 7.42 0 0 1 2.183 5.279c-.002 4.114-3.349 7.462-7.461 7.462m4.093-5.589c-.225-.113-1.327-.655-1.533-.73-.205-.075-.354-.112-.504.112-.149.224-.579.73-.71.88-.131.149-.261.168-.486.056-.224-.112-.953-.351-1.815-1.12-.673-.6-1.125-1.334-1.256-1.559-.131-.224-.014-.345.099-.458.101-.101.224-.262.336-.393.112-.131.149-.224.224-.374.075-.149.037-.28-.019-.393-.056-.112-.504-1.214-.69-1.662-.181-.435-.366-.377-.504-.383-.131-.006-.28-.006-.43-.006-.149 0-.393.056-.599.28-.206.225-.785.767-.785 1.871s.804 2.171.916 2.321c.112.15 1.582 2.415 3.832 3.387 1.536.663 1.85.53 2.515.468.741-.069 1.327-.542 1.514-1.066.187-.524.187-.973.131-1.066-.056-.094-.206-.15-.43-.262" fill="#fff"/>
        </svg>
      `;

      btnZap.innerHTML = `${svgZap} WhatsApp`; 
      btnZap.onclick = (e) => { e.stopPropagation(); abrirWhatsApp(produto); };

      fRight.append(btnVer, btnZap);
      footer.append(fRight);
      card.append(wrapperImg, title, meta, preco, footer);
      productsGrid.appendChild(card);
    });

    if (totalPaginas > 1) {
        atualizarPaginacao(totalPaginas);
    }
  }

  function atualizarPaginacao(totalPaginas) {
    preencherContainerPaginacao(paginationTop, totalPaginas);
    preencherContainerPaginacao(paginationBottom, totalPaginas);
  }

  function preencherContainerPaginacao(container, totalPaginas) {
    container.innerHTML = "";

    const btnFirst = document.createElement("button");
    btnFirst.className = "page-btn"; 
    btnFirst.textContent = "«";
    btnFirst.title = "Primeira página";
    btnFirst.disabled = paginaAtual === 1;
    btnFirst.onclick = () => mudarPagina(1);
    container.appendChild(btnFirst);

    const btnPrev = document.createElement("button");
    btnPrev.className = "page-btn"; 
    btnPrev.textContent = "<";
    btnPrev.title = "Página anterior";
    btnPrev.disabled = paginaAtual === 1;
    btnPrev.onclick = () => mudarPagina(paginaAtual - 1);
    container.appendChild(btnPrev);

    let startPage = Math.max(1, paginaAtual - 2);
    let endPage = Math.min(totalPaginas, paginaAtual + 2);

    if (startPage === 1) endPage = Math.min(totalPaginas, 5);
    if (endPage === totalPaginas) startPage = Math.max(1, totalPaginas - 4);

    if (startPage > 1) {
          const btnNumFirst = document.createElement("button");
          btnNumFirst.className = "page-btn"; btnNumFirst.textContent = "1";
          btnNumFirst.onclick = () => mudarPagina(1);
          container.appendChild(btnNumFirst);
          if (startPage > 2) { const span = document.createElement("span"); span.textContent = "..."; container.appendChild(span); }
    }

    for (let i = startPage; i <= endPage; i++) {
        const btn = document.createElement("button");
        btn.className = `page-btn ${i === paginaAtual ? 'active' : ''}`;
        btn.textContent = i;
        btn.onclick = () => mudarPagina(i);
        container.appendChild(btn);
    }

    if (endPage < totalPaginas) {
          if (endPage < totalPaginas - 1) { const span = document.createElement("span"); span.textContent = "..."; container.appendChild(span); }
          const btnNumLast = document.createElement("button");
          btnNumLast.className = "page-btn"; btnNumLast.textContent = totalPaginas;
          btnNumLast.onclick = () => mudarPagina(totalPaginas);
          container.appendChild(btnNumLast);
    }

    const btnNext = document.createElement("button");
    btnNext.className = "page-btn"; 
    btnNext.textContent = ">";
    btnNext.title = "Próxima página";
    btnNext.disabled = paginaAtual === totalPaginas;
    btnNext.onclick = () => mudarPagina(paginaAtual + 1);
    container.appendChild(btnNext);

    const btnLast = document.createElement("button");
    btnLast.className = "page-btn"; 
    btnLast.textContent = "»";
    btnLast.title = "Última página";
    btnLast.disabled = paginaAtual === totalPaginas;
    btnLast.onclick = () => mudarPagina(totalPaginas);
    container.appendChild(btnLast);
  }

  function mudarPagina(novaPagina) {
      if (novaPagina < 1) novaPagina = 1;
      paginaAtual = novaPagina;
      renderizarProdutos();
      window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function trocarFoto(div, delta) {
    const img = div.querySelector("img");
    if(!img || !img._urls) return;
    let idx = parseInt(img.dataset.index);
    const total = img._urls.length;
    idx = (idx + delta + total) % total;
    
    img.classList.remove("loaded");
    setTimeout(() => {
        img.dataset.index = idx;
        img.src = img._urls[idx];
    }, 50);
  }

  // --- MODAL ---
  const modal = document.getElementById("modalDetalhes");
  const mFoto=document.getElementById("modalFoto");
  const mTitulo=document.getElementById("modalTitulo");
  const mSub=document.getElementById("modalSubtitulo");
  const mTipo=document.getElementById("modalTipo");
  const mEstilo=document.getElementById("modalEstilo"); 
  // --- ADICIONADO: SELETOR NOVO CAMPO MODAL ---
  const mClass=document.getElementById("modalClassificacao");
  // --------------------------------------------
  const mPers=document.getElementById("modalPersonagem");
  const mCor=document.getElementById("modalCor");
  const mDesc=document.getElementById("modalDescricaoCompleta");
  const mPrecoBlock=document.getElementById("modalPrecoBlock");
  const btnZapModal=document.getElementById("btnWhatsDetalhes");
  const modalVisual = document.getElementById("modalVisual");
  const mPrev = document.getElementById("modalArrowPrev");
  const mNext = document.getElementById("modalArrowNext");

  // ZOOM E FULLSCREEN
  const fsOverlay = document.getElementById("fullscreenOverlay");
  const fsImg = document.getElementById("imgFullscreen");
  const btnFechaFullscreen = document.getElementById("btnFechaFullscreen");
  let initialDistance = 0; let currentScale = 1; let isPinching = false;

  function getDistance(touches) { return Math.hypot(touches[0].pageX - touches[1].pageX, touches[0].pageY - touches[1].pageY); }

  if(mPrev) mPrev.onclick = (e) => { e.stopPropagation(); trocarFoto(modalVisual, -1); };
  if(mNext) mNext.onclick = (e) => { e.stopPropagation(); trocarFoto(modalVisual, 1); };

  function fecharVisualmenteFullscreen() {
    fsOverlay.classList.remove("open");
    setTimeout(() => { currentScale = 1; fsImg.style.transform = `scale(1)`; }, 300);
  }

  window.addEventListener('popstate', function(event) { if (fsOverlay.classList.contains("open")) fecharVisualmenteFullscreen(); });

  if(mFoto) {
    mFoto.onclick = (e) => {
      e.stopPropagation();
      fsImg.src = mFoto.src;
      currentScale = 1; fsImg.style.transform = `scale(1)`;
      history.pushState({ fullscreen: true }, "", ""); 
      fsOverlay.classList.add("open");
    };
  }

  function solicitarFechamentoFullscreen() { if (fsOverlay.classList.contains("open")) history.back(); }
  if(btnFechaFullscreen) btnFechaFullscreen.onclick = solicitarFechamentoFullscreen;
  
  if(fsOverlay) {
      fsOverlay.onclick = (e) => { if(e.target === fsOverlay) solicitarFechamentoFullscreen(); };
      fsOverlay.addEventListener('touchstart', (e) => {
        if (e.touches.length === 2) { isPinching = true; initialDistance = getDistance(e.touches); e.preventDefault(); }
      });
      fsOverlay.addEventListener('touchmove', (e) => {
        if (isPinching && e.touches.length === 2) {
            const newDistance = getDistance(e.touches);
            const scaleChange = newDistance / initialDistance;
            let newScale = currentScale * scaleChange;
            if (newScale < 1) newScale = 1; if (newScale > 5) newScale = 5;
            fsImg.style.transform = `scale(${newScale})`;
            e.preventDefault(); 
        }
      });
      fsOverlay.addEventListener('touchend', (e) => {
        if (e.touches.length < 2) {
            isPinching = false;
            const style = window.getComputedStyle(fsImg);
            const matrix = new DOMMatrixReadOnly(style.transform);
            currentScale = matrix.a; 
        }
      });
  }

  function abrirModal(p) {
    modal.classList.add("open");
    const urls = getFotoUrls(p);
    mFoto.src = urls[0]; mFoto._urls = urls; mFoto.dataset.index = "0";
    mPrev.style.display = urls.length > 1 ? "flex" : "none";
    mNext.style.display = urls.length > 1 ? "flex" : "none";

    mTitulo.textContent = p.titulo ? p.titulo : `${p.personagem} - ${p.modelo}`;
    mSub.textContent = p.cor || "";
    mTipo.textContent = p.tipo === 'kit' ? 'Kit Completo' : 'Avulso';
    let estiloTxt = "Outros";
    if(p.estilo === 'rodinha') estiloTxt = "Mochila de Rodinha";
    if(p.estilo === 'costas') estiloTxt = "Mochila de Costas";
    mEstilo.textContent = estiloTxt;

    // --- ADICIONADO: PREENCHER INFO NO MODAL ---
    if(mClass) {
        let txtClass = "-";
        if(p.classificacao === 'infantil') txtClass = "Infantil";
        else if(p.classificacao === 'adulto') txtClass = "Adulto";
        else if(p.classificacao) txtClass = p.classificacao; // Caso tenha outro valor
        mClass.textContent = txtClass;
    }
    // -------------------------------------------

    mPers.textContent = p.personagem;
    
    let textoCorModal = p.cor_1 || "";
    if (p.cor_2) {
        textoCorModal += " / " + p.cor_2;
    }
    if (!textoCorModal && p.cor) textoCorModal = p.cor;

    mCor.textContent = textoCorModal;
    mDesc.textContent = p.descricao || "Sem descrição.";
    
    let htmlPrice = "";
    const valAVista = formatarPrecoBR(p.valor).replace("R$", "").trim();
    htmlPrice += `<div class="modal-price-main"><small>R$</small> ${valAVista} <span style="font-size:0.5em; color:#27ae60; background:rgba(39,174,96,0.1); padding:2px 4px; border-radius:4px; vertical-align: middle;">À VISTA</span></div>`;
    
    const vParceladoTotal = parseFloat(p.valor_parcelado || 0);
    const qtdParcelas = parseInt(p.parcelas || 1);
    
    if (vParceladoTotal > 0 && qtdParcelas > 1) {
        const valParcela = vParceladoTotal / qtdParcelas;
        htmlPrice += `<div class="modal-price-sub" style="margin-top:5px; font-weight:500;">Ou em até ${qtdParcelas}x de ${formatarPrecoBR(valParcela)}</div>`;
    } else {
        htmlPrice += `<div class="modal-price-sub">Consulte opções de pagamento</div>`;
    }
    mPrecoBlock.innerHTML = htmlPrice;
    btnZapModal.onclick = () => abrirWhatsApp(p);
  }

  document.getElementById("modalCloseBtn").onclick = () => modal.classList.remove("open");
  document.getElementById("btnVoltarVitrine").onclick = () => modal.classList.remove("open");
  modal.onclick = (e) => { if(e.target===modal) modal.classList.remove("open"); };

function abrirWhatsApp(p) {
    const titulo = p.titulo ? p.titulo : `${p.modelo} ${p.personagem}`;
    const emojiOla = "\uD83D\uDC4B";        // 👋
    const emojiSacola = "\uD83D\uDECD\uFE0F"; // 🛍️
    const emojiTag = "\uD83D\uDD16";        // 🔖

    const txt = `Olá! ${emojiOla} Tenho interesse neste item do site da V10:

${emojiSacola} Produto: *${titulo}*
${emojiTag} Código: *#${p.id}*`;

    window.open(`https://api.whatsapp.com/send?phone=${WHATS_NUMERO}&text=${encodeURIComponent(txt)}`, "_blank");
  }

  // --- EVENTOS ---
  function initEvents() {
    // --- LIMPEZA CRUZADA: DIGITAÇÃO LIMPA FILTROS ---
    // Usamos debounce para não disparar a cada tecla, mas a limpeza visual é imediata
    searchInput.addEventListener('input', () => {
        // Se começou a digitar algo, limpa os filtros visuais
        if(searchInput.value.trim() !== "") {
            limparFiltrosVisuais();
        }
    });
    
    // O evento de busca real usa debounce de 300ms
    searchInput.addEventListener('input', debounce(() => aplicarFiltros(false), 300));

    precoMinInput.oninput = debounce(() => aplicarFiltros(false), 300);
    precoMaxInput.oninput = debounce(() => aplicarFiltros(false), 300);

    ordenacaoSelect.onchange = () => aplicarFiltros(true);

    const setupPillButtons = (container) => {
      const btns = container.querySelectorAll("button");
      btns.forEach(btn => {
        btn.onclick = () => {
          // --- LIMPEZA CRUZADA AO CLICAR ---
          if(searchInput.value.trim() !== "") {
              searchInput.value = "";
          }

          btns.forEach(b => b.classList.remove("active"));
          btn.classList.add("active");
          aplicarFiltros(true); 
        }
      });
    };

    setupPillButtons(filtroTipoContainer);
    setupPillButtons(filtroEstiloContainer);
    // --- ADICIONADO: SETUP DO NOVO FILTRO ---
    setupPillButtons(filtroClassificacaoContainer);
    // ----------------------------------------

    btnLimparFiltros.onclick = () => {
      searchInput.value = "";
      limparFiltrosVisuais();
      aplicarFiltros(true); 
    };
    
    btnFiltrosMobile.onclick = () => sidebarFiltros.classList.toggle("open");
  }

  async function load() {
    try {
      renderLoading(); 
      const r = await fetch('api/bolsas_estoque.php');
      const j = await r.json();
      produtos = j.data || [];
      criarFiltrosPersonagens(produtos);
      criarFiltrosCores(produtos);
      aplicarFiltros(false);
    } catch(e) { 
        console.error(e); 
        infoResumo.textContent="Erro ao carregar"; 
        productsGrid.innerHTML = "Erro ao conectar.";
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    initTheme(); initEvents(); load();
  });
</script>
<script>
  // --- SCRIPT PARA INSERIR ÍCONE NO MODAL ---
  document.addEventListener("DOMContentLoaded", () => {
      const btnZapModal = document.getElementById("btnWhatsDetalhes");
      const btnVoltarModal = document.getElementById("btnVoltarVitrine");
      
      const svgZap = `
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle; margin-bottom: 2px;">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M18.403 5.633A8.919 8.919 0 0 0 12.053 3c-4.948 0-8.976 4.027-8.978 8.977 0 1.582.413 3.126 1.198 4.488L3 21.116l4.759-1.249a8.981 8.981 0 0 0 4.29 1.093h.004c4.947 0 8.975-4.027 8.977-8.977a8.926 8.926 0 0 0-2.627-6.35m-6.35 13.812h-.003a7.446 7.446 0 0 1-3.798-1.041l-.272-.162-2.824.741.753-2.753-.177-.282a7.448 7.448 0 0 1-1.141-3.971c.002-4.114 3.349-7.461 7.465-7.461a7.413 7.413 0 0 1 5.275 2.188 7.42 7.42 0 0 1 2.183 5.279c-.002 4.114-3.349 7.462-7.461 7.462m4.093-5.589c-.225-.113-1.327-.655-1.533-.73-.205-.075-.354-.112-.504.112-.149.224-.579.73-.71.88-.131.149-.261.168-.486.056-.224-.112-.953-.351-1.815-1.12-.673-.6-1.125-1.334-1.256-1.559-.131-.224-.014-.345.099-.458.101-.101.224-.262.336-.393.112-.131.149-.224.224-.374.075-.149.037-.28-.019-.393-.056-.112-.504-1.214-.69-1.662-.181-.435-.366-.377-.504-.383-.131-.006-.28-.006-.43-.006-.149 0-.393.056-.599.28-.206.225-.785.767-.785 1.871s.804 2.171.916 2.321c.112.15 1.582 2.415 3.832 3.387 1.536.663 1.85.53 2.515.468.741-.069 1.327-.542 1.514-1.066.187-.524.187-.973.131-1.066-.056-.094-.206-.15-.43-.262" fill="#fff"/>
        </svg>
      `;
      
      if(btnZapModal) {
          btnZapModal.innerHTML = `${svgZap} WhatsApp`;
      }
      
      if(btnVoltarModal) {
          btnVoltarModal.innerHTML = "← Voltar";
      }
  });
</script>
</body>
</html>