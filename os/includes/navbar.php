<?php
// navbar.php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pagina = $pagina ?? '';

$role    = $_SESSION['role'] ?? 'member';
$isAdmin = ($role === 'admin');

$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isMobile  = preg_match('/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Windows Phone/i', $userAgent);
?>

<nav class="navbar">
  <div class="nav-left">
    <button class="icon-btn mobile-menu-toggle" id="mobileMenuToggle" aria-label="Abrir menu">
      <i class="fa-solid fa-bars"></i>
    </button>

    <a href="index.php" class="brand">
      <img src="images/v10os-brilho.svg" class="logo" alt="Logo">
    </a>
  </div>

  <ul class="nav-center" id="navCenter">
    <li class="<?= $pagina==='painel' ? 'active' : '' ?>">
      <a href="index.php">Painel</a>
    </li>
    <li class="<?= $pagina==='os' ? 'active' : '' ?>">
      <a href="os.php">Ordens de Serviço</a>
    </li>

    <?php if ($isAdmin): ?>
      <li class="<?= $pagina==='clientes' ? 'active' : '' ?>">
        <a href="clientes.php">Clientes</a>
      </li>
      <li class="<?= $pagina==='relatorios' ? 'active' : '' ?>">
        <a href="relatorios.php">Relatórios</a>
      </li>
      <li class="<?= $pagina==='equipe' ? 'active' : '' ?>">
        <a href="equipe.php">Equipe</a>
      </li>
      <li class="<?= $pagina==='config' ? 'active' : '' ?>">
        <a href="config.php">Configurações</a>
      </li>
    <?php endif; ?>
  </ul>

  <div class="nav-right">

    <!-- 🔔 NOTIFICAÇÕES -->
    <div class="notif" id="notifWrap">
      <button class="icon-btn notif-btn" id="notifBtn" title="Notificações" aria-haspopup="true" aria-expanded="false">
        <i class="fa fa-bell"></i>
        <span class="notif-badge" id="notifBadge" style="display:none">0</span>
      </button>

      <div class="notif-dd" id="notifDropdown" aria-hidden="true">
        <div class="notif-dd-head">
          <span>Notificações</span>
          <button class="link" id="notifMarkAll" type="button">Marcar todas como lidas</button>
        </div>

        <div class="notif-list" id="notifList">
          <div class="notif-empty" id="notifEmpty">Sem notificações.</div>
        </div>

        <div class="notif-dd-foot">
          <a href="notificacoes.php" class="notif-seeall">Ver todas</a>
        </div>
      </div>
    </div>
    <!-- /NOTIFICAÇÕES -->

    <button class="icon-btn" id="themeToggle" title="Alternar tema">
      <i class="fa-solid fa-moon" id="themeIcon"></i>
    </button>

    <?php if (!$isMobile): ?>
      <button class="icon-btn" id="btnLogout" title="Sair">
        <i class="fa-solid fa-right-from-bracket"></i>
      </button>
    <?php endif; ?>

    <a href="includes/logout.php" class="sr-only" aria-hidden="true" tabindex="-1">Sair</a>
  </div>
</nav>

<div class="mobile-sidebar-overlay" id="mobileSidebarOverlay"></div>

<aside class="mobile-sidebar" id="mobileSidebar" aria-hidden="true">
  <div class="mobile-sidebar-header">
    <div class="mobile-sidebar-brand">
      <img src="images/logo.png" alt="Logo" class="logo">
      <span>Menu</span>
    </div>
    <button class="icon-btn mobile-sidebar-close" id="mobileSidebarClose" aria-label="Fechar menu">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>

  <ul class="mobile-sidebar-menu" id="mobileSidebarMenu"></ul>

  <div class="mobile-sidebar-footer">
    <button class="icon-btn" id="mobileLogout" title="Sair">
      <i class="fa-solid fa-right-from-bracket"></i>
    </button>
  </div>
</aside>

<script>
(function(){

  /* evita duplicar init caso a navbar seja inserida 2x por algum motivo */
  if (window.__V10_NAVBAR_INIT__) return;
  window.__V10_NAVBAR_INIT__ = true;

  const isMobileUA = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Windows Phone/i.test(navigator.userAgent);
  if (isMobileUA) document.documentElement.classList.add('is-mobile');

  function whenReady(fn){
    if (window.V10Theme && typeof window.V10Theme.get === 'function') return fn();
    let tries = 0;
    const t = setInterval(() => {
      if (window.V10Theme && typeof window.V10Theme.get === 'function') { clearInterval(t); fn(); }
      else if (++tries > 80) { clearInterval(t); console.warn('V10Theme não disponível.'); }
    }, 50);
  }

  /* ================== TEMA ================== */
  whenReady(() => {
    const btn  = document.getElementById('themeToggle');
    const icon = document.getElementById('themeIcon');

    function paintIcon(mode){
      if (!icon) return;
      icon.className = (mode === 'light')
        ? 'fa-solid fa-sun'
        : 'fa-solid fa-moon';
    }
    paintIcon(window.V10Theme.get());

    btn?.addEventListener('click', () => {
      const cur  = window.V10Theme.get();
      const next = (cur === 'dark') ? 'light' : 'dark';
      window.V10Theme.set(next);
      paintIcon(next);
    });

    window.addEventListener('storage', (e) => {
      if (e.key === 'theme') paintIcon(window.V10Theme.get());
    });
  });

  /* ================== LOGOUT DESKTOP ================== */
  document.addEventListener('click', (e)=>{
    const btn = e.target.closest('#btnLogout');
    if(!btn) return;
    window.location.href = 'includes/logout.php?next=login.php';
  });

  /* ================== MENU MOBILE / SIDEBAR ================== */
  (function initMobileSidebar(){
    const desktopMenu   = document.getElementById('navCenter');
    const sidebar       = document.getElementById('mobileSidebar');
    const sidebarMenu   = document.getElementById('mobileSidebarMenu');
    const sidebarOverlay= document.getElementById('mobileSidebarOverlay');
    const toggleBtn     = document.getElementById('mobileMenuToggle');
    const closeBtn      = document.getElementById('mobileSidebarClose');

    if (desktopMenu && sidebarMenu && !sidebarMenu.dataset.filled) {
      sidebarMenu.innerHTML = desktopMenu.innerHTML;
      sidebarMenu.dataset.filled = '1';
    }

    function openSidebar(){
      if(!sidebar) return;
      sidebar.classList.add('open');
      sidebarOverlay?.classList.add('open');
      document.body.classList.add('no-scroll');
      sidebar.setAttribute('aria-hidden', 'false');
    }

    function closeSidebar(){
      if(!sidebar) return;
      sidebar.classList.remove('open');
      sidebarOverlay?.classList.remove('open');
      document.body.classList.remove('no-scroll');
      sidebar.setAttribute('aria-hidden', 'true');
    }

    toggleBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (sidebar?.classList.contains('open')) closeSidebar();
      else openSidebar();
    });

    closeBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      closeSidebar();
    });

    sidebarOverlay?.addEventListener('click', closeSidebar);
    document.addEventListener('keyup', (e) => { if (e.key === 'Escape') closeSidebar(); });

    sidebarMenu?.addEventListener('click', (e) => {
      if (e.target.closest('a')) closeSidebar();
    });

    document.getElementById('mobileLogout')?.addEventListener('click', (e)=>{
      e.preventDefault();
      window.location.href = 'includes/logout.php?next=login.php';
    });
  })();

  /* ================== 🔔 NOTIFICAÇÕES (REALTIME) ================== */
  (function initNotifications(){
    const notif = {
      wrap:  document.getElementById('notifWrap'),
      btn:   document.getElementById('notifBtn'),
      dd:    document.getElementById('notifDropdown'),
      list:  document.getElementById('notifList'),
      empty: document.getElementById('notifEmpty'),
      badge: document.getElementById('notifBadge'),
      markAll: document.getElementById('notifMarkAll'),
    };
    if(!notif.btn || !notif.dd || !notif.list) return;

    const POLL_MS = 5000; // 5s = praticamente realtime no PHP
    let pollTimer = null;
    let loading = false;

    async function notifApi(action, body){
      const url = 'includes/notif_api.php?action=' + encodeURIComponent(action);
      const opt = body
        ? { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body), cache:'no-store' }
        : { cache:'no-store' };
      const r = await fetch(url, opt);
      const data = await r.json().catch(()=>({}));
      if(!r.ok || data.ok===false) throw new Error(data.error || ('Erro notif ' + action));
      return data;
    }

    function escapeHtml(s){
      return String(s||'').replace(/[&<>"']/g, m=>({
        '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
      }[m]));
    }

    function render(items){
      notif.list.querySelectorAll('.notif-item').forEach(n=>n.remove());

      if(!items || !items.length){
        notif.empty.style.display = 'block';
        return;
      }
      notif.empty.style.display = 'none';

      const frag = document.createDocumentFragment();
      items.forEach(it=>{
        const a = document.createElement('a');
        const unread = Number(it.is_read)===0;
        a.className = 'notif-item' + (unread?' unread':'');
        a.href = it.link_url || '#';
        a.dataset.id = it.id;

        a.innerHTML = `
          <div class="notif-title">${escapeHtml(it.title)}</div>
          <div class="notif-body">${escapeHtml(it.body)}</div>
          <div class="notif-time">${escapeHtml(it.created_at)}</div>
        `;
        frag.appendChild(a);
      });
      notif.list.appendChild(frag);
    }

    async function refresh(){
      if (loading) return;
      loading = true;
      try{
        const [c, l] = await Promise.all([
          notifApi('unread_count'),
          notifApi('list')
        ]);

        const count = Number(c.count || 0);
        if(count > 0){
          notif.badge.textContent = count > 99 ? '99+' : count;
          notif.badge.style.display = 'inline-flex';
        } else {
          notif.badge.style.display = 'none';
        }

        render(l.items || []);
      }catch(e){
        console.warn(e);
        notif.badge.style.display = 'none';
        render([]);
      }finally{
        loading = false;
      }
    }

    function startPolling(){
      stopPolling();
      pollTimer = setInterval(refresh, POLL_MS);
    }
    function stopPolling(){
      if (pollTimer) clearInterval(pollTimer);
      pollTimer = null;
    }

    notif.btn.addEventListener('click', (e)=>{
      e.stopPropagation();
      const open = notif.dd.classList.toggle('open');
      notif.dd.setAttribute('aria-hidden', open ? 'false' : 'true');
      notif.btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if(open) refresh(); // sempre atualiza ao abrir
    });

    document.addEventListener('click', (e)=>{
      if(!notif.dd.classList.contains('open')) return;
      if(e.target.closest('.notif')) return;
      notif.dd.classList.remove('open');
      notif.dd.setAttribute('aria-hidden','true');
      notif.btn.setAttribute('aria-expanded','false');
    });

    notif.list.addEventListener('click', async (e)=>{
      const item = e.target.closest('.notif-item');
      if(!item) return;

      const id = Number(item.dataset.id || 0);
      if(id){
        try{ await notifApi('mark_read', {id}); }catch(_){}
        refresh();
      }
    });

    notif.markAll?.addEventListener('click', async (e)=>{
      e.preventDefault();
      try{
        await notifApi('mark_all_read');
        refresh();
      }catch(err){ console.warn(err); }
    });

    // ✅ realtime-like triggers
    window.addEventListener('focus', refresh);
    document.addEventListener('visibilitychange', ()=>{
      if (document.hidden) stopPolling();
      else { refresh(); startPolling(); }
    });

    // ✅ evento global pro resto do site chamar após ações
    window.addEventListener('v10:notif', refresh);

    // expõe helper global
    window.V10Notif = {
      refresh,
      api: notifApi
    };

    // init
    refresh();
    startPolling();
  })();

})();
</script>
