/* =========================================================
   TapTapos — API client
   ========================================================= */

const TT = {
  base() {
    return '/api';
  },

  async request(endpoint, { method = 'GET', body = null, headers = {}, raw = false } = {}) {
    const url = `${this.base()}/${endpoint}`;
    const opts = { method, credentials: 'include', headers: { ...headers } };
    if (body instanceof FormData) opts.body = body;
    else if (body !== null) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(url, opts);
    if (raw) return res;
    let json;
    try { json = await res.json(); }
    catch { throw new APIError('bad_response', 'Server returned non-JSON.', res.status); }
    if (!json.ok) throw new APIError(json.error || 'error', json.message || 'Request failed.', res.status, json);
    return json.data;
  },

  login(email, password) { return this.request('auth/login.php', { method: 'POST', body: { email, password } }); },
  register(payload) { return this.request('auth/register.php', { method: 'POST', body: payload }); },
  logout() { return this.request('auth/logout.php', { method: 'POST' }); },
  me() { return this.request('auth/me.php'); },
  listBusinesses() { return this.request('businesses/list.php'); },
  selectBusiness(store_id) { return this.request('businesses/select.php', { method: 'POST', body: { store_id } }); },
  createBusiness(business_name, template) { return this.request('businesses/create.php', { method: 'POST', body: { business_name, template: template || 'fnb' } }); },
  deleteBusiness(store_id) { return this.request('businesses/delete.php', { method: 'POST', body: { store_id } }); },
  changePassword(current_password, new_password) { return this.request('auth/change_password.php', { method: 'POST', body: { current_password, new_password } }); },
  forgotPassword(email) { return this.request('auth/forgot-password.php', { method: 'POST', body: { email } }); },
  resetPassword(token, email, password) { return this.request('auth/reset-password.php', { method: 'POST', body: { token, email, password } }); },

  getStore() { return this.request('store/get.php?ts=' + Date.now()); },
  getStoreBySlug(slug) { return this.request('store/get.php?slug=' + encodeURIComponent(slug) + '&ts=' + Date.now()); },
  updateStore(fields) { ttCacheClear(); return this.request('store/update.php', { method: 'POST', body: fields }); },
  listPayments() { return this.request('store/payment_methods.php'); },
  savePayment(p) { ttCacheClear(); return this.request('store/payment_methods.php', { method: 'POST', body: p }); },
  deletePayment(id) { ttCacheClear(); return this.request('store/payment_methods.php', { method: 'POST', body: { action: 'delete', id } }); },

  listCategories(activeOnly = false, store_id) { let url = 'categories/index.php' + (activeOnly ? '?active_only=1' : ''); if (store_id) url += (activeOnly ? '&' : '?') + 'store_id=' + store_id; return this.request(url); },
  saveCategory(c) { ttCacheClear(); return this.request('categories/index.php', { method: 'POST', body: c }); },
  deleteCategory(id) { ttCacheClear(); return this.request('categories/index.php', { method: 'POST', body: { action: 'delete', id } }); },

  listProducts(availableOnly = false, store_id) { let url = 'products/index.php' + (availableOnly ? '?available_only=1' : ''); if (store_id) url += (availableOnly ? '&' : '?') + 'store_id=' + store_id; return this.request(url); },
  saveProduct(p) { ttCacheClear(); return this.request('products/index.php', { method: 'POST', body: p }); },
  deleteProduct(id) { ttCacheClear(); return this.request('products/index.php', { method: 'POST', body: { action: 'delete', id } }); },
  bulkDeleteProducts(ids) { ttCacheClear(); return this.request('products/index.php', { method: 'POST', body: { action: 'bulk_delete', ids } }); },
  bulkSetAvailable(ids, is_available) { ttCacheClear(); return this.request('products/index.php', { method: 'POST', body: { action: 'bulk_set_available', ids, is_available } }); },
  bulkSetCategory(ids, category_id) { ttCacheClear(); return this.request('products/index.php', { method: 'POST', body: { action: 'bulk_set_category', ids, category_id } }); },
  setStock(id, stock) { ttCacheClear(); return this.request('products/index.php', { method: 'POST', body: { action: 'set_stock', id, stock } }); },
  toggleAvailable(id) { ttCacheClear(); return this.request('products/index.php', { method: 'POST', body: { action: 'toggle_available', id } }); },

  createOrder(order) { return this.request('orders/create.php', { method: 'POST', body: order }); },
  listOrders(params = {}) { const q = new URLSearchParams(params).toString(); return this.request('orders/list.php' + (q ? '?' + q : '')); },
  getOrder(order_no, store_id) { let url = 'orders/get.php?order_no=' + encodeURIComponent(order_no); if (store_id) url += '&store_id=' + store_id; return this.request(url); },
  getOrdersByDevice(device_key) { return this.request('orders/by_device.php?device_key=' + encodeURIComponent(device_key)); },
  updateOrderStatus(id, status) { return this.request('orders/update_status.php', { method: 'POST', body: { id, status } }); },

  reportSales(from, to) { return this.request(`reports/sales.php?from=${from}&to=${to}`); },
  exportURL(type, from, to) { return `${this.base()}/reports/export.php?type=${type}&from=${from}&to=${to}`; },
  getPendingCountsPerStore() { return this.request('orders/pending_counts.php'); },

  async upload(file, bucket = 'products') {
    const prepared = await ttPrepareImageForUpload(file, bucket);
    const fd = new FormData();
    fd.append('file', prepared.file, prepared.name || prepared.file.name || 'upload.jpg');
    return this.request('uploads/upload.php?bucket=' + encodeURIComponent(bucket), { method: 'POST', body: fd });
  },
  deleteImage(url) { return this.request('uploads/delete.php', { method: 'POST', body: { url } }); },
};

async function ttPrepareImageForUpload(file, bucket) {
  if (!file || !file.type?.startsWith('image/') || file.type === 'image/gif') return { file, name: file?.name };
  const shouldCompress = bucket === 'products' || bucket === 'categories' || bucket === 'logos' || file.size > 900 * 1024;
  if (!shouldCompress) return { file, name: file.name };

  const dataUrl = await new Promise((resolve, reject) => {
    const r = new FileReader();
    r.onload = () => resolve(r.result);
    r.onerror = reject;
    r.readAsDataURL(file);
  });
  const img = await new Promise((resolve, reject) => {
    const im = new Image();
    im.onload = () => resolve(im);
    im.onerror = reject;
    im.src = dataUrl;
  });

  const maxSide = bucket === 'products' ? 1200 : 900;
  const scale = Math.min(1, maxSide / Math.max(img.width, img.height));
  const w = Math.max(1, Math.round(img.width * scale));
  const h = Math.max(1, Math.round(img.height * scale));
  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;
  const ctx = canvas.getContext('2d', { alpha: false });
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(0, 0, w, h);
  ctx.drawImage(img, 0, 0, w, h);

  const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.82));
  if (!blob) return { file, name: file.name };
  const safeBase = (file.name || 'image').replace(/\.[^.]+$/, '').replace(/[^a-z0-9_-]+/gi, '-').slice(0, 40) || 'image';
  const compressed = new File([blob], safeBase + '.jpg', { type: 'image/jpeg' });
  return { file: compressed, name: compressed.name };
}

function ttCacheClear() {
  try { Object.keys(sessionStorage).filter(k => k.startsWith('tt_')).forEach(k => sessionStorage.removeItem(k)); } catch {}
  try { Object.keys(localStorage).filter(k => k.startsWith('tt_')).forEach(k => localStorage.removeItem(k)); } catch {}
}

class APIError extends Error {
  constructor(code, message, status, payload) { super(message); this.code = code; this.status = status; this.payload = payload; }
}

// Kiosk store-context helpers (shared across kiosk pages)
function kioskSlug() { return new URLSearchParams(location.search).get('slug') || sessionStorage.getItem('tt_kiosk_slug') || localStorage.getItem('tt_kiosk_slug') || ''; }
function kioskStoreId() { return sessionStorage.getItem('tt_kiosk_store_id') || localStorage.getItem('tt_kiosk_store_id') || ''; }
function kioskSetContext(store) {
  if (store?.store_slug) { sessionStorage.setItem('tt_kiosk_slug', store.store_slug); localStorage.setItem('tt_kiosk_slug', store.store_slug); }
  if (store?.id) { sessionStorage.setItem('tt_kiosk_store_id', String(store.id)); localStorage.setItem('tt_kiosk_store_id', String(store.id)); }
}
function kioskLink(path) { const s = kioskSlug(); return s ? path + (path.includes('?') ? '&' : '?') + 'slug=' + encodeURIComponent(s) : path; }

const TTfmt = {
  money(n, currency = '₱') { return currency + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
  date(d) { if (!d) return ''; const dt = d instanceof Date ? d : new Date(String(d).replace(' ', 'T')); return dt.toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' }); },
  escape(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c])); },
};

function ttToast(msg, kind = 'success') {
  let host = document.getElementById('ttToastHost');
  if (!host) {
    host = document.createElement('div');
    host.id = 'ttToastHost';
    host.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(host);
  }
  const t = document.createElement('div');
  const p = kind === 'error' ? { bg:'#DC2626', fg:'#fff' } : { bg:'#16A34A', fg:'#fff' };
  t.style.cssText = `background:${p.bg};color:${p.fg};padding:12px 18px;border-radius:8px;font-size:14px;font-weight:700;box-shadow:0 8px 24px rgba(0,0,0,.18);max-width:360px;`;
  t.textContent = msg;
  host.appendChild(t);
  setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .2s'; }, 2200);
  setTimeout(() => t.remove(), 2500);
}
