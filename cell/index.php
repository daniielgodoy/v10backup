<?php
// vitrine_celulares.php (ou index.php da vitrine)
session_start();

// Se quiser bloquear para usuário logado, descomente:
if (!isset($_SESSION['usuario_logado'])) {
header("Location: login");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <title>Vitrine V10 - Celulares em Estoque</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <!-- CSS de tema (inicia no modo claro) -->
  <link id="themeStylesheet" rel="stylesheet" href="vitrine_celulares_light.css">

  <!-- Fonte Poppins / Inter -->
  <!-- Fonte Poppins / Inter -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

  <!-- Overrides específicos da logo -->
  <style>
    header.topbar .logo-area {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    header.topbar .logo-area .logo-badge {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      padding: 0;
      background: transparent !important;
      box-shadow: none !important;

      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;

      flex-shrink: 0;
    }

    header.topbar .logo-area .logo-badge img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
    }
    
  </style>
</head>
<body>

<header class="topbar">
  <div class="logo-area">
    <div class="logo-badge"><img src="/v10/images/logo.png" alt=""></div>
    <div class="logo-text">
      <span class="logo-main">Vitrine V10</span>
      <span class="logo-sub">Estoque de celulares</span>
    </div>
  </div>

  <div class="search-wrapper">
    <span class="search-icon">🔍</span>
    <input
      type="text"
      id="searchInput"
      placeholder="Buscar por marca, modelo ou variante… (ex: apple, iphone 13, apple iphone 13)"
    />
  </div>

  <div class="top-actions">
    <!-- BOTÃO DE TEMA -->
    <button class="action-btn" type="button" id="btnToggleTheme">
      <span class="icon" id="iconToggleTheme">☀️</span>
      <span class="label" id="labelToggleTheme">Modo claro</span>
    </button>



  </div>
</header>

<section class="filters-bar">
  <div class="title">
    <span>Filtrar vitrine</span>
  </div>

  <div class="chip-select">
    <label for="condicaoSelect">Condição</label>
    <select id="condicaoSelect">
      <option value="todos">Todos</option>
      <option value="novo">Novos</option>
      <option value="usado">Usados</option>
    </select>
    <span class="chevron">▼</span>
  </div>

  <div class="chip-select">
    <label for="marcaSelect">Marca</label>
    <select id="marcaSelect">
      <option value="todas">Todas as marcas</option>
      <!-- JS vai preencher dinamicamente com marcas do backend -->
    </select>
    <span class="chevron">▼</span>
  </div>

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
    <span>⚙️</span> <span>Filtros avançados</span>
  </button>
</section>

<main class="page-layout">
  <!-- SIDEBAR / FILTROS AVANÇADOS -->
  <aside class="sidebar" id="sidebarFiltros">
    <h2>Filtrar por:</h2>
    <small>Refine o mostruário de acordo com o interesse do cliente.</small>

    <div class="filter-section">
      <div class="filter-section-title">
        <span>Faixa de preço</span>
      </div>
      <div class="range-inputs">
        <input type="number" id="precoMin" placeholder="Mín. (R$)" min="0" />
        <span style="font-size:0.72rem;color:var(--text-soft);">–</span>
        <input type="number" id="precoMax" placeholder="Máx. (R$)" min="0" />
      </div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title">
        <span>Armazenamento</span>
      </div>
      <div class="filter-tags" id="filtroArmazenamento">
        <!-- JS popula tags (64GB, 128GB, 256GB...) baseados no estoque -->
      </div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title">
        <span>Memória RAM</span>
      </div>
      <div class="filter-tags" id="filtroRam">
        <!-- JS popula tags (4GB, 8GB...) -->
      </div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title">
        <span>Cor</span>
      </div>
      <div class="color-dots" id="filtroCores">
        <!-- JS cria dots com cores e nomes baseados nos produtos -->
      </div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title">
        <span>Estado</span>
      </div>
      <div class="filter-pill-row" id="filtroEstado">
        <button type="button" class="filter-pill" data-condicao="novo">Novo</button>
        <button type="button" class="filter-pill" data-condicao="usado">Usado</button>
      </div>
    </div>

    <button type="button" class="btn-clear-filters" id="btnLimparFiltros">
      <span>✕</span> <span>Limpar todos os filtros</span>
    </button>
  </aside>

  <!-- CONTEÚDO / GRID DE PRODUTOS -->
  <section class="content-area">
    <div class="content-header">
      <div class="content-header-title">
        <h1>Celulares em estoque</h1>
        <span id="infoResumo">Carregando aparelhos...</span>
      </div>
      <div class="content-header-meta" id="infoOrdenacao">
        Ordenado por relevância
      </div>
    </div>

    <div class="products-grid" id="productsGrid">
      <!-- JS renderiza os cards aqui -->
    </div>
  </section>
</main>

<!-- MODAL DETALHES -->
<div class="modal-overlay" id="modalDetalhes">
  <div class="modal-content">
    <button type="button" class="modal-close-btn" id="modalCloseBtn">✕</button>

    <div class="modal-visual" id="modalVisual">
      <span class="badge-condition badge-new" id="modalBadgeCondicao">NOVO</span>
      <span class="badge-highlight" id="modalBadgeDestaque" style="display:none;">DESTAQUE</span>

      <!-- setas do slider no modal -->
      <button type="button" class="slider-arrow slider-arrow-left" id="modalArrowPrev">‹</button>
      <button type="button" class="slider-arrow slider-arrow-right" id="modalArrowNext">›</button>

      <img id="modalFoto" src="" alt="Foto do aparelho" />
      <small id="modalCodigo">Código interno: #000</small>
    </div>

    <div class="modal-info">
      <div class="modal-title" id="modalTitulo">Marca Modelo</div>
      <div class="modal-subtitle" id="modalSubtitulo">Configurações e informações</div>

      <div class="modal-specs-grid">
        <div class="modal-spec-item">
          <span class="modal-spec-label">Marca</span>
          <span class="modal-spec-value" id="modalMarca"></span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Modelo</span>
          <span class="modal-spec-value" id="modalModelo"></span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Armazenamento</span>
          <span class="modal-spec-value" id="modalArmazenamento"></span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Memória RAM</span>
          <span class="modal-spec-value" id="modalRam"></span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Cor</span>
          <span class="modal-spec-value" id="modalCor"></span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Condição</span>
          <span class="modal-spec-value" id="modalCondicao"></span>
        </div>
        <div class="modal-spec-item">
          <span class="modal-spec-label">Saúde da bateria</span>
          <span class="modal-spec-value" id="modalSaude"></span>
        </div>
      </div>

      <div class="modal-description" id="modalDescricaoCompleta"></div>

      <div class="modal-price-block">
        <div class="modal-price-main" id="modalPreco">
          <small>R$</small> 0,00
        </div>
        <div class="modal-price-sub" id="modalPrecoInfo">
          Consulte condições de pagamento na loja.
        </div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-outline" id="btnVoltarVitrine">
          ← Voltar ao mostruário
        </button>
        <button type="button" class="btn-outline btn-whatsapp" id="btnWhatsDetalhes">
          💬 Chamar no WhatsApp
        </button>
      </div>
    </div>
  </div>
</div>

<!-- VARIÁVEL INICIAL (agora vazia, vamos preencher via fetch) -->
<script>
  const PRODUTOS_INICIAIS = [];

  // Número fixo da loja no WhatsApp (DDD + número, com 55 na frente)
  const WHATS_NUMERO = "5512991235862";</script>

<script>
  // =========================
  // TEMA (CLARO / ESCURO)
  // =========================

  const THEME_KEY = 'vitrine_v10_tema';
  const themeStylesheet = document.getElementById('themeStylesheet');
  const btnToggleTheme = document.getElementById('btnToggleTheme');
  const iconToggleTheme = document.getElementById('iconToggleTheme');
  const labelToggleTheme = document.getElementById('labelToggleTheme');

  function applyTheme(theme) {
    if (!themeStylesheet) return;

    if (theme === 'dark') {
      themeStylesheet.href = 'vitrine_celulares_dark.css';
      document.body.dataset.theme = 'dark';
      if (iconToggleTheme) iconToggleTheme.textContent = '🌙';
      if (labelToggleTheme) labelToggleTheme.textContent = 'Modo escuro';
    } else {
      themeStylesheet.href = 'vitrine_celulares_light.css';
      document.body.dataset.theme = 'light';
      if (iconToggleTheme) iconToggleTheme.textContent = '☀️';
      if (labelToggleTheme) labelToggleTheme.textContent = 'Modo claro';
    }

    localStorage.setItem(THEME_KEY, theme);
  }

  function initTheme() {
    let saved = localStorage.getItem(THEME_KEY);
    if (saved !== 'dark' && saved !== 'light') {
      saved = 'light';
    }
    applyTheme(saved);

    if (btnToggleTheme) {
      btnToggleTheme.addEventListener('click', () => {
        const current = document.body.dataset.theme || 'light';
        const next = current === 'light' ? 'dark' : 'light';
        applyTheme(next);
      });
    }
  }

  // =========================
  // LÓGICA JS DA VITRINE
  // =========================

  let produtos = [];
  let produtosFiltrados = [];

  const searchInput = document.getElementById("searchInput");
  const condicaoSelect = document.getElementById("condicaoSelect");
  const marcaSelect = document.getElementById("marcaSelect");
  const ordenacaoSelect = document.getElementById("ordenacaoSelect");
  const productsGrid = document.getElementById("productsGrid");
  const infoResumo = document.getElementById("infoResumo");
  const infoOrdenacao = document.getElementById("infoOrdenacao");

  const precoMinInput = document.getElementById("precoMin");
  const precoMaxInput = document.getElementById("precoMax");

  const filtroArmazenamento = document.getElementById("filtroArmazenamento");
  const filtroRam = document.getElementById("filtroRam");
  const filtroCores = document.getElementById("filtroCores");
  const filtroEstado = document.getElementById("filtroEstado");
  const btnLimparFiltros = document.getElementById("btnLimparFiltros");

  const btnFiltrosMobile = document.getElementById("btnFiltrosMobile");
  const sidebarFiltros = document.getElementById("sidebarFiltros");

  // Modal
  const modal = document.getElementById("modalDetalhes");
  const modalCloseBtn = document.getElementById("modalCloseBtn");
  const modalFoto = document.getElementById("modalFoto");
  const modalBadgeCondicao = document.getElementById("modalBadgeCondicao");
  const modalBadgeDestaque = document.getElementById("modalBadgeDestaque");
  const modalCodigo = document.getElementById("modalCodigo");
  const modalTitulo = document.getElementById("modalTitulo");
  const modalSubtitulo = document.getElementById("modalSubtitulo");
  const modalMarca = document.getElementById("modalMarca");
  const modalModelo = document.getElementById("modalModelo");
  const modalArmazenamento = document.getElementById("modalArmazenamento");
  const modalRam = document.getElementById("modalRam");
  const modalCor = document.getElementById("modalCor");
  const modalCondicao = document.getElementById("modalCondicao");
  const modalSaude = document.getElementById("modalSaude");
  const modalDescricaoCompleta = document.getElementById("modalDescricaoCompleta");
  const modalPreco = document.getElementById("modalPreco");
  const modalPrecoInfo = document.getElementById("modalPrecoInfo");
  const btnVoltarVitrine = document.getElementById("btnVoltarVitrine");
  const btnWhatsDetalhes = document.getElementById("btnWhatsDetalhes");
  const modalVisual = document.getElementById("modalVisual");
  const modalArrowPrev = document.getElementById("modalArrowPrev");
  const modalArrowNext = document.getElementById("modalArrowNext");

  if (modalArrowPrev) {
    modalArrowPrev.addEventListener("click", (e) => {
      e.stopPropagation();
      trocarFoto(modalVisual, -1);
    });
  }

  if (modalArrowNext) {
    modalArrowNext.addEventListener("click", (e) => {
      e.stopPropagation();
      trocarFoto(modalVisual, +1);
    });
  }

  let produtoAtualModal = null;

  const COR_MAP = {
    "preto": "#111111",
    "branco": "#ffffff",
    "verde": "#008000",
    "azul escuro": "#0000ff",
    "azul": "#48cae4",
    "roxo": "#af69cd",
    "rosa": "#ffc5d3",
    "laranja": "#ff7420",
    "titanium": "#b4b2a7",
    "dourado": "#d9b33e",
    "amarelo": "#ffed29",
    "vermelho": "#ff2c2c",
    "dourado": "#d9b33e",
    "cinza": "#575756ff",
  };

  function resolverCaminhoFoto(pathFromDb) {
    let f = (pathFromDb || '').trim();

    if (!f) {
      return 'https://via.placeholder.com/400x300?text=Vitrine+V10';
    }

    if (/^https?:\/\//i.test(f)) {
      if (/^https?:\/\/localhost(:\d+)?/i.test(f)) {
        return f.replace(/^https?:\/\/localhost(:\d+)?/i, window.location.origin);
      }
      return f;
    }

    if (f.startsWith('/')) {
      return window.location.origin + f;
    }

    return window.location.origin + '/v10/images/' + f;
  }

  function getFotoUrls(produto) {
    const urls = [];

    if (produto.foto_url) {
      urls.push(resolverCaminhoFoto(produto.foto_url));
    }
    if (produto.foto_url_2) {
      urls.push(resolverCaminhoFoto(produto.foto_url_2));
    }

    if (urls.length === 0) {
      urls.push('https://via.placeholder.com/400x300?text=Vitrine+V10');
    }

    return urls;
  }

  function normalizarTexto(str) {
    return (str || "").toString().toLowerCase().trim();
  }

  function formatarPrecoBR(valor) {
    return valor.toLocaleString("pt-BR", {
      style: "currency",
      currency: "BRL"
    });
  }

function atualizarMarcasSelect(lista) {
  const marcasUnicas = Array.from(
    new Set(
      lista
        .filter(p => p.status === "em_estoque" && (p.quantidade || 0) > 0)
        .map(p => p.marca)
    )
  ).sort((a, b) => a.localeCompare(b, "pt-BR"));

  marcaSelect.innerHTML = '<option value="todas">Todas as marcas</option>';
  marcasUnicas.forEach(marca => {
    const opt = document.createElement("option");
    opt.value = marca;
    opt.textContent = marca;
    marcaSelect.appendChild(opt);
  });
}


function criarTagsFiltro(lista, campo, containerElement) {
  containerElement.innerHTML = "";
  const valores = Array.from(
    new Set(
      lista
        .filter(p => p.status === "em_estoque" && (p.quantidade || 0) > 0)
        .map(p => p[campo])
        .filter(Boolean)
    )
  ).sort();
  valores.forEach(valor => {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "filter-tag";
    btn.textContent = valor;
    btn.dataset.valor = valor;
    btn.addEventListener("click", () => {
      btn.classList.toggle("active");
      aplicarFiltros();
    });
    containerElement.appendChild(btn);
  });
}


function criarDotsCores(lista) {
  filtroCores.innerHTML = "";
  const cores = Array.from(
    new Set(
      lista
        .filter(p => p.status === "em_estoque" && (p.quantidade || 0) > 0)
        .map(p => normalizarTexto(p.cor))
        .filter(Boolean)
    )
  );

  cores.forEach(cor => {
    const corNome = cor || "cor";
    const div = document.createElement("div");
    div.className = "color-dot";
    div.dataset.cor = cor;
    const hex = COR_MAP[cor] || "#f2f2f2";
    div.style.background = hex;
    div.dataset.colorName = corNome;
    div.addEventListener("click", () => {
      div.classList.toggle("active");
      aplicarFiltros();
    });
    filtroCores.appendChild(div);
  });
}



  function obterFiltrosSelecionados(container, attrName = "valor") {
    const ativos = Array.from(container.querySelectorAll(".active"));
    return ativos.map(el => el.dataset[attrName]);
  }

  function aplicarFiltros() {
    const termoBusca = normalizarTexto(searchInput.value);
    const condicao = condicaoSelect.value;
    const marca = marcaSelect.value;
    const ordenacao = ordenacaoSelect.value;

    const precoMin = parseFloat((precoMinInput.value || "").replace(",", ".")) || null;
    const precoMax = parseFloat((precoMaxInput.value || "").replace(",", ".")) || null;

    const armazenamentosSelecionados = obterFiltrosSelecionados(filtroArmazenamento, "valor");
    const ramsSelecionadas = obterFiltrosSelecionados(filtroRam, "valor");
    const coresSelecionadas = obterFiltrosSelecionados(filtroCores, "cor");

    const estadosSelecionados = Array.from(
      filtroEstado.querySelectorAll(".filter-pill.active")
    ).map(btn => btn.dataset.condicao);

let lista = produtos.filter(
  p => p.status === "em_estoque" && (p.quantidade || 0) > 0
);

if (termoBusca) {
  const termos = termoBusca.split(/\s+/).filter(Boolean);
  lista = lista.filter(p => {
    const haystack = `${p.marca} ${p.modelo}`.toLowerCase();
    return termos.every(t => haystack.includes(t));
  });
}


    if (condicao !== "todos") {
      lista = lista.filter(p => normalizarTexto(p.condicao) === condicao);
    }

    if (estadosSelecionados.length > 0) {
      lista = lista.filter(p => estadosSelecionados.includes(normalizarTexto(p.condicao)));
    }

    if (marca !== "todas") {
      lista = lista.filter(p => p.marca === marca);
    }

    lista = lista.filter(p => {
      const v = parseFloat(p.valor || 0);
      if (precoMin !== null && v < precoMin) return false;
      if (precoMax !== null && v > precoMax) return false;
      return true;
    });

    if (armazenamentosSelecionados.length > 0) {
      lista = lista.filter(p => armazenamentosSelecionados.includes(p.armazenamento));
    }

    if (ramsSelecionadas.length > 0) {
      lista = lista.filter(p => ramsSelecionadas.includes(p.ram));
    }

    if (coresSelecionadas.length > 0) {
      lista = lista.filter(p => coresSelecionadas.includes(normalizarTexto(p.cor)));
    }

    if (ordenacao === "menor_preco") {
      lista.sort((a, b) => (a.valor || 0) - (b.valor || 0));
      infoOrdenacao.textContent = "Ordenado por menor preço";
    } else if (ordenacao === "maior_preco") {
      lista.sort((a, b) => (b.valor || 0) - (a.valor || 0));
      infoOrdenacao.textContent = "Ordenado por maior preço";
    } else if (ordenacao === "mais_recentes") {
      lista.sort((a, b) => {
        const da = new Date(a.criado_em || a.created_at || 0);
        const db = new Date(b.criado_em || b.created_at || 0);
        return db - da;
      });
      infoOrdenacao.textContent = "Ordenado por mais recentes";
    } else {
      lista.sort((a, b) => {
        if ((b.destaque ? 1 : 0) - (a.destaque ? 1 : 0) !== 0) {
          return (b.destaque ? 1 : 0) - (a.destaque ? 1 : 0);
        }
        const da = new Date(a.criado_em || a.created_at || 0);
        const db = new Date(b.criado_em || b.created_at || 0);
        return db - da;
      });
      infoOrdenacao.textContent = "Ordenado por relevância";
    }

    produtosFiltrados = lista;
    renderizarProdutos();
  }

  function trocarFoto(wrapper, delta) {
    const img = wrapper.querySelector("img");
    if (!img || !img._urls || img._urls.length <= 1) return;

    const total = img._urls.length;
    let idx = parseInt(img.dataset.index || "0", 10);

    idx = (idx + delta + total) % total;
    img.dataset.index = String(idx);
    img.src = img._urls[idx];
  }
  function abrirWhatsApp(produto, origem = "card") {
    const titulo = `${produto.marca || ""} ${produto.modelo || ""}`.trim();

    const pedacos = [];
    if (produto.armazenamento) pedacos.push(produto.armazenamento);
    if (produto.ram) pedacos.push(produto.ram);
    if (produto.cor) pedacos.push(produto.cor);

    const config = pedacos.length ? ` (${pedacos.join(", ")})` : "";

    const preco = produto.valor
      ? formatarPrecoBR(produto.valor)
      : "";

    const urlVitrine = window.location.href;

    const msg =
      `Olá! Tenho interesse no aparelho:\n` +
      `• ${titulo}${config}\n` +
      (preco ? `• Preço anunciado: ${preco}\n` : "") +
      `• ID interno: #${produto.id}\n\n` +
      `Vi este aparelho na vitrine V10: ${urlVitrine}`;

    const url = `https://wa.me/${WHATS_NUMERO}?text=` + encodeURIComponent(msg);

    window.open(url, "_blank");
  }

function renderizarProdutos() {
  productsGrid.innerHTML = "";

  if (produtosFiltrados.length === 0) {
    infoResumo.textContent = "Nenhum aparelho encontrado com os filtros atuais.";
    const msg = document.createElement("div");
    msg.style.padding = "1.5rem 0.5rem";
    msg.style.fontSize = "0.86rem";
    msg.style.color = "#9da1bf";
    msg.textContent = "Ajuste a busca ou os filtros para encontrar outro aparelho no estoque.";
    productsGrid.appendChild(msg);
    return;
  }

  infoResumo.textContent = `Mostrando ${produtosFiltrados.length} aparelho(s) em estoque`;

produtosFiltrados.forEach(produto => {
  if (!produto.quantidade || produto.quantidade <= 0) return; // segurança extra

  const card = document.createElement("article");
    card.className = "product-card";
    card.dataset.id = produto.id;

    // BADGES
    const badgeCondicao = document.createElement("span");
    badgeCondicao.className = "badge-condition " +
      (normalizarTexto(produto.condicao) === "novo" ? "badge-new" : "badge-used");
    badgeCondicao.textContent = normalizarTexto(produto.condicao) === "novo" ? "NOVO" : "USADO";

    let badgeDestaque = null;
    if (produto.destaque) {
      badgeDestaque = document.createElement("span");
      badgeDestaque.className = "badge-highlight";
      badgeDestaque.textContent = "DESTAQUE";
    }

    // IMAGEM
    const wrapperImg = document.createElement("div");
    wrapperImg.className = "product-image-wrapper";

    const fotoUrls = getFotoUrls(produto);
    const img = document.createElement("img");
    img.src = fotoUrls[0];
    img.alt = `${produto.marca} ${produto.modelo}`;
    img._urls = fotoUrls;
    img.dataset.index = "0";

    wrapperImg.appendChild(img);
    wrapperImg.appendChild(badgeCondicao);
    if (badgeDestaque) wrapperImg.appendChild(badgeDestaque);

    if (fotoUrls.length > 1) {
      const btnPrev = document.createElement("button");
      btnPrev.type = "button";
      btnPrev.className = "slider-arrow slider-arrow-left";
      btnPrev.innerHTML = "‹";

      const btnNext = document.createElement("button");
      btnNext.type = "button";
      btnNext.className = "slider-arrow slider-arrow-right";
      btnNext.innerHTML = "›";

      btnPrev.addEventListener("click", (e) => {
        e.stopPropagation();
        trocarFoto(wrapperImg, -1);
      });

      btnNext.addEventListener("click", (e) => {
        e.stopPropagation();
        trocarFoto(wrapperImg, +1);
      });

      wrapperImg.appendChild(btnPrev);
      wrapperImg.appendChild(btnNext);
    }

    // TÍTULO
    const title = document.createElement("div");
    title.className = "product-title";

    const partesConfig = [];
    if (produto.cor) {
      partesConfig.push(produto.cor);
    }

    title.innerHTML = `
      <span class="marca">${produto.marca} </span>
      <span class="modelo">${produto.modelo}</span>
      ${partesConfig.length
        ? `<span class="config"> · ${partesConfig.join(" · ")}</span>`
        : ""
      }
    `;

    // META (armazenamento + RAM) – SEM BOLINHA
    const meta = document.createElement("div");
    meta.className = "product-meta";

    const armText = produto.armazenamento
      ? `${produto.armazenamento} Armazenamento`
      : "";

    const ramText = produto.ram
      ? `${produto.ram} RAM`
      : "";

    meta.innerHTML = `
      ${armText ? `<span>${armText}</span>` : ""}
      ${ramText ? `<span>${ramText}</span>` : ""}
    `;

    // SAÚDE BATERIA – SEMPRE EXISTE (padroniza altura)
    const bateria = document.createElement("div");
    bateria.className = "product-battery";
    let saude = produto.saude_bateria || "";
    if (saude && !String(saude).includes("%")) {
      saude = saude + "%";
    }
    bateria.innerHTML = `<span class="label">Saúde da bateria: </span>${saude || "—"}`;

    // PREÇO – BLOCO PADRÃO
    const preco = document.createElement("div");
    preco.className = "product-price";
    const valorFormatado = formatarPrecoBR(produto.valor || 0).replace("R$", "").trim();
    preco.innerHTML = `
      <div class="product-price-main"><small>R$</small> ${valorFormatado}</div>
      <div class="product-price-sub">Consulte condições de pagamento.</div>
    `;

    // DESCRIÇÃO – SEMPRE EXISTE, ALTURA FIXA VIA CSS
    const desc = document.createElement("div");
    desc.className = "product-description";
    const textoDesc = (produto.descricao || "").trim();
    desc.textContent = textoDesc || "";

    // FOOTER
    const footer = document.createElement("div");
    footer.className = "card-footer";

    const footerLeft = document.createElement("div");
    footerLeft.className = "card-footer-left";
    const qtdTxt = produto.quantidade && produto.quantidade > 0
      ? ` · ${produto.quantidade} un. em estoque`
      : "";
    footerLeft.textContent = "Estoque V10 · ID #" + produto.id + qtdTxt;

    const footerRight = document.createElement("div");
    footerRight.className = "card-footer-right";

    const btnDetalhes = document.createElement("button");
    btnDetalhes.type = "button";
    btnDetalhes.className = "btn btn-primary";
    btnDetalhes.textContent = "Ver detalhes";
    btnDetalhes.addEventListener("click", () => abrirModalDetalhes(produto));

    const btnWhats = document.createElement("button");
    btnWhats.type = "button";
    btnWhats.className = "btn btn-whatsapp";
    btnWhats.innerHTML = "💬 WhatsApp";
    btnWhats.addEventListener("click", (e) => {
      e.stopPropagation();
      abrirWhatsApp(produto, "card");
    });


    footerRight.appendChild(btnDetalhes);
    footerRight.appendChild(btnWhats);

    footer.appendChild(footerLeft);
    footer.appendChild(footerRight);

    // MONTA CARD NA ORDEM FIXA
    card.appendChild(wrapperImg);
    card.appendChild(title);
    card.appendChild(meta);
    card.appendChild(bateria);
    card.appendChild(preco);
    card.appendChild(desc);
    card.appendChild(footer);

    productsGrid.appendChild(card);
  });
}


  function abrirModalDetalhes(produto) {
    produtoAtualModal = produto;
    modal.classList.add("open");

    const fotos = getFotoUrls(produto);

    modalFoto.src = fotos[0];
    modalFoto.alt = `${produto.marca} ${produto.modelo}`.trim();
    modalFoto._urls = fotos;
    modalFoto.dataset.index = "0";

    if (fotos.length > 1) {
      if (modalArrowPrev) modalArrowPrev.style.display = "flex";
      if (modalArrowNext) modalArrowNext.style.display = "flex";
    } else {
      if (modalArrowPrev) modalArrowPrev.style.display = "none";
      if (modalArrowNext) modalArrowNext.style.display = "none";
    }

    const condicaoNormalizada = normalizarTexto(produto.condicao || "");
    const isNovo = condicaoNormalizada === "novo";

    modalBadgeCondicao.textContent = isNovo ? "NOVO" : "USADO";
    modalBadgeCondicao.classList.toggle("badge-new", isNovo);
    modalBadgeCondicao.classList.toggle("badge-used", !isNovo);

    if (produto.destaque) {
      modalBadgeDestaque.style.display = "inline-flex";
    } else {
      modalBadgeDestaque.style.display = "none";
    }

    modalCodigo.textContent = "Código interno: #" + produto.id;
    modalTitulo.textContent = `${produto.marca || ""} ${produto.modelo || ""}`.trim();

    const partesSubtitulo = [];
    if (produto.armazenamento) partesSubtitulo.push(produto.armazenamento);
    if (produto.ram) partesSubtitulo.push(produto.ram);
    if (produto.cor) partesSubtitulo.push(produto.cor);
    modalSubtitulo.textContent = partesSubtitulo.join(" · ") || "Configurações e informações";

    modalMarca.textContent         = produto.marca         || "—";
    modalModelo.textContent        = produto.modelo        || "—";
    modalArmazenamento.textContent = produto.armazenamento || "—";
    modalRam.textContent           = produto.ram           || "—";
    modalCor.textContent           = produto.cor           || "—";
    modalCondicao.textContent      = isNovo ? "Novo" : "Usado";

    let saude = produto.saude_bateria || "";
    if (saude && !String(saude).includes("%")) {
      saude = saude + "%";
    }
    modalSaude.textContent = saude || "—";

    modalDescricaoCompleta.textContent =
      produto.descricao && produto.descricao.trim() !== ""
        ? produto.descricao
        : "Aparelho sem descrição detalhada.";

    const precoFormatado = formatarPrecoBR(produto.valor || 0);
    modalPreco.innerHTML = `<small>R$</small> ${precoFormatado.replace("R$", "").trim()}`;
    modalPrecoInfo.textContent =
      "Consulte condições de pagamento, parcelamento e desconto à vista.";

    btnWhatsDetalhes.onclick = () => {
      abrirWhatsApp(produto, "modal");
    };

  }

  function fecharModalDetalhes() {
    modal.classList.remove("open");
    produtoAtualModal = null;
  }

  function limparFiltros() {
    searchInput.value = "";
    condicaoSelect.value = "todos";
    marcaSelect.value = "todas";
    ordenacaoSelect.value = "relevancia";
    precoMinInput.value = "";
    precoMaxInput.value = "";

    filtroArmazenamento.querySelectorAll(".filter-tag").forEach(t => t.classList.remove("active"));
    filtroRam.querySelectorAll(".filter-tag").forEach(t => t.classList.remove("active"));
    filtroCores.querySelectorAll(".color-dot").forEach(d => d.classList.remove("active"));
    filtroEstado.querySelectorAll(".filter-pill").forEach(p => p.classList.remove("active"));

    aplicarFiltros();
  }

  function inicializarEventos() {
    searchInput.addEventListener("input", aplicarFiltros);
    condicaoSelect.addEventListener("change", aplicarFiltros);
    marcaSelect.addEventListener("change", aplicarFiltros);
    ordenacaoSelect.addEventListener("change", aplicarFiltros);
    precoMinInput.addEventListener("input", aplicarFiltros);
    precoMaxInput.addEventListener("input", aplicarFiltros);

    filtroEstado.querySelectorAll(".filter-pill").forEach(btn => {
      btn.addEventListener("click", () => {
        btn.classList.toggle("active");
        aplicarFiltros();
      });
    });

    btnLimparFiltros.addEventListener("click", limparFiltros);

    btnFiltrosMobile.addEventListener("click", () => {
      sidebarFiltros.classList.toggle("open");
    });

    modalCloseBtn.addEventListener("click", fecharModalDetalhes);
    btnVoltarVitrine.addEventListener("click", fecharModalDetalhes);

    modal.addEventListener("click", (e) => {
      if (e.target === modal) {
        fecharModalDetalhes();
      }
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && modal.classList.contains("open")) {
        fecharModalDetalhes();
      }
    });
  }

  async function carregarProdutos() {
    try {
      const resp = await fetch('api/celulares_estoque.php?page=1&per_page=200');
      const json = await resp.json();

      if (!json.success) {
        throw new Error(json.error || 'Erro ao carregar celulares');
      }

      produtos = Array.isArray(json.data) ? json.data : [];

      atualizarMarcasSelect(produtos);
      criarTagsFiltro(produtos, "armazenamento", filtroArmazenamento);
      criarTagsFiltro(produtos, "ram", filtroRam);
      criarDotsCores(produtos);

      aplicarFiltros();
    } catch (err) {
      console.error(err);
      infoResumo.textContent = "Erro ao carregar aparelhos do estoque.";
      productsGrid.innerHTML = "<div style='padding:1.5rem 0.5rem;font-size:0.86rem;color:#f19999;'>Não foi possível carregar a vitrine agora. Tente novamente em alguns instantes.</div>";
    }
  }

  document.addEventListener("DOMContentLoaded", () => {
    initTheme();          // aplica tema salvo e configura o botão
    inicializarEventos(); // eventos da vitrine
    carregarProdutos();   // carrega os aparelhos
  });
</script>

</body>
</html>
