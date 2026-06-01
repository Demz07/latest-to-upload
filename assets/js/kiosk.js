// Apply cached loading screen branding immediately
(function applyCachedLoader() {
  try {
    const c = JSON.parse(sessionStorage.getItem('tt_store_cache') || localStorage.getItem('tt_store_cache_persist') || '{}');
    const root = document.documentElement;
    if (c.loading_bg_color)     root.style.setProperty('--k-loading-bg',     c.loading_bg_color);
    if (c.loading_accent_color) root.style.setProperty('--k-loading-accent', c.loading_accent_color);
    const lt = document.getElementById('kLoadingText');
    const ls = document.getElementById('kLoadingSub');
    const ll = document.getElementById('kLoadingLogo');
    if (lt && c.loading_text)    lt.textContent = c.loading_text;
    if (ls && c.loading_subtext) ls.textContent = c.loading_subtext;
    if (ll && (c.loading_logo_url || c.platform_logo_url)) {
      const url = c.loading_logo_url || c.platform_logo_url;
      ll.innerHTML = `<img src="${url}" style="width:60px;height:60px;object-fit:contain;border-radius:10px;" />`;
    } else if (ll && c.platform_name) {
      ll.textContent = (c.platform_name[0] || 'T').toUpperCase();
    }
    if (c.theme_primary) root.style.setProperty('--k-primary', c.theme_primary);
    if (c.theme_accent)  root.style.setProperty('--k-accent',  c.theme_accent);
    if (c.btn_hover_color) root.style.setProperty('--k-hover', c.btn_hover_color);
    if (c.btn_glow_color)  root.style.setProperty('--k-glow-color', c.btn_glow_color);
  } catch(e) {}
})();

/* =========================================================
   TapTapos — Kiosk app (customer-facing)
   Browse products, add to cart, go to checkout.
   ========================================================= */

let lastClickedCard = null;

const Cart = {
  KEY: 'taptapos_cart_v1',
  load() { try { return JSON.parse(localStorage.getItem(this.KEY)) || []; } catch (e) { return []; } },
  save(items) { localStorage.setItem(this.KEY, JSON.stringify(items)); },
  clear() { localStorage.removeItem(this.KEY); },
};

const State = {
  store: null,
  categories: [],
  products: [],
  activeCat: null,
  cart: Cart.load(),
};

const CATEGORY_ICONS = {
  meals: '<path d="M4 3v8a4 4 0 0 0 8 0V3"/><path d="M8 3v18"/><path d="M18 3v18"/><path d="M15 3h6"/>',
  drinks: '<path d="M5 3h14l-1.5 18h-11z"/><path d="M8 7h8"/><path d="M9 11h6"/>',
  coffee: '<path d="M4 8h11v5a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M15 10h2a3 3 0 0 1 0 6h-2"/><path d="M7 3v2M11 3v2"/>',
  dessert: '<path d="M4 12h16l-2 9H6z"/><path d="M7 12V8a5 5 0 0 1 10 0v4"/><path d="M9 8h6"/>',
  snack: '<path d="M6 4h12l2 6-2 10H6L4 10z"/><path d="M8 10h8M9 14h6"/>',
  breakfast: '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/><path d="M4 4l4 4M20 4l-4 4"/>',
  chicken: '<path d="M16 7a5 5 0 0 0-9 3c0 4 4 7 7 7h2"/><path d="M16 17l4 4M20 17l-4 4"/><path d="M11 8h.01"/>',
  pizza: '<path d="M4 20 20 4 18 21z"/><circle cx="14" cy="13" r="1"/><circle cx="16" cy="18" r="1"/><circle cx="10" cy="17" r="1"/>',
  rice: '<path d="M5 13h14l-2 7H7z"/><path d="M8 13a4 4 0 0 1 8 0"/><path d="M9 7c2 1 4 1 6 0"/>',
  tea: '<path d="M6 8h12l-1 9H7z"/><path d="M18 10h2a2 2 0 0 1 0 4h-2"/><path d="M9 3v3M13 3v3"/>',
  burger: '<path d="M4 12h16"/><path d="M5 12a7 5 0 0 1 14 0"/><path d="M6 16h12"/><path d="M5 19h14"/>',
  special: '<path d="M12 2l3 7h7l-5.5 4.5L18 21l-6-4-6 4 1.5-7.5L2 9h7z"/>',
  icecream: '<path d="M8 5a4 4 0 0 1 8 0c0 2-1 3-1 3H9s-1-1-1-3z"/><path d="M9 8l3 12M15 8l-3 12"/><path d="M10 20h4"/>',
  fries: '<path d="M6 14l-1-8h14l-1 8"/><path d="M6 14l-1 5h14l-1-5"/><path d="M10 6V4M12 6V3M14 6V4"/>',
  sandwich: '<path d="M3 10h18l-2 8H5z"/><path d="M5 10l-1-3h16l-1 3"/><path d="M7 13h10M8 16h8"/>',
  soup: '<path d="M4 11h16v6a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M4 11V9h16v2"/><path d="M8 5v3M12 4v4M16 5v3"/>',
  noodle: '<path d="M4 9h16M4 13h16M4 17h10"/><path d="M8 7l2 14M14 7l-1 12"/><ellipse cx="18" cy="19" rx="3" ry="2"/>',
  fish: '<path d="M20 12c0-3-2-5-7-5H5l2 5-2 5h8c5 0 7-2 7-5z"/><circle cx="16" cy="12" r="1"/>',
  beef: '<path d="M17 5a5 5 0 0 0-10 0c0 3 2 5 5 7 3-2 5-4 5-7z"/><path d="M7 5c-2 2-3 5-1 8"/><path d="M17 5c2 2 3 5 1 8"/>',
  juice: '<rect x="8" y="3" width="8" height="17" rx="1"/><path d="M7 11h10"/><path d="M8 3l-1 5h10l-1-5"/><path d="M11 20l-1 1h4l-1-1"/>',
  soda: '<path d="M7 3h10l-1 18H8z"/><path d="M6 7h12"/><circle cx="12" cy="13" r="1"/>',
  cake: '<path d="M4 15h16v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/><path d="M4 11h16v4H4z"/><path d="M6 11V7M10 11V7M14 11V7M18 11V7"/><path d="M6 7l3-3 3 3 3-3 3 3"/>',
  candy: '<path d="M8 8l-3 3 3 3 3-3z"/><path d="M16 8l3 3-3 3-3-3z"/><circle cx="12" cy="8" r="1"/><circle cx="12" cy="16" r="1"/>',
  grocery: '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
  medicine: '<path d="M10 2h4v4h-4z"/><path d="M4 14h16v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/><path d="M12 10v4"/><path d="M10 14h4"/>',
  egg: '<ellipse cx="12" cy="13" rx="5" ry="7" transform="rotate(15,12,13)"/><path d="M9 9l6 8"/>',
  milk: '<rect x="8" y="2" width="8" height="20" rx="2"/><path d="M10 2l-1 4h6l-1-4"/><circle cx="12" cy="13" r="2"/>',
  load: '<rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/><line x1="8" y1="6" x2="16" y2="6"/>',
  water: '<path d="M12 3l-4 8c-1 2-1 4 0 6a5 5 0 0 0 8 0c1-2 1-4 0-6z"/><path d="M12 11v3"/><circle cx="12" cy="16" r="1"/>',
  veggie: '<path d="M18 6a5 5 0 0 0-7 3l-5 8a2 2 0 0 0 2 2l8-5a5 5 0 0 0 2-8z"/><path d="M14 10l-8 8"/>',
  combo: '<path d="M12 2l2 6h6l-5 4 2 6-5-4-5 4 2-6-5-4h6z"/><circle cx="12" cy="10" r="2" fill="currentColor"/>'
};

(async function () {
  // Resolve store by slug (BYOD QR) or fall back to default
  try {
    const slug = kioskSlug();
    State.store = slug ? await TT.getStoreBySlug(slug) : await TT.getStore();
    kioskSetContext(State.store);
    document.documentElement.style.setProperty('--k-primary', State.store.theme_primary || '#C53030');
    document.documentElement.style.setProperty('--k-accent',  State.store.theme_accent || '#F59E0B');
    document.documentElement.style.setProperty('--k-bg',      State.store.theme_bg || '#FAFAF7');
    if (State.store.btn_hover_color) document.documentElement.style.setProperty('--k-hover', State.store.btn_hover_color);
    if (State.store.btn_glow_color)  document.documentElement.style.setProperty('--k-glow-color', State.store.btn_glow_color);
    if (State.store.font_family) document.documentElement.style.setProperty('--k-font', fontStack(State.store.font_family));
    if (State.store.font_size_base) document.documentElement.style.setProperty('--k-base-font-size', `${Math.max(14, Math.min(22, Number(State.store.font_size_base) + 2 || 16))}px`);
    applyLoadingBrand(State.store);
    _faviconInit(State.store.logo_url);
    document.getElementById('kName').textContent = State.store.store_name || 'TapTapos';
    document.getElementById('kTag').textContent  = State.store.tagline || '';
    if (State.store.logo_url) {
      document.getElementById('kLogo').innerHTML = `<img src="${State.store.logo_url}" alt="">`;
    } else {
      document.getElementById('kLogo').textContent = (State.store.store_name || 'T')[0].toUpperCase();
    }
    const openPill = document.getElementById('openStatus');
    if (Number(State.store.is_open)) { openPill.textContent = 'Open'; openPill.classList.remove('closed'); }
    else { openPill.textContent = 'Closed'; openPill.classList.add('closed'); }
    if (!Number(State.store.is_open)) document.body.classList.add('k-store-closed');
  } catch (e) {
    document.getElementById('kTag').textContent = 'Could not load store. Check connection.';
    return;
  }

  // Load menu
  try {
    const sid = kioskStoreId() || undefined;
    [State.categories, State.products] = await Promise.all([
      TT.listCategories(true, sid),
      TT.listProducts(true, sid),
    ]);
  } catch (e) {
    document.body.innerHTML = `<div style="padding:40px;text-align:center;"><h2>Could not load products</h2><p style="color:#888;">${e.message}</p><button onclick="location.reload()">Retry</button></div>`;
    return;
  }

  if (!Number(State.store.is_open)) {
    document.getElementById('cats').innerHTML = '';
    document.getElementById('grid').innerHTML = `
      <div class="k-closed-msg">
        <div class="k-closed-icon">🔒</div>
        <h2>We're Closed</h2>
        <p>The store is currently closed. Please come back during operating hours.</p>
      </div>`;
  } else {
    renderCats();
    renderGrid();
    bindGridClicks();
  }
  renderCart();
  // Persist for next-load fast loader
  try { localStorage.setItem('tt_store_cache_persist', JSON.stringify(State.store)); } catch(e) {}
  document.getElementById('kLoading')?.classList.add('hide');

  // Update links to preserve slug context
  document.querySelectorAll('.k-link').forEach(a => {
    if (!a.href) return;
    a.href = kioskLink(a.href.replace(window.location.origin + location.pathname.replace(/[^/]+$/, ''), ''));
  });

  // Header dropdown toggle
  const dd = document.getElementById('headerDropdown');
  document.getElementById('headerMenuToggle').onclick = (e) => {
    e.stopPropagation();
    dd.classList.toggle('open');
  };
  document.addEventListener('click', () => dd.classList.remove('open'));

  document.getElementById('goCheckout').onclick = () => {
    if (!State.cart.length) return;
    if (!Number(State.store.is_open)) { alert('Store is currently closed.'); return; }
    document.getElementById('goCheckout').textContent = 'Loading…';
    location.href = kioskLink('checkout.html');
  };
  document.getElementById('cartHead').onclick = () => {
    document.getElementById('cart').classList.toggle('open');
  };
})();

function renderCats() {
  const all = [{ id: '', name: 'All', emoji: '🍽️' }, ...State.categories];
  document.getElementById('cats').innerHTML = all.map(c => `
    <button class="k-cat ${State.activeCat == (c.id||null) ? 'active' : ''}" onclick="selectCat('${c.id}')">
      <span class="k-cat-emoji">${categoryMark(c)}</span>
      <span>${TTfmt.escape(c.name)}</span>
    </button>
  `).join('');
}

function selectCat(id) {
  State.activeCat = id ? Number(id) : null;
  renderCats();
  renderGrid();
}

function applyLoadingBrand(s) {
  const root = document.documentElement;
  if (s.loading_bg_color) root.style.setProperty('--k-loading-bg', s.loading_bg_color);
  if (s.loading_accent_color) root.style.setProperty('--k-loading-accent', s.loading_accent_color);
  const logo = document.getElementById('kLoadingLogo');
  const text = document.getElementById('kLoadingText');
  const sub = document.getElementById('kLoadingSub');
  if (text) text.textContent = s.loading_text || 'Preparing your kiosk';
  if (sub) sub.textContent = s.loading_subtext || 'Please wait a moment.';
  if (logo) {
    const url = s.loading_logo_url || s.platform_logo_url || s.logo_url;
    logo.innerHTML = url ? `<img src="${url}" alt="">` : ((s.platform_name || s.store_name || 'T')[0] || 'T').toUpperCase();
  }
}

function renderGrid() {
  const grid = document.getElementById('grid');
  const skel = document.getElementById('gridSkeleton');
  if (skel) skel.remove(); // remove skeleton once data is rendered
  let list = State.products;
  if (State.activeCat) list = list.filter(p => p.category_id == State.activeCat);
  if (!list.length) { grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;color:#999;padding:40px;">No items in this category.</div>'; return; }
  grid.innerHTML = list.map(p => {
    const cat = State.categories.find(c => c.id == p.category_id);
    const oos = Number(p.track_stock) && p.stock <= 0;
    const low = !oos && Number(p.track_stock) && p.stock <= p.stock_alert;
    const hasVariants = p.variants && p.variants.length;
    let minVariantPrice = 0;
    if (hasVariants) {
      const vGroups = {};
      p.variants.forEach(v => { (vGroups[v.group_label] ||= []).push({ price: Number(v.price) }); });
      minVariantPrice = Object.values(vGroups).reduce((sum, opts) => sum + Math.min(...opts.map(o => o.price)), 0);
    }
    const priceLabel = hasVariants ? `Starts at ₱${minVariantPrice.toFixed(0)}` : TTfmt.money(p.price, '₱');
    return `<div class="k-card ${oos ? 'oos' : ''}" ${oos ? '' : `data-product-id="${p.id}"`} role="button" tabindex="0">
      <div class="k-card-img">${p.image_url ? `<img src="${p.image_url}" alt="">` : categoryMark(cat, '🍽️')}</div>
      <div class="k-card-body">
        <div class="k-card-name">${TTfmt.escape(p.name)}</div>
        <div class="k-card-desc">${TTfmt.escape(p.description || '')}</div>
        <div class="k-card-foot">
          <div class="k-card-price">${priceLabel}</div>
          <div class="k-card-stock ${oos ? 'low' : (low ? 'low' : '')}">${oos ? 'Out of stock' : (low ? `Only ${p.stock} left` : '')}</div>
        </div>
      </div>
    </div>`;
  }).join('');
}

function bindGridClicks() {
  const grid = document.getElementById('grid');
  if (!grid || grid.dataset.bound === '1') return;
  grid.dataset.bound = '1';
  grid.addEventListener('click', (e) => {
    const card = e.target.closest('.k-card[data-product-id]');
    if (!card) return;
    lastClickedCard = card;
    openProduct(Number(card.dataset.productId));
  });
  grid.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    const card = e.target.closest('.k-card[data-product-id]');
    if (!card) return;
    e.preventDefault();
    lastClickedCard = card;
    openProduct(Number(card.dataset.productId));
  });
}

function categoryMark(c, fallback = '📦') {
  if (c?.image_url) return `<img src="${c.image_url}" alt="">`;
  if (c?.icon_key) return svgIcon(c.icon_key);
  return c?.emoji || fallback;
}

function svgIcon(key) {
  return `<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${CATEGORY_ICONS[key] || CATEGORY_ICONS.box}</svg>`;
}

function openProduct(id) {
  const p = State.products.find(x => x.id === id);
  if (!p) return;
  const hasVariants = p.variants && p.variants.length;
  const hasAddons = p.addons && p.addons.length;
  if (!hasVariants && !hasAddons) {
    addToCart(p, [], 1);
    return;
  }
  const groups = {};
  if (hasVariants) p.variants.forEach(v => { (groups[v.group_label] ||= []).push(v); });
  const sel = {};
  Object.entries(groups).forEach(([k, opts]) => {
    const d = opts.find(o => Number(o.is_default)) || opts[0];
    sel[k] = d.id;
  });
  State.variantContext = { product: p, groups, sel, qty: 1, addons: new Set() };
  renderVariantModal();
  document.getElementById('variantModal').classList.add('show');
}
function closeVariant() { document.getElementById('variantModal').classList.remove('show'); }

function renderVariantModal() {
  const c = State.variantContext;
  const p = c.product;
  const groupPrices = Object.values(c.groups).map(opts => opts.map(o => Number(o.price)));
  const minTotal = groupPrices.reduce((sum, prices) => sum + Math.min(...prices), 0);
  const maxTotal = groupPrices.reduce((sum, prices) => sum + Math.max(...prices), 0);
  const startsAtLabel = minTotal !== maxTotal ? `Starts at ₱${minTotal.toFixed(0)}` : TTfmt.money(minTotal, '₱');
  document.getElementById('vTitle').textContent = p.name;
  document.getElementById('vDesc').textContent = startsAtLabel;
  document.getElementById('vGroups').innerHTML = Object.entries(c.groups).map(([k, opts]) => `
    <div class="k-variant-group">
      <div class="k-variant-group-label">${TTfmt.escape(k)}</div>
      <div class="k-variant-opts">
        ${opts.map(o => `<button class="k-variant-opt ${c.sel[k] === o.id ? 'selected' : ''}" onclick="pickV('${TTfmt.escape(k)}', ${o.id})">
          ${TTfmt.escape(o.option_label)}${Number(o.price) > 0 ? ` <span class="v-price">₱${Number(o.price).toFixed(0)}</span>` : ''}
        </button>`).join('')}
      </div>
    </div>
  `).join('');
  document.getElementById('vAddons').innerHTML = (p.addons && p.addons.length) ? `
    <div class="k-addon-divider">Extras</div>
    ${p.addons.map(a => `
      <label class="k-addon-opt ${c.addons.has(a.id) ? 'selected' : ''}" onclick="toggleAddon(${a.id})">
        <span class="k-addon-name">${TTfmt.escape(a.name)}</span>
        <span class="k-addon-price">+₱${Number(a.price).toFixed(0)}</span>
      </label>
    `).join('')}
  ` : '';
  document.getElementById('vQty').textContent = c.qty;
  document.getElementById('vPrice').textContent = TTfmt.money(unitPrice() * c.qty, '₱');
  document.getElementById('vAdd').onclick = () => {
    const variantList = Object.entries(c.sel).map(([k, id]) => c.groups[k].find(o => o.id === id));
    addToCart(p, variantList, c.qty, document.getElementById('vAdd'));
    closeVariant();
  };
}
function pickV(group, id) { State.variantContext.sel[group] = id; renderVariantModal(); }
function toggleAddon(id) {
  const c = State.variantContext;
  if (!c) return;
  if (c.addons.has(id)) c.addons.delete(id);
  else c.addons.add(id);
  renderVariantModal();
}
function vQty(delta) { State.variantContext.qty = Math.max(1, State.variantContext.qty + delta); renderVariantModal(); }
function unitPrice() {
  const c = State.variantContext;
  const p = c.product;
  let total = 0;
  if (Object.keys(c.sel).length) {
    for (const [k, id] of Object.entries(c.sel)) {
      const opt = c.groups[k]?.find(o => o.id === id);
      if (opt) total += Number(opt.price);
    }
  } else {
    total += Number(p.price);
  }
  if (p.addons) {
    for (const a of p.addons) {
      if (c.addons.has(a.id)) total += Number(a.price);
    }
  }
  return total;
}

function addToCart(p, variantList, qty, animSource) {
  let addonList = [];
  if (State.variantContext?.product?.id === p.id) {
    addonList = (p.addons || []).filter(a => State.variantContext.addons.has(a.id));
  }
  const vText = variantList.map(v => v.option_label).join(', ');
  const aText = addonList.map(a => a.name).join(', ');
  const combinedText = vText + (vText && aText ? ' + ' : '') + aText;
  const vPrice = variantList.length ? variantList.reduce((s, v) => s + Number(v.price), 0) : Number(p.price);
  const aPrice = addonList.reduce((s, a) => s + Number(a.price), 0);
  const totalPrice = vPrice + aPrice;
  const key = `${p.id}::${combinedText}`;
  const existing = State.cart.find(c => c.key === key);
  if (existing) existing.quantity += qty;
  else State.cart.push({
    key, product_id: p.id, name: p.name,
    variants_text: combinedText, variant_price: totalPrice,
    unit_price: totalPrice,
    quantity: qty,
  });
  Cart.save(State.cart);
  renderCart();
  const btn = document.getElementById('headerCartBtn');
  if (btn) { btn.classList.remove('bump'); void btn.offsetWidth; btn.classList.add('bump'); }
  if (animSource) flyToCart(animSource);
  else if (lastClickedCard) flyToCart(lastClickedCard);
}

function flyToCart(sourceEl) {
  const card = sourceEl.closest('.k-card') || lastClickedCard;
  if (!card) return;
  const imgArea = card.querySelector('.k-card-img');
  if (!imgArea) return;
  const srcRect = imgArea.getBoundingClientRect();
  const cartBtn = document.getElementById('headerCartBtn');
  if (!cartBtn) return;
  const tgt = cartBtn.getBoundingClientRect();

  const ghost = document.createElement('div');
  ghost.style.cssText =
    'position:fixed;z-index:9999;pointer-events:none;' +
    `left:${srcRect.left}px;top:${srcRect.top}px;` +
    `width:${srcRect.width}px;height:${srcRect.height}px;` +
    'border-radius:12px;overflow:hidden;' +
    'opacity:.85;filter:blur(1px) drop-shadow(0 8px 20px rgba(197,48,48,.3));' +
    'transition:all .55s cubic-bezier(.22,.68,0,1);will-change:transform,opacity,filter;';

  const imgEl = imgArea.querySelector('img') || imgArea;
  const clone = imgEl.cloneNode(true);
  clone.style.cssText = 'width:100%;height:100%;object-fit:cover;display:block;';
  ghost.appendChild(clone);
  document.body.appendChild(ghost);

  requestAnimationFrame(() => {
    const ox = srcRect.left + srcRect.width / 2;
    const oy = srcRect.top + srcRect.height / 2;
    const dx = tgt.left + tgt.width / 2;
    const dy = tgt.top + tgt.height / 2;
    const s = Math.min(28 / srcRect.width, 28 / srcRect.height);
    ghost.style.transform = `translate(${dx - ox}px,${dy - oy}px) scale(${s})`;
    ghost.style.opacity = '.2';
    ghost.style.filter = 'blur(4px) drop-shadow(0 0 4px rgba(197,48,48,.1))';
  });
  setTimeout(() => ghost.remove(), 600);
}

function renderCart() {
  const body = document.getElementById('cartBody');
  const totalQty = State.cart.reduce((s, i) => s + i.quantity, 0);
  const headerBtn = document.getElementById('headerCartBtn');
  const headerBadge = document.getElementById('headerCartCount');
  if (totalQty > 0) {
    headerBtn.style.display = 'flex';
    headerBadge.textContent = totalQty > 99 ? '99+' : totalQty;
  } else {
    headerBtn.style.display = 'none';
  }
  document.getElementById('cartCount').textContent = totalQty;
  if (!State.cart.length) {
    body.innerHTML = '<div class="k-cart-empty">Your cart is empty.<br>Tap items to add.</div>';
    document.getElementById('goCheckout').disabled = true;
  } else {
    body.innerHTML = State.cart.map((it, i) => `
      <div class="k-cart-item">
        <div>
          <div class="k-cart-item-name">${TTfmt.escape(it.name)}</div>
          ${it.variants_text ? `<div class="k-cart-item-variant">${TTfmt.escape(it.variants_text)}</div>` : ''}
          <div class="k-cart-item-qty" style="margin-top:6px;">
            <button onclick="changeQty(${i}, -1)">−</button>
            <span>${it.quantity}</span>
            <button onclick="changeQty(${i}, 1)">+</button>
            <button style="margin-left:6px;color:#aa0000;" onclick="removeItem(${i})" title="Remove">×</button>
          </div>
        </div>
        <div class="k-cart-item-price">${TTfmt.money(it.unit_price * it.quantity, '₱')}</div>
      </div>
    `).join('');
    document.getElementById('goCheckout').disabled = false;
  }
  const sub = State.cart.reduce((s, i) => s + i.unit_price * i.quantity, 0);
  const vatRate = Number(State.store?.vat_rate || 0.12);
  const vat = Number(State.store?.vat_enabled) ? sub * vatRate : 0;
  document.getElementById('totSub').textContent = TTfmt.money(sub, '₱');
  document.getElementById('totVat').textContent = TTfmt.money(vat, '₱');
  document.getElementById('totAll').textContent = TTfmt.money(sub + vat, '₱');
  document.getElementById('vatLine').style.display = Number(State.store?.vat_enabled) ? '' : 'none';
}

function changeQty(i, delta) {
  State.cart[i].quantity = Math.max(1, State.cart[i].quantity + delta);
  Cart.save(State.cart); renderCart();
}
function removeItem(i) { State.cart.splice(i, 1); Cart.save(State.cart); renderCart(); }

function fontStack(name) {
  const stacks = {
    'Inter': "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif",
    'Plus Jakarta Sans': "'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
    'System UI': "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif",
    'Segoe UI': "'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, sans-serif",
    'Arial': "Arial, Helvetica, sans-serif",
    'Verdana': "Verdana, Geneva, sans-serif",
    'Georgia': "Georgia, 'Times New Roman', serif",
  };
  return stacks[name] || stacks['Inter'];
}

function _faviconInit(logoUrl) {
  const s = document.createElement('script');
  s.src = '../assets/js/favicon-badge.js';
  s.onload = () => TTFavicon.init(logoUrl);
  document.head.appendChild(s);
}