/* =========================================================
   TapTapos — Admin shell
   ========================================================= */

const TTShell = {
  store: null,
  user: null,
  _orderTimer: null,
  _lastOrderId: 0,

  async init(activePage) {
    const user = await TT.me();
    if (!user) { location.href = '../index.html'; return; }
    if (!user.store_id && !location.pathname.endsWith('/businesses.html')) { location.href = 'businesses.html'; return; }
    const store = await TT.getStore();
    this.store = store || { store_name: 'Store', platform_name: 'TapTapos' };
    this.user = user;
    this.applyTheme(this.store);
    this.renderShell(activePage);
    this.bindShellEvents();
    this._initFavicon(activePage);
    if (activePage === 'orders.html' || activePage === 'dashboard.html') this._initOrderPoll();
    this._initPush();
  },

  _initFavicon(activePage) {
    const s = document.createElement('script');
    s.src = '../assets/js/favicon-badge.js';
    s.onload = () => {
      TTFavicon.init(this.store?.logo_url);
      if (activePage !== 'businesses.html') TTFavicon.startPolling(15000);
    };
    document.head.appendChild(s);
  },

  async _initOrderPoll() {
    try {
      const all = await TT.request('orders/list.php?status=pending&limit=100');
      if (all && all.length) {
        this._lastOrderId = Math.max(...all.map(o => o.id));
        const el = document.getElementById('orderBadge');
        if (el) {
          el.textContent = all.length;
          el.classList.add('has');
        }
      }
    } catch (e) { console.error('OrderPoll init failed', e); }
    this._orderTimer = setInterval(async () => {
      try {
        const orders = await TT.request('orders/list.php?status=pending&since_id=' + this._lastOrderId + '&limit=50');
        if (!orders || !orders.length) return;
        const newOnes = orders.filter(o => o.id > this._lastOrderId);
        if (newOnes.length) {
          this._lastOrderId = Math.max(...orders.map(o => o.id));
          const el = document.getElementById('orderBadge');
          if (el) {
            const cur = parseInt(el.textContent) || 0;
            el.textContent = cur + newOnes.length;
            el.classList.add('has');
          }
          if (navigator.vibrate) navigator.vibrate([100, 80, 100]);
        }
      } catch (e) { console.error('OrderPoll interval failed', e); }
    }, 15000);
  },
  _stopOrderPoll() {
    if (this._orderTimer) { clearInterval(this._orderTimer); this._orderTimer = null; }
  },
  async _initPush() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;
    try {
      const reg = await navigator.serviceWorker.ready;
      const vapidKey = 'BK6b5jQovAkXMtLbEmZh5lbCAmg3J2t7SGcN1Vm4IXNPjlPx78Ea4waVH0NfcXT7STU5TYIyvbesRWUODdYb-Jc';
      let sub = await reg.pushManager.getSubscription();
      if (sub) await sub.unsubscribe();
      sub = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(vapidKey),
      });
      const auth = sub.toJSON();
      await TT.request('push/subscribe.php', {
        method: 'POST',
        body: { endpoint: auth.endpoint, auth_key: auth.keys.auth, p256dh_key: auth.keys.p256dh },
      });
    } catch (e) { console.error('Push sub failed', e); }
  },

  applyTheme(store) {
    if (!store) return;
    const r = document.documentElement;
    const primary = store.theme_primary || '#C53030';
    const hover = store.btn_hover_color || darkenHex(primary, 0.18);
    const accent = store.theme_accent || '#F59E0B';
    const bg = store.theme_bg || '#FAFAF7';
    r.style.setProperty('--tt-primary', primary);
    r.style.setProperty('--tt-primary-dark', darkenHex(primary, 0.15));
    r.style.setProperty('--tt-primary-soft', `color-mix(in srgb, ${primary} 13%, #ffffff)`);
    r.style.setProperty('--tt-hover', hover);
    r.style.setProperty('--tt-glow-color', store.btn_glow_color || primary);
    r.style.setProperty('--tt-accent', accent);
    r.style.setProperty('--tt-accent-dark', darkenHex(accent, 0.15));
    r.style.setProperty('--tt-bg', bg);
    r.style.setProperty('--tt-card', `color-mix(in srgb, ${bg} 18%, #ffffff)`);
    r.style.setProperty('--tt-line', `color-mix(in srgb, ${primary} 16%, #dddddd)`);
    r.style.setProperty('--tt-line-2', `color-mix(in srgb, ${primary} 8%, #f5f5f5)`);
    r.style.setProperty('--tt-font', fontStack(store.font_family || 'Inter'));
    r.style.setProperty('--tt-base-font-size', `${Math.max(12, Math.min(20, Number(store.font_size_base || 14)))}px`);
    document.body.classList.toggle('theme-neomorphism', (store.theme_style || 'clean') === 'neomorphism');
    document.body.classList.toggle('theme-minimalist', (store.theme_style || 'clean') === 'minimalist');
        document.body.classList.toggle('no-button-glow', Number(store.btn_glow) === 0);
    document.title = document.title.replace(/TapTapos/g, store.platform_name || 'TapTapos');
  },

  renderShell(activePage) {
    const s = this.store || {};
    const u = this.user || {};
    const name = s.store_name || 'Store';
    const platform = s.platform_name || 'TapTapos';
    const initials = name.split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase() || 'ST';
    document.body.classList.toggle('admin-sidebar-collapsed', localStorage.getItem('tt_sidebar_collapsed') === '1');

    const topbar = document.getElementById('topbar') || document.querySelector('.topbar');
    if (topbar) {
      topbar.innerHTML = `
        <div class="topbar-left">
          <button class="topbar-hamburger" id="hamburger" aria-label="Menu">${icon('menu')}</button>
          <h1>${document.querySelector('title')?.textContent?.split('·')[0]?.trim() || 'Admin'}</h1>
        </div>
        <div class="topbar-right">${activePage === 'orders.html' ? '<div class="view-toggle"><button class="view-btn active" id="gridViewBtn" title="Grid view">▦</button><button class="view-btn" id="kanbanViewBtn" title="Kanban view">☰</button></div>' : ''}</div>`;
    }

    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;
    const mark = s.platform_logo_url
      ? `<img src="${s.platform_logo_url}" alt="${platform}">`
      : TTfmt.escape((platform[0] || 'T').toUpperCase());

    sidebar.innerHTML = `
      <div class="sb-brand">
        <div class="sb-brand-mark">${mark}</div>
        <span class="sb-brand-name">${TTfmt.escape(platform)}</span>
        <button class="sb-collapse-btn" id="sidebarCollapseBtn" type="button" title="Collapse sidebar">${icon('collapse')}</button>
      </div>
      <nav class="sb-nav">
        <div class="sb-section">Main</div>
        ${nav('dashboard.html', 'grid', 'Overview', activePage)}
        ${nav('orders.html', 'list', 'Order Queue', activePage).replace('</a>', '<span class="sb-badge sb-badge-orders" id="orderBadge"></span></a>')}
        <div class="sb-section">Store Setup</div>
        ${nav('branding.html', 'palette', 'Branding & Theme', activePage)}
        ${nav('payment.html', 'credit-card', 'Payments', activePage)}
        ${nav('products.html', 'package', 'Products', activePage)}
        ${nav('inventory.html', 'box', 'Inventory', activePage)}
        <div class="sb-section">Share</div>
        ${nav('byod.html', 'phone', 'BYOD QR Code', activePage)}
        ${nav('kiosk-preview.html', 'monitor', 'Kiosk Preview', activePage)}
        <div class="sb-section">Reports</div>
        ${nav('reports.html', 'chart', 'Sales Reports', activePage)}
        <div class="sb-section">Account</div>
        ${nav('businesses.html', 'briefcase', 'My Businesses', activePage)}
        ${nav('account.html', 'user', 'My Account', activePage)}
        <div class="sb-section">System</div>
        ${nav('data.html', 'database', 'Data Manager', activePage)}
      </nav>
      <div class="sb-spacer"></div>
      <button class="sb-user-card" id="logoutBtn" type="button">
        <span class="sb-user-avatar">${initials}</span>
        <span class="sb-user-info"><b>${TTfmt.escape(u.full_name || 'Admin')}</b><small>${TTfmt.escape(name)} · Sign out</small></span>
        ${icon('logout')}
      </button>`;

    // Append logout modal to body so it overlays everything (including topbar)
    const modal = document.createElement('div');
    modal.id = 'logoutModal';
    modal.className = 'modal-overlay';
    modal.style.display = 'none';
    modal.innerHTML = `
      <div class="modal-dialog">
        <h3>Sign out?</h3>
        <p style="color:#6b7280;font-size:14px;line-height:1.5;margin:8px 0 24px;">Are you sure you want to sign out of your admin account?</p>
        <div class="modal-actions">
          <button class="btn-ghost" id="logoutCancelBtn">Cancel</button>
          <button class="btn-primary" id="logoutConfirmBtn" style="height:42px;">Sign out</button>
        </div>
      </div>`;
    document.body.appendChild(modal);
  },

  bindShellEvents() {
    document.getElementById('sidebarCollapseBtn')?.addEventListener('click', () => {
      const c = document.body.classList.toggle('admin-sidebar-collapsed');
      localStorage.setItem('tt_sidebar_collapsed', c ? '1' : '0');
    });
    document.getElementById('logoutBtn')?.addEventListener('click', () => {
      document.getElementById('logoutModal').style.display = 'flex';
    });
    document.getElementById('logoutCancelBtn')?.addEventListener('click', () => {
      document.getElementById('logoutModal').style.display = 'none';
    });
    document.getElementById('logoutConfirmBtn')?.addEventListener('click', async () => {
      document.getElementById('logoutModal').style.display = 'none';
      try { await TT.logout(); } catch {}
      location.href = '../index.html';
    });
    document.getElementById('hamburger')?.addEventListener('click', () => {
      document.getElementById('sidebar')?.classList.toggle('open');
      document.getElementById('sidebarBackdrop')?.classList.toggle('show');
    });
    document.getElementById('sidebarBackdrop')?.addEventListener('click', () => {
      document.getElementById('sidebar')?.classList.remove('open');
      document.getElementById('sidebarBackdrop')?.classList.remove('show');
    });
  },
};

function nav(href, ic, label, active) {
  return `<a href="${href}" class="sb-link${active === href ? ' active' : ''}">${icon(ic)}<span>${label}</span></a>`;
}

function icon(name) {
  const paths = {
    menu: '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
    collapse: '<path d="M9 18l6-6-6-6"/>',
    grid: '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
    list: '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
    palette: '<circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 0 0 20c1.1 0 2-.9 2-2v-.5c0-.6.4-1 1-1h2c2.8 0 5-2.2 5-5 0-5.5-4.5-10-10-10z"/>',
    'credit-card': '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
    package: '<path d="M16.5 9.4l-9-5.19M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
    box: '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>',
    phone: '<rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
    monitor: '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
    chart: '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    user: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    briefcase: '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
    logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
    database: '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
  };
  return `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${paths[name] || paths.box}</svg>`;
}

function fontStack(name) {
  const stacks = {
    'Inter': "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
    'Plus Jakarta Sans': "'Plus Jakarta Sans', 'Inter', sans-serif",
    'System UI': 'system-ui, -apple-system, sans-serif',
    'Segoe UI': "'Segoe UI', Tahoma, sans-serif",
    'Arial': 'Arial, Helvetica, sans-serif',
    'Verdana': 'Verdana, Geneva, sans-serif',
    'Georgia': "Georgia, 'Times New Roman', serif",
  };
  return stacks[name] || stacks.Inter;
}

function urlBase64ToUint8Array(base64) {
  const padding = '='.repeat((4 - base64.length % 4) % 4);
  const b64 = (base64 + padding).replace(/-/g, '+').replace(/_/g, '/');
  const raw = atob(b64);
  return Uint8Array.from(raw.split('').map(c => c.charCodeAt(0)));
}

function darkenHex(hex, amount) {
  const h = String(hex || '').replace('#', '');
  const full = h.length === 3 ? h.split('').map(c => c + c).join('') : h;
  const n = parseInt(full, 16);
  if (Number.isNaN(n)) return '#9B2222';
  const r = Math.max(0, Math.round(((n >> 16) & 255) * (1 - amount)));
  const g = Math.max(0, Math.round(((n >> 8) & 255) * (1 - amount)));
  const b = Math.max(0, Math.round((n & 255) * (1 - amount)));
  return '#' + [r, g, b].map(x => x.toString(16).padStart(2, '0')).join('');
}
