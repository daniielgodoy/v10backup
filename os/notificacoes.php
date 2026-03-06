<?php
/* ===========================================================================
 * notificacoes.php — Central de notificações (admin + member)
 * Depende de:
 *  - includes/auth_guard.php (require_auth/require_tenant/current_shop_id)
 *  - includes/navbar.php
 *  - includes/notif_api.php
 *  - css/notificacoes.css  e theme.css (theme por último)
 * ======================================================================== */

/* Segurança & contexto ANTES de qualquer saída */
require_once __DIR__ . '/includes/auth_guard.php';
if (function_exists('init_session')) init_session();
else if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if (!function_exists('require_auth') || !function_exists('require_tenant')) {
  http_response_code(500);
  exit('auth_guard.php incompleto.');
}
$user_id   = require_auth();
$tenant_id = require_tenant();
$shop_id   = function_exists('current_shop_id') ? current_shop_id() : null;

/* Navbar usa isso */
$pagina = 'notificacoes';

/* Cabeçalho/HTML base do site */
include_once __DIR__ . '/includes/header.php';
include_once __DIR__ . '/includes/navbar.php';
?>
<link rel="stylesheet" href="css/notificacoes.css">
<link rel="stylesheet" href="css/theme.css"><!-- theme por último -->

<div class="notifs-page">

  <header class="notifs-header">
    <div class="notifs-title">
      <h1>Notificações</h1>
      <p class="muted">Tudo que aconteceu no sistema, em tempo real.</p>
    </div>

    <div class="notifs-actions">
      <button class="btn ghost" id="btnRefresh">
        <i class="fa-solid fa-rotate"></i> Atualizar
      </button>
      <button class="btn primary" id="btnMarkAll">
        <i class="fa-solid fa-check-double"></i> Marcar todas como lidas
      </button>
    </div>
  </header>

  <section class="notifs-toolbar">
    <div class="tabs" role="tablist">
      <button class="tab active" data-filter="all" role="tab" aria-selected="true">
        Todas
        <span class="tab-pill" id="pillAll">0</span>
      </button>
      <button class="tab" data-filter="unread" role="tab" aria-selected="false">
        Não lidas
        <span class="tab-pill" id="pillUnread">0</span>
      </button>
    </div>

    <div class="toolbar-right">
      <label class="pp">
        Por página:
        <select id="ppSelect">
          <option value="10">10</option>
          <option value="20" selected>20</option>
          <option value="30">30</option>
          <option value="50">50</option>
        </select>
      </label>
    </div>
  </section>

  <section class="notifs-list-wrap">
    <div class="notifs-loading" id="notifsLoading">
      <div class="sk"></div><div class="sk"></div><div class="sk"></div>
    </div>

    <div class="notifs-empty hidden" id="notifsEmpty">
      <i class="fa-regular fa-bell-slash"></i>
      <div>
        <strong>Nenhuma notificação por aqui.</strong>
        <span>Quando algo acontecer no sistema, vai aparecer aqui.</span>
      </div>
    </div>

    <div class="notifs-list" id="notifsList"></div>
  </section>

  <footer class="notifs-footer">
    <div class="pager" id="pager"></div>
  </footer>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
(function(){
  const $ = s => document.querySelector(s);
  const $$ = s => Array.from(document.querySelectorAll(s));

  const UI = {
    list: $('#notifsList'),
    empty: $('#notifsEmpty'),
    loading: $('#notifsLoading'),
    tabs: $$('.tab'),
    pillAll: $('#pillAll'),
    pillUnread: $('#pillUnread'),
    pp: $('#ppSelect'),
    pager: $('#pager'),
    refresh: $('#btnRefresh'),
    markAll: $('#btnMarkAll'),
  };

  let state = {
    filter: 'all',       // all | unread
    page: 1,
    perPage: Number(localStorage.getItem('notifs_pp') || UI.pp.value || 20),
    items: [],
    total: null,         // se API devolver total
    unreadCount: 0,
    timer: null,
  };
  UI.pp.value = String(state.perPage);

  function escapeHtml(s){
    return String(s || '').replace(/[&<>"']/g, m => ({
      '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
    }[m]));
  }

  async function notifApi(action, body=null, qs=null){
    let url = 'includes/notif_api.php?action=' + encodeURIComponent(action);
    if (qs) {
      const q = new URLSearchParams(qs);
      url += '&' + q.toString();
    }

    const opt = body
      ? { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body), cache:'no-store' }
      : { cache:'no-store' };

    const r = await fetch(url, opt);
    const j = await r.json().catch(()=>({}));
    if (!r.ok || j.ok === false) throw new Error(j.error || j.msg || ('Erro notif ' + action));
    return j;
  }

  function showLoading(on){
    UI.loading.classList.toggle('hidden', !on);
  }

  function renderPager(totalItems){
    const totalPages = Math.max(1, Math.ceil(totalItems / state.perPage));
    state.page = Math.min(state.page, totalPages);

    UI.pager.innerHTML = '';

    if (totalPages <= 1) return;

    const frag = document.createDocumentFragment();

    const mkBtn = (label, page, cls='pg') => {
      const b = document.createElement('button');
      b.className = cls + (page === state.page ? ' active' : '');
      b.textContent = label;
      b.dataset.page = page;
      b.addEventListener('click', () => {
        state.page = page;
        render();
      });
      return b;
    };

    if (state.page > 1) frag.appendChild(mkBtn('«', state.page-1));

    const start = Math.max(1, state.page - 2);
    const end   = Math.min(totalPages, state.page + 2);
    for (let p=start; p<=end; p++){
      frag.appendChild(mkBtn(String(p), p));
    }

    if (state.page < totalPages) frag.appendChild(mkBtn('»', state.page+1));

    UI.pager.appendChild(frag);
  }

  function getFilteredItems(){
    if (state.filter === 'unread') {
      return state.items.filter(it => Number(it.is_read) === 0);
    }
    return state.items.slice();
  }

  function render(){
    const items = getFilteredItems();

    // paginação client-side (também funciona se a API ignorar limit/offset)
    const totalItems = items.length;
    const start = (state.page - 1) * state.perPage;
    const paged = items.slice(start, start + state.perPage);

    UI.list.innerHTML = '';

    if (!paged.length) {
      UI.empty.classList.remove('hidden');
      renderPager(0);
      return;
    }
    UI.empty.classList.add('hidden');

    const frag = document.createDocumentFragment();

    paged.forEach(it => {
      const a = document.createElement('a');
      a.className = 'notif-card' + (Number(it.is_read) === 0 ? ' unread' : '');
      a.href = it.link_url || '#';
      a.dataset.id = it.id;

      a.innerHTML = `
        <div class="notif-left">
          <div class="notif-icon">
            <i class="fa-solid fa-bell"></i>
          </div>
        </div>
        <div class="notif-mid">
          <div class="notif-title">${escapeHtml(it.title)}</div>
          <div class="notif-body">${escapeHtml(it.body)}</div>
          ${it.link_url ? `<div class="notif-link">Abrir</div>` : ``}
        </div>
        <div class="notif-right">
          <div class="notif-time">${escapeHtml(it.created_at)}</div>
          <div class="notif-dot" title="Não lida"></div>
        </div>
      `;

      a.addEventListener('click', async (e) => {
        const id = Number(a.dataset.id || 0);
        if (id && Number(it.is_read) === 0){
          try { await notifApi('mark_read', {id}); } catch(_){}
          // atualiza local sem esperar a próxima ronda
          it.is_read = 1;
          state.unreadCount = Math.max(0, state.unreadCount - 1);
          updatePills();
          a.classList.remove('unread');
        }

        // se não tem link, evita # mudar scroll
        if (!it.link_url) e.preventDefault();
      });

      frag.appendChild(a);
    });

    UI.list.appendChild(frag);
    renderPager(totalItems);
  }

  function updatePills(){
    UI.pillAll.textContent = String(state.items.length || 0);
    UI.pillUnread.textContent = String(state.unreadCount || 0);
  }

  async function loadAll(){
    showLoading(true);
    try{
      // tenta pegar count
      const c = await notifApi('unread_count');
      state.unreadCount = Number(c.count || 0);

      // tenta listar (com parâmetros caso teu backend aceite)
      const qs = {
        // se a API respeitar:
        only_unread: state.filter === 'unread' ? '1' : '0',
        limit: '200', // devolve bastante (fallback)
      };
      const l = await notifApi('list', null, qs);

      state.items = Array.isArray(l.items) ? l.items : [];
      state.total = l.total ?? null;

      updatePills();
      render();
    }catch(e){
      console.warn('loadAll notif error', e);
      state.items = [];
      state.unreadCount = 0;
      updatePills();
      render();
    }finally{
      showLoading(false);
    }
  }

  // ===== Tabs / filtros =====
  UI.tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      UI.tabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      state.filter = tab.dataset.filter || 'all';
      state.page = 1;
      loadAll();
    });
  });

  // ===== per page =====
  UI.pp.addEventListener('change', () => {
    state.perPage = Number(UI.pp.value || 20);
    localStorage.setItem('notifs_pp', String(state.perPage));
    state.page = 1;
    render();
  });

  // ===== Refresh =====
  UI.refresh.addEventListener('click', loadAll);

  // ===== Mark all =====
  UI.markAll.addEventListener('click', async () => {
    try{
      await notifApi('mark_all_read');
      // marca local
      state.items.forEach(it => it.is_read = 1);
      state.unreadCount = 0;
      updatePills();
      render();
    }catch(e){
      console.warn(e);
    }
  });

  // ===== Tempo real (igual navbar) =====
  loadAll();
  state.timer = setInterval(loadAll, 15000);

  // limpa timer ao sair
  window.addEventListener('beforeunload', () => {
    if (state.timer) clearInterval(state.timer);
  });

})();
});
</script>
</body>
</html>
