<?php
session_start();
// 1. SEGURANÇA: Se não estiver logado, manda pro login
if (!isset($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
    header("Location: cadastro.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <title>Admin - Editar Vitrine</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

  <link id="themeStylesheet" rel="stylesheet" href="vitrine_celulares_light.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

  <style>
    /* --- CSS DO INDEX ORIGINAL (Mantido para garantir fidelidade) --- */
    :root { --bg-loading: #f0f0f0; }
    [data-theme="dark"] { --bg-loading: #2c2c2c; }
    
    /* Copie aqui os estilos criticos do index.php se não estiverem no .css externo */
    /* ... (Para economizar espaço, assumo que o vitrine_celulares_light.css cuida da base) ... */
    
    /* --- ESTILOS EXTRAS PARA O ADMIN --- */
    .admin-bar {
        background: #2c3e50; color: #fff; padding: 10px 20px;
        display: flex; justify-content: space-between; align-items: center;
        font-size: 0.9rem; margin-bottom: 20px; border-radius: 0 0 8px 8px;
    }
    .admin-bar a { color: #fff; text-decoration: none; margin-left: 15px; font-weight: 600; padding: 5px 10px; border: 1px solid rgba(255,255,255,0.3); border-radius: 4px; }
    .admin-bar a:hover { background: rgba(255,255,255,0.1); }

    /* Botões de Ação do Admin */
    .btn-admin-edit {
        background-color: #3498db; color: white; border: none; padding: 8px; border-radius: 6px; cursor: pointer; font-weight: 600; flex: 1;
    }
    .btn-admin-delete {
        background-color: #e74c3c; color: white; border: none; padding: 8px; border-radius: 6px; cursor: pointer; font-weight: 600; width: 40px;
    }

    /* Modal de Edição (Formulário) */
    .form-group { margin-bottom: 12px; }
    .form-group label { display: block; font-size: 0.8rem; font-weight: 600; color: #555; margin-bottom: 4px; }
    .form-group input, .form-group select, .form-group textarea {
        width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem; font-family: 'Inter', sans-serif; box-sizing: border-box;
    }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
    
    /* Ocultar Intro no Admin */
    .intro-overlay { display: none !important; } 

    /* Badge e Cores */
    .badge-highlight { position: absolute; top: -4px; left: 8px; z-index: 5; font-size: 0; color: transparent; background: transparent; padding: 0; border: none; box-shadow: none; }
    .badge-highlight::before { content: '★'; font-size: 2.4rem; color: #ffc107; text-shadow: 0px 0px 3px #ffffff, 0px 0px 3px #ffffff, 0px 2px 6px rgba(0,0,0,0.4); visibility: visible; filter: drop-shadow(0 0 1px rgba(255, 193, 7, 0.5)); }
    .badge-kit { position: absolute; bottom: 8px; right: 8px; background-color: #8e44ad; color: #fff; font-size: 0.7rem; font-weight: 700; padding: 4px 8px; border-radius: 6px; z-index: 2; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
    
    .color-dot { width: 20px; height: 20px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 0 1px #ddd; cursor: pointer; }
    .color-dot.active { box-shadow: 0 0 0 2px var(--primary); transform: scale(1.1); }
  </style>
</head>
<body>

<div class="admin-bar">
    <div>🔒 <strong>Painel de Edição</strong></div>
    <div>
        <a href="cadastro.php">Novo Produto +</a>
        <a href="index.php" target="_blank">Ver Site Oficial ↗</a>
        <a href="cadastro.php?sair=true" style="border-color: #e74c3c; background: #e74c3c;">Sair</a>
    </div>
</div>

<main class="page-layout" style="margin-top: 0;">
  
  <aside class="sidebar" id="sidebarFiltros">
    <h2>Filtros</h2>
    <small>Encontre o produto para editar.</small>

    <div style="margin-bottom: 20px;">
        <input type="text" id="searchInput" placeholder="Buscar por nome, id..." style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 8px;">
    </div>

    <div class="filter-section">
      <div class="filter-section-title"><span>Composição</span></div>
      <div class="filter-pill-row" id="filtroTipoContainer">
        <button type="button" class="filter-pill active" data-valor="todos">Todos</button>
        <button type="button" class="filter-pill" data-valor="kit">Kits</button>
        <button type="button" class="filter-pill" data-valor="avulso">Avulsos</button>
      </div>
    </div>

    <div class="filter-section">
      <div class="filter-section-title"><span>Cor</span></div>
      <div class="color-dots" id="filtroCores" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
    </div>
    
    <div class="filter-section">
      <div class="filter-section-title"><span>Status</span></div>
      <select id="filtroStatus" style="width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #ccc;">
          <option value="todos">Todos</option>
          <option value="em_estoque" selected>Em Estoque</option>
          <option value="sem_estoque">Sem Estoque</option>
      </select>
    </div>

    <button type="button" class="btn-clear-filters" id="btnLimparFiltros">Limpar Filtros</button>
  </aside>

  <section class="content-area">
    <div class="content-header">
      <div class="content-header-title">
        <h1>Produtos</h1>
        <span id="infoResumo">Carregando...</span>
      </div>
      <div class="pagination-container" id="paginationTop"></div>
    </div>
    
    <div class="products-grid" id="productsGrid"></div>

    <div class="pagination-container" id="paginationBottom"></div>
  </section>
</main>

<div class="modal-overlay" id="modalEdicao" style="display:none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.8); z-index: 9999; align-items: center; justify-content: center;">
  <div class="modal-content" style="background: #fff; width: 95%; max-width: 600px; max-height: 90vh; overflow-y: auto; border-radius: 12px; padding: 25px; position: relative;">
    <button type="button" class="modal-close-btn" onclick="fecharModal()" style="position: absolute; top: 15px; right: 15px; border: none; background: transparent; font-size: 1.5rem; cursor: pointer;">✕</button>
    
    <h2 style="margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 10px;">Editar Produto <small id="displayId" style="color:#888; font-size: 0.8rem;"></small></h2>
    
    <form id="formEdicao">
        <input type="hidden" name="id" id="editId">
        
        <div class="form-group">
            <label>Título Personalizado</label>
            <input type="text" name="titulo" id="editTitulo">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Personagem *</label>
                <input type="text" name="personagem" id="editPersonagem" required>
            </div>
            <div class="form-group">
                <label>Modelo *</label>
                <input type="text" name="modelo" id="editModelo" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Cor Principal</label>
                <input type="text" name="cor_1" id="editCor1">
            </div>
            <div class="form-group">
                <label>Cor Secundária</label>
                <input type="text" name="cor_2" id="editCor2">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Tipo</label>
                <select name="tipo" id="editTipo">
                    <option value="avulso">Avulso</option>
                    <option value="kit">Kit</option>
                </select>
            </div>
            <div class="form-group">
                <label>Estilo</label>
                <select name="estilo" id="editEstilo">
                    <option value="rodinha">Rodinha</option>
                    <option value="costas">Costas</option>
                    <option value="outros">Outros</option>
                </select>
            </div>
        </div>

        <div class="form-row-3">
            <div class="form-group">
                <label>Valor (R$)</label>
                <input type="number" step="0.01" name="valor" id="editValor">
            </div>
            <div class="form-group">
                <label>V. Parcelado</label>
                <input type="number" step="0.01" name="valor_parcelado" id="editValorParcelado">
            </div>
             <div class="form-group">
                <label>Parc.</label>
                <input type="number" name="parcelas" id="editParcelas">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Estoque</label>
                <input type="number" name="quantidade" id="editQuantidade">
            </div>
             <div class="form-group">
                <label>Destaque</label>
                <select name="destaque" id="editDestaque">
                    <option value="0">Normal</option>
                    <option value="1">⭐ Destaque</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Descrição</label>
            <textarea name="descricao" id="editDescricao" rows="3"></textarea>
        </div>
        
        <div style="margin-top: 20px; display: flex; gap: 10px;">
            <button type="submit" style="flex: 2; padding: 14px; background: #27ae60; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 1rem;">SALVAR ALTERAÇÕES</button>
            <button type="button" onclick="fecharModal()" style="flex: 1; padding: 14px; background: #ccc; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">CANCELAR</button>
        </div>
    </form>
  </div>
</div>

<script>
  // COPIAR TODO O JAVASCRIPT DE LÓGICA DO INDEX.PHP AQUI
  // E FAZER AS ADAPTAÇÕES ABAIXO:

  // VARIÁVEIS GLOBAIS
  let produtos = [];
  let produtosFiltrados = [];
  let paginaAtual = 1;
  const ITENS_POR_PAGINA = 12;

  // MAPA DE CORES
  const COR_MAP = {
    "preto": "#212121", "branco": "#ffffff", "cinza": "#9e9e9e", "prata": "#c0c0c0",
    "vermelho": "#f44336", "vinho": "#880e4f", "rosa": "#e91e63", "pink": "#c2185b",
    "lilas": "#ce93d8", "roxo": "#9c27b0", "azul": "#2196f3", "azul escuro": "#0d47a1",
    "azul marinho": "#1a237e", "azul claro": "#90caf9", "turquesa": "#00bcd4",
    "verde": "#4caf50", "verde agua": "#009688", "amarelo": "#ffeb3b", "dourado": "#ffd700",
    "laranja": "#ff9800", "bege": "#f5f5dc", "marrom": "#795548",
    "refletivo": "#b0bec5", "jeans": "#5c6bc0", 
    "colorido": "linear-gradient(45deg, #f44336, #ffeb3b, #2196f3)"
  };

  // Elementos
  const grid = document.getElementById("productsGrid");
  const searchInput = document.getElementById("searchInput");
  const filtroStatus = document.getElementById("filtroStatus");
  const modal = document.getElementById("modalEdicao");
  
  // Funções Auxiliares (Normalizar, Levenshtein, etc - iguais ao index)
  function normalizarTexto(str) { return (str || "").toString().toLowerCase().trim(); }
  function formatarPrecoBR(v) { return parseFloat(v).toLocaleString("pt-BR", {style:"currency", currency:"BRL"}); }
  
  // Carregamento
  async function load() {
    grid.innerHTML = '<div style="padding:20px; text-align:center;">Carregando painel de edição...</div>';
    try {
        const r = await fetch('api/bolsas_estoque.php');
        const j = await r.json();
        produtos = j.data || [];
        criarFiltrosCores(produtos);
        aplicarFiltros();
    } catch(e) { console.error(e); grid.innerHTML = 'Erro ao carregar.'; }
  }

  // Filtros (Adaptado para Admin)
  function aplicarFiltros() {
    const termo = searchInput.value.trim().toLowerCase();
    const status = filtroStatus.value;
    const tipo = document.querySelector("#filtroTipoContainer .active").dataset.valor;
    const coresAtivas = Array.from(document.querySelectorAll("#filtroCores .active")).map(d => d.dataset.cor);

    let lista = produtos;

    // Filtro de Status (Importante para Admin ver estoque zerado)
    if (status === 'em_estoque') lista = lista.filter(p => p.quantidade > 0);
    if (status === 'sem_estoque') lista = lista.filter(p => p.quantidade <= 0);

    if (termo) {
        lista = lista.filter(p => {
             const txt = `${p.titulo} ${p.personagem} ${p.modelo} ${p.cor_1} ${p.cor_2} ${p.id}`.toLowerCase();
             return txt.includes(termo);
        });
    }

    if(tipo !== 'todos') lista = lista.filter(p => (p.tipo || 'avulso') === tipo);
    
    if (coresAtivas.length > 0) {
        lista = lista.filter(p => {
            const c1 = p.cor_1 ? normalizarTexto(p.cor_1) : "";
            const c2 = p.cor_2 ? normalizarTexto(p.cor_2) : "";
            return coresAtivas.includes(c1) || coresAtivas.includes(c2);
        });
    }

    // Ordenação Padrão: Mais recentes primeiro no Admin
    lista.sort((a,b) => b.id - a.id);

    produtosFiltrados = lista;
    renderizarProdutos();
  }

  function renderizarProdutos() {
      grid.innerHTML = "";
      if(produtosFiltrados.length === 0) { grid.innerHTML = "<div>Nada encontrado.</div>"; return; }
      
      // Paginação simples para o Admin
      const produtosPagina = produtosFiltrados.slice(0, 50); // Mostra 50 por vez pra facilitar

      produtosPagina.forEach(p => {
          const card = document.createElement("article");
          // Reusa as classes do CSS do index para manter o visual
          card.className = "product-card";
          card.style.background = "#fff";
          card.style.border = "1px solid #ddd";
          card.style.borderRadius = "12px";
          card.style.overflow = "hidden";
          card.style.display = "flex";
          card.style.flexDirection = "column";

          // Imagem
          const imgUrl = p.foto1 || 'https://via.placeholder.com/300';
          
          // Labels
          let selo = p.destaque ? '<span class="badge-highlight">★</span>' : '';
          let kit = p.tipo === 'kit' ? '<span class="badge-kit">KIT</span>' : '';
          
          // Textos
          const titulo = p.titulo ? p.titulo : `${p.personagem} - ${p.modelo}`;
          let corTxt = p.cor_1 || '';
          if(p.cor_2) corTxt += ' / ' + p.cor_2;

          card.innerHTML = `
            <div style="position:relative; width:100%; padding-top:125%; background:#eee;">
                <img src="${imgUrl}" style="position:absolute; top:0; left:0; width:100%; height:100%; object-fit:cover;">
                ${selo} ${kit}
                <div style="position:absolute; bottom:5px; left:5px; background:rgba(0,0,0,0.6); color:#fff; font-size:0.7rem; padding:2px 5px; border-radius:4px;">Ref: ${p.id}</div>
                <div style="position:absolute; bottom:5px; right:5px; background:rgba(255,255,255,0.9); color:#000; font-size:0.7rem; padding:2px 5px; border-radius:4px;">Qtd: ${p.quantidade}</div>
            </div>
            <div style="padding:10px; flex:1;">
                <div style="font-weight:600; font-size:0.9rem; margin-bottom:5px; line-height:1.2; height:2.4em; overflow:hidden;">${titulo}</div>
                <div style="font-size:0.8rem; color:#666;">${corTxt}</div>
                <div style="font-weight:bold; color:#2ecc71; margin-top:5px;">R$ ${parseFloat(p.valor).toFixed(2)}</div>
            </div>
            <div style="padding:10px; display:flex; gap:5px; border-top:1px solid #eee;">
                <button type="button" class="btn-admin-edit" onclick='abrirEdicao(${JSON.stringify(p)})'>EDITAR</button>
                <button type="button" class="btn-admin-delete" onclick="excluirProduto(${p.id})">🗑</button>
            </div>
          `;
          grid.appendChild(card);
      });
      document.getElementById("infoResumo").textContent = `${produtosFiltrados.length} produtos`;
  }

  // Lógica de Cores (Copiada do Index)
  function criarFiltrosCores(lista) {
    const divCores = document.getElementById("filtroCores");
    divCores.innerHTML = "";
    const coresSet = new Set();
    lista.forEach(p => {
        if (p.cor_1) coresSet.add(normalizarTexto(p.cor_1));
        if (p.cor_2) coresSet.add(normalizarTexto(p.cor_2));
    });
    Array.from(coresSet).sort().forEach(cor => {
        if(!cor) return;
        const d = document.createElement("div");
        d.className = "color-dot"; d.dataset.cor = cor;
        d.title = cor;
        if(COR_MAP[cor]) d.style.background = COR_MAP[cor];
        else d.style.backgroundColor = cor;
        
        d.onclick = () => { d.classList.toggle("active"); aplicarFiltros(); };
        divCores.appendChild(d);
    });
  }

  // --- FUNÇÕES DE ADMINISTRAÇÃO ---

  window.abrirEdicao = function(p) {
      document.getElementById('editId').value = p.id;
      document.getElementById('displayId').innerText = `#${p.id}`;
      document.getElementById('editTitulo').value = p.titulo || '';
      document.getElementById('editPersonagem').value = p.personagem;
      document.getElementById('editModelo').value = p.modelo;
      document.getElementById('editCor1').value = p.cor_1 || '';
      document.getElementById('editCor2').value = p.cor_2 || '';
      document.getElementById('editTipo').value = p.tipo;
      document.getElementById('editEstilo').value = p.estilo;
      document.getElementById('editValor').value = p.valor;
      document.getElementById('editValorParcelado').value = p.valor_parcelado;
      document.getElementById('editParcelas').value = p.parcelas;
      document.getElementById('editQuantidade').value = p.quantidade;
      document.getElementById('editDestaque').value = p.destaque ? 1 : 0;
      document.getElementById('editDescricao').value = p.descricao || '';
      
      modal.style.display = 'flex';
  }

  window.fecharModal = function() {
      modal.style.display = 'none';
  }

  // SUBMIT DO FORMULÁRIO DE EDIÇÃO
  document.getElementById('formEdicao').addEventListener('submit', async (e) => {
      e.preventDefault();
      if(!confirm("Salvar alterações neste produto?")) return;

      const btn = e.target.querySelector('button[type="submit"]');
      const original = btn.innerText;
      btn.innerText = "Salvando..."; btn.disabled = true;

      const fd = new FormData(e.target);

      try {
          const r = await fetch('api/editar_produto.php', {method: 'POST', body: fd});
          const j = await r.json();
          if(j.success) {
              alert("Produto atualizado com sucesso!");
              fecharModal();
              load(); // Recarrega a lista
          } else {
              alert("Erro: " + j.error);
          }
      } catch(err) { alert("Erro de conexão"); }
      btn.innerText = original; btn.disabled = false;
  });

  // EXCLUIR PRODUTO
  window.excluirProduto = async function(id) {
      if(confirm(`ATENÇÃO!\n\nTem certeza que deseja EXCLUIR o produto #${id}?\nEssa ação não pode ser desfeita.`)) {
          try {
              const fd = new FormData(); fd.append('id', id);
              const r = await fetch('api/excluir_produto.php', {method:'POST', body: fd});
              const j = await r.json();
              if(j.success) {
                  // Remove do array local pra ser instantâneo
                  produtos = produtos.filter(p => p.id != id);
                  aplicarFiltros();
              } else {
                  alert("Erro: " + j.error);
              }
          } catch(err) { alert("Erro de conexão"); }
      }
  }

  // EVENTOS
  searchInput.addEventListener("input", aplicarFiltros);
  filtroStatus.addEventListener("change", aplicarFiltros);
  
  document.querySelector("#filtroTipoContainer").querySelectorAll("button").forEach(b => {
      b.onclick = () => {
          b.parentElement.querySelectorAll("button").forEach(x => x.classList.remove("active"));
          b.classList.add("active");
          aplicarFiltros();
      }
  });

  document.getElementById("btnLimparFiltros").onclick = () => {
      searchInput.value = "";
      filtroStatus.value = "em_estoque";
      document.querySelectorAll(".color-dot.active").forEach(d => d.classList.remove("active"));
      aplicarFiltros();
  };

  // INICIALIZAR
  document.addEventListener("DOMContentLoaded", load);

</script>
</body>
</html>