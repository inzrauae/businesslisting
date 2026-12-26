/* =====================================================
   Trilink Holdings — shared layout + helpers (every page)
   Pages set <body data-page="..."> and load: data.js → core.js → pages/<page>.js
   ===================================================== */

const PAGE = document.body.dataset.page || '';
const qs = new URLSearchParams(location.search);
// a Trilink agent's link (?agent=TLA001) is remembered so the Agent ID is filled in on Post Ad and broker packages, even after logging in
if (/^[A-Za-z]{0,3}\d{1,6}$/.test(qs.get('agent') || '')) localStorage.setItem('tl_agent', qs.get('agent').toUpperCase());
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const formatPrice = n => 'Rs. ' + Number(n).toLocaleString('en-US');
const ago = d => d < 1 ? `${Math.max(1, Math.round(d * 24))} hours ago` : d < 2 ? 'Yesterday' : `${Math.round(d)} days ago`;
const listingUrl = l => `/ad/${encodeURIComponent(l.id)}`;
const adLink = id => `${location.origin}/ad/${encodeURIComponent(id)}`;
/** WhatsApp text about an ad: the link on its own line makes WhatsApp show the ad photo as a preview. */
/* Extent: a number plus a Perches / Acres choice, saved as text like "20 Perches" */
const EXTENT_UNITS = ['Perches', 'Acres'];
function parseExtent(v = '') {
  const m = String(v).trim().match(/^([\d.,]+)\s*(.*)$/);
  if (!m) return { num: '', unit: 'Perches' };
  return { num: m[1].replace(/,/g, ''), unit: /^a/i.test(m[2]) ? 'Acres' : 'Perches' };
}
const extentValue = (num, unit) => (String(num).trim() ? `${String(num).trim()} ${unit}` : '');
function extentHTML(value = '', attrs = '') {
  const { num, unit } = parseExtent(value);
  return `<div class="unit-input"><input class="input" type="number" min="0" step="any" inputmode="decimal" placeholder="e.g. 20" value="${esc(num)}" ${attrs}>`
    + `<select class="unit" aria-label="Extent unit">${EXTENT_UNITS.map(u => `<option${u === unit ? ' selected' : ''}>${u}</option>`).join('')}</select></div>`;
}
const adWaText = l => [
  "Hi, I'm interested in your ad on Trilink Holdings:",
  `*${l.title}* (Ad ${l.id})`,
  `${formatPrice(l.price)}${l.per ? ' ' + l.per : ''}`,
  '',
  adLink(l.id),
].join('\n');
const findListing = id => [PAGE_DATA.listing, ...(PAGE_DATA.listings || []), ...(PAGE_DATA.featured || []), ...(PAGE_DATA.latest || [])].find(l => l && l.id === id);
const USER = BOOT.user || null;
const cardImg = l => (l.thumbs && l.thumbs[0]) || l.photos[0] || '';

/* JSON API helper: same-origin session + CSRF token */
async function api(url, { method = 'GET', body, form } = {}, retried = false) {
  const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
  const meta = document.querySelector('meta[name="csrf-token"]');
  if (meta?.content) headers['X-CSRF-TOKEN'] = meta.content;
  let payload;
  if (form) payload = form;
  else if (body !== undefined) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body); }
  const res = await fetch(url, { method, headers, body: payload, credentials: 'same-origin' });
  // 419 = the page was open so long its security token went stale: get a fresh one and try once more
  if (res.status === 419 && !retried) {
    const fresh = await fetch('/api/auth/me', { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(r => r.json()).catch(() => null);
    if (fresh?.csrf && meta) {
      meta.content = fresh.csrf;
      return api(url, { method, body, form }, true);
    }
  }
  let data = null;
  try { data = await res.json(); } catch { /* empty body */ }
  if (!res.ok) {
    // plain-language reasons, so an error says what actually happened (code at the end helps support)
    const why = {
      401: 'You were logged out. Please log in again, then try once more.',
      403: 'The server blocked this request. Please try again, or contact us if it keeps happening.',
      413: 'The photos are too large to upload together. Please use fewer or smaller photos.',
      419: 'This page was open too long. Please refresh the page and try again.',
      429: 'Too many tries. Please wait a minute.',
    }[res.status];
    const err = new Error((res.status === 422 && data?.message) || why || data?.message || `Something went wrong (error ${res.status}). Please try again.`);
    err.status = res.status;
    err.errors = data?.errors || {};
    throw err;
  }
  return data;
}
/* show Laravel validation errors under the matching form fields */
function showErrors(formEl, err) {
  $$('.f-msg', formEl).forEach(x => x.remove());
  let first = null;
  Object.entries(err.errors || {}).forEach(([name, msgs]) => {
    const field = formEl.querySelector(`[name="${name.split('.')[0]}"]`);
    const host = field?.closest('.f-block, .check, .dropzone') || field;
    if (host) {
      host.insertAdjacentHTML('afterend', `<p class="f-msg">${esc(msgs[0])}</p>`);
      first ||= field;
    }
  });
  if (first) first.focus();
  toast(Object.values(err.errors || {})[0]?.[0] || err.message);
}
function setCsrf(token) {
  if (token) document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', token);
}

/* ---------- Navigation ---------- */
const NAV = [
  ['/ads?type=property', 'Properties', 'property'],
  ['/ads?type=vehicle', 'Vehicles', 'vehicle'],
  ['/districts', 'Districts', 'districts'],
  ['/map', 'Map Search', 'map'],
  ['/packages', 'Packages', 'packages'],
  ['/how-it-works', 'How It Works', 'how'],
  ['/contact', 'Contact', 'contact'],
];
const DRAWER_EXTRA = [
  ['/about', 'About Us', 'about'],
  ['/how-it-works#safety', 'Safety Tips', 'safety'],
  ['/saved', 'Saved Ads', 'wishlist'],
];
function navActive(key) {
  if (key === PAGE) return true;
  if (PAGE === 'listings') return qs.get('type') === key;
  return false;
}

/* ---------- Layout injection ---------- */
function renderLayout() {
  const navLinks = NAV.map(([h, label, key]) => `<a href="${h}"${navActive(key) ? ' class="active" aria-current="page"' : ''}>${label}</a>`).join('');
  const extra = DRAWER_EXTRA.map(([h, label, key]) => `<a href="${h}" class="drawer-only${navActive(key) ? ' active' : ''}">${label}</a>`).join('');

  const header = `
<header class="site-header">
  <div class="container header-inner">
    <a href="/" class="brand" aria-label="Trilink Holdings home">
      <img src="/assets/logo.png" alt="">
      <span class="brand-text"><b>TRILINK</b><small>HOLDINGS</small></span>
    </a>
    <nav class="main-nav" id="mainNav" aria-label="Main">
      <div class="drawer-head">
        <span class="brand-text"><b>TRILINK</b><small>HOLDINGS</small></span>
        <button class="drawer-close" id="drawerClose" aria-label="Close menu">${icon('x')}</button>
      </div>
      <a href="/" class="drawer-only${PAGE === 'home' ? ' active' : ''}">Home</a>
      ${navLinks}${extra}
      <div class="drawer-foot">
        <a href="/post-ad" class="btn btn-gold">+ Post Free Ad</a>
        ${window.BOOT.agent ? '<a href="/agent" class="btn btn-outline-light">Agent dashboard</a>' : ''}
        ${USER ? `<a href="/my-ads" class="btn btn-outline-light">My Ads</a><button type="button" class="btn btn-outline-light" data-logout>Log out</button>`
               : '<a href="/login" class="btn btn-outline-light">Login / Register</a>'}
        <div class="drawer-contact">
          <span>Need help? Call or WhatsApp us</span>
          <a href="tel:${PHONE}">${PHONE_DISPLAY}</a>
        </div>
      </div>
    </nav>
    <div class="nav-backdrop" id="navBackdrop"></div>
    <div class="header-actions">
      <a href="/saved" class="icon-btn hide-mobile" title="Saved ads" aria-label="Saved ads">${icon('heart')}<span class="badge" id="wishCount">0</span></a>
      <a href="/ads" class="icon-btn show-mobile" aria-label="Search">${icon('search')}</a>
      <a href="/saved" class="icon-btn show-mobile" aria-label="Saved ads and alerts">${icon('bell')}<span class="dot-badge" id="wishDot" hidden></span></a>
      ${window.BOOT.agent ? `<a href="/agent" class="btn btn-ghost btn-sm hide-mobile" title="Agent ${esc(window.BOOT.agent.code)}">Agent</a>` : ''}
      ${USER ? `<a href="/my-ads" class="btn btn-ghost btn-sm" title="${esc(USER.name)}">My Ads</a><button type="button" class="btn btn-ghost btn-sm hide-mobile" data-logout title="Log out of ${esc(USER.name)}">Log out</button>` : '<a href="/login" class="btn btn-ghost btn-sm">Login</a>'}
      <a href="/post-ad" class="btn btn-gold btn-sm">+ Post Free Ad</a>
      <button class="menu-toggle" id="menuToggle" aria-label="Open menu"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>`;

  const cta = document.body.dataset.cta === 'off' ? '' : `
<section class="cta-band">
  <div class="container cta-inner">
    <div>
      <h2>Have a property or vehicle to sell?</h2>
      <p>Post your first ad free today, or call us to choose the right package.</p>
    </div>
    <div class="cta-actions">
      <a href="/post-ad" class="btn btn-dark">Post free ad</a>
      <a href="${WA()}" class="btn btn-wa" target="_blank" rel="noopener">WhatsApp ${PHONE_DISPLAY}</a>
    </div>
  </div>
</section>`;

  const footer = `
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="f-brand">
      <a href="/" class="brand"><img src="/assets/logo.png" alt="Trilink Holdings logo"><span class="brand-text"><b>TRILINK</b><small>HOLDINGS</small></span></a>
      <p>Sri Lanka's online classified marketplace for properties and vehicles, connecting buyers and sellers on one simple platform.</p>
      <p class="f-contact">Call / WhatsApp: <a href="tel:${PHONE}">${PHONE_DISPLAY}</a></p>
      <p class="f-hours">Support hours: ${esc(SET.hours || 'Mon – Sat, 8.30 am – 6.00 pm')}</p>
      <div class="f-social">
        ${SET.facebook ? `<a href="${esc(SET.facebook)}" aria-label="Trilink Holdings on Facebook" target="_blank" rel="noopener me">` : '<a hidden>'}<svg viewBox="0 0 24 24"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v7h4v-7h3l1-4h-4V8z"/></svg></a>
        <a href="${WA()}" aria-label="WhatsApp" target="_blank" rel="noopener">${icon('chat')}</a>
        <a href="tel:${PHONE}" aria-label="Call">${icon('phone')}</a>
      </div>
    </div>
    <div>
      <h5>Property</h5>
      <a href="/ads?cat=land">Lands for Sale</a><a href="/ads?cat=house">Houses for Sale</a><a href="/ads?cat=apartment">Apartments &amp; Condos</a><a href="/ads?cat=commercial">Commercial Property</a><a href="/ads?type=rent&group=property">Property Rentals</a>
    </div>
    <div>
      <h5>Vehicles</h5>
      <a href="/ads?cat=car">Cars</a><a href="/ads?cat=suv">SUVs &amp; Crossovers</a><a href="/ads?cat=van">Vans</a><a href="/ads?cat=bike">Motorcycles</a><a href="/ads?cat=tuk">Three-wheelers</a><a href="/ads?cat=truck">Commercial Vehicles</a><a href="/ads?type=rent&group=vehicle">Vehicle Rentals</a>
    </div>
    <div>
      <h5>Company</h5>
      <a href="/about">About Us</a><a href="/packages">Advertising Packages</a><a href="/how-it-works">How It Works</a><a href="/how-it-works#safety">Safety Tips</a><a href="/contact">Contact &amp; Help</a><a href="/agent/register">Become an Agent</a><a href="/agent/login">Agent Login</a><a href="/post-ad" class="gold">Post Your Ad Free</a>
    </div>
  </div>
  <div class="container footer-trust">
    <span>Verified sellers</span><span>Ads reviewed before publishing</span><span>No commission on sales</span><span>Sri Lankan owned &amp; operated</span>
  </div>
  <div class="container footer-bottom">
    <span>© ${new Date().getFullYear()} Trilink Holdings. All rights reserved.</span>
    <span class="f-credit">Website development by <a href="https://webdevelopment.lk/" target="_blank" rel="noopener">Web development Sri Lanka</a></span>
    <span class="f-legal"><a href="/legal#terms">Terms of Use</a><a href="/legal#privacy">Privacy Policy</a><a href="/legal#rules">Posting Rules</a></span>
  </div>
</footer>
<a href="${WA()}" class="wa-float" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
  <svg viewBox="0 0 32 32"><path d="M16 3C9 3 3.3 8.6 3.3 15.6c0 2.4.7 4.7 1.9 6.6L3 29l7-2.1c1.8 1 3.9 1.5 6 1.5 7 0 12.7-5.6 12.7-12.6S23 3 16 3zm0 23.1c-1.9 0-3.8-.5-5.4-1.5l-.4-.2-4.1 1.2 1.2-4-.3-.4c-1.1-1.7-1.7-3.6-1.7-5.6C5.3 9.8 10.1 5 16 5s10.7 4.8 10.7 10.6S21.9 26.1 16 26.1zm5.9-7.9c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.3.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.7 5 .8.3 1.4.5 1.9.7.8.3 1.5.2 2.1.1.6-.1 1.9-.8 2.2-1.5.3-.7.3-1.4.2-1.5-.1-.1-.3-.2-.6-.4z"/></svg>
</a>`;

  const tab = (href, key, ico, label, extraCls = '') =>
    `<a href="${href}" class="tab ${extraCls}${tabKey() === key ? ' active' : ''}"${tabKey() === key ? ' aria-current="page"' : ''}>${ico}<span>${label}</span>${key === 'saved' ? '<b class="tab-badge" id="tabWish" hidden>0</b>' : ''}</a>`;
  const tabbar = `
<nav class="tabbar" aria-label="App navigation">
  ${tab('/', 'home', icon('home'), 'Home')}
  ${tab('/ads', 'search', icon('search'), 'Search')}
  ${tab('/post-ad', 'post', `<i>${icon('plus')}</i>`, 'Post Ad', 'tab-post')}
  ${tab('/saved', 'saved', icon('heart'), 'Saved')}
  <button class="tab${tabKey() === 'account' ? ' active' : ''}" id="tabMenu">${icon('user')}<span>Account</span></button>
</nav>`;

  const main = document.querySelector('main');
  main.insertAdjacentHTML('beforebegin', header);
  main.insertAdjacentHTML('afterend', cta + footer + tabbar);
}
function tabKey() {
  return { home: 'home', listings: 'search', listing: 'search', map: 'search', districts: 'search', post: 'post', wishlist: 'saved', login: 'account', 'my-ads': 'account' }[PAGE] || '';
}

/* ---------- Drawer + header ---------- */
function initChrome() {
  const nav = $('#mainNav'), backdrop = $('#navBackdrop');
  const setDrawer = open => {
    nav.classList.toggle('open', open);
    backdrop.classList.toggle('open', open);
    document.body.classList.toggle('drawer-open', open);
  };
  $('#menuToggle').addEventListener('click', () => setDrawer(!nav.classList.contains('open')));
  $('#tabMenu').addEventListener('click', () => setDrawer(true));
  $('#drawerClose').addEventListener('click', () => setDrawer(false));
  backdrop.addEventListener('click', () => setDrawer(false));
  $$('a', nav).forEach(a => a.addEventListener('click', () => setDrawer(false)));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') setDrawer(false); });

  const header = $('.site-header');
  const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 40);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
}

/* ---------- Saved ads (stored in this browser) ---------- */
const WISH_KEY = 'trilink_saved_ads';
if (USER) { try { localStorage.setItem(WISH_KEY, JSON.stringify(USER.saved || [])); } catch { /* private mode */ } }
const Wish = {
  ids() { try { return JSON.parse(localStorage.getItem(WISH_KEY)) || []; } catch { return []; } },
  has(id) { return this.ids().includes(id); },
  toggle(id) {
    const ids = this.ids();
    const i = ids.indexOf(id);
    i >= 0 ? ids.splice(i, 1) : ids.push(id);
    try { localStorage.setItem(WISH_KEY, JSON.stringify(ids)); } catch { /* private mode */ }
    updateWishBadges(true);
    document.dispatchEvent(new CustomEvent('wish:change', { detail: { id, saved: i < 0 } }));
    if (USER) api(`/api/saved/${encodeURIComponent(id)}`, { method: 'POST' }).catch(() => toast('Could not sync saved ads'));
    return i < 0;
  },
};
function updateWishBadges(bump = false) {
  const n = Wish.ids().length;
  const badge = $('#wishCount'), tb = $('#tabWish'), dot = $('#wishDot');
  if (badge) { badge.textContent = n; if (bump) replay(badge, 'bump'); }
  if (tb) { tb.textContent = n; tb.hidden = n === 0; }
  if (dot) dot.hidden = n === 0;
}
document.addEventListener('click', e => {
  const w = e.target.closest('[data-wish]');
  if (!w) return;
  e.preventDefault();
  const id = w.dataset.wish;
  const saved = Wish.toggle(id);
  $$(`[data-wish="${id}"]`).forEach(b => {
    b.classList.toggle('on', saved);
    b.setAttribute('aria-pressed', saved);
  });
  replay(w, 'beat');
  toast(saved ? 'Saved to your list' : 'Removed from saved ads');
});

/* ---------- Toast ---------- */
function toast(msg) {
  let t = $('#toast');
  if (!t) {
    document.body.insertAdjacentHTML('beforeend', '<div class="toast" id="toast" role="status" aria-live="polite"></div>');
    t = $('#toast');
  }
  t.textContent = msg;
  t.classList.add('show');
  clearTimeout(t._h);
  t._h = setTimeout(() => t.classList.remove('show'), 2200);
}

/* shrink big phone photos before upload (max 1920px JPEG): faster uploads and under the server's size limit */
async function shrinkPhoto(file) {
  if (file.size < 900 * 1024 && /jpe?g|png|webp/.test(file.type)) return file;
  try {
    const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const k = Math.min(1, 1920 / Math.max(bmp.width, bmp.height));
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
    const g = c.getContext('2d');
    g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
    g.drawImage(bmp, 0, 0, c.width, c.height);
    bmp.close?.();
    const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', 0.85));
    if (!blob || blob.size >= file.size) return file;
    return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
  } catch {
    return file; // the browser cannot read this format: send it as it is
  }
}
/* ---------- Shared components ---------- */
function typeLabel(l) {
  const base = CAT_NAME[l.t] || 'Listing';
  if (l.g === 'rent') return 'For Rent';
  return l.g === 'vehicle' ? base.replace(/s$/, '') : `${base.replace(/s$/, '')} · For Sale`;
}
function cardHTML(l) {
  const s = l.seller || {};
  const saved = Wish.has(l.id);
  const pkgTag = l.pkg === 'prem' ? '<span class="tag prem">Premium</span>' : l.pkg === 'feat' ? '<span class="tag feat">Featured</span>' : '';
  const vTag = l.verified ? `<span class="tag verified">${icon('check')}Verified</span>` : s.verified ? `<span class="tag verified">${icon('check')}Verified Seller</span>` : '';
  const badge = l.g === 'rent' ? 'For Rent' : l.cond || (l.g === 'vehicle' ? '' : 'For Sale');
  return `
  <article class="card" data-t="${l.t}" data-g="${l.g}">
    <a class="card-cover" href="${listingUrl(l)}" aria-label="${esc(l.title)}"></a>
    <div class="card-media">
      <span class="fallback">${icon(l.t)}</span>
      <img src="${esc(cardImg(l))}" alt="" loading="lazy" onerror="this.remove()">
      <div class="tags">${l.reserved ? '<span class="tag reserved">Reserved</span>' : ''}${vTag}${pkgTag}</div>
      <button class="wish${saved ? ' on' : ''}" data-wish="${l.id}" aria-pressed="${saved}" aria-label="Save ad">${icon('heart')}</button>
      ${badge ? `<span class="cond">${esc(badge)}</span>` : ''}
      <span class="photos">${icon('camera')} ${l.photos.length}</span>
    </div>
    <div class="card-body">
      <div class="card-meta"><span class="cat">${esc(CAT_NAME[l.t] || 'Listing')}</span><span class="ago">${icon('clock')}${ago(l.days)}</span></div>
      <h3>${esc(l.title)}</h3>
      <div class="specs">${l.specs.map(x => `<span>${esc(x)}</span>`).join('')}</div>
      <div class="price">${formatPrice(l.price)}${l.per ? ` <small>${l.per}</small>` : ''}</div>
      ${l.negotiable ? '<span class="nego">Negotiable</span>' : ''}
    </div>
    <div class="card-foot">
      <span class="loc">${icon('pin')}${esc(l.town)}, ${esc(l.district)}</span>
      <div class="card-actions">
        ${l.wa !== false ? `<a href="${WA(adWaText(l), intlPhone(l.phone))}" target="_blank" rel="noopener">WhatsApp</a>` : ''}
        <a href="tel:${esc(l.phone || PHONE)}" class="call">Call</a>
      </div>
    </div>
  </article>`;
}

function catItemHTML(c) {
  return `<a href="/ads?cat=${c.key}" class="cat-item">
    <span class="cat-ico">${icon(c.key)}</span>
    <span class="cat-txt"><b>${c.name}</b><small>${c.desc}</small></span>
    <span class="cat-n">${c.n}</span></a>`;
}

function planHTML(p, { cta = 'post' } = {}) {
  const href = cta === 'post' ? `/post-ad?plan=${p.key}` : WA(`Hi Trilink, I want the ${p.name} package`);
  return `
  <div class="plan ${p.cls || ''}">
    ${p.ribbon ? `<span class="ribbon">${p.ribbon}</span>` : ''}
    <div class="plan-name">${p.name}</div>
    <div class="plan-price">${p.amount > 0 ? `<b>${p.price}</b><span class="per">/ ad</span>` : '<b class="free">Free</b>'}</div>
    <span class="plan-dur">${p.dur} · ${p.photos} photo${p.photos > 1 ? 's' : ''}</span>
    <p class="plan-desc">${p.desc}</p>
    <hr>
    <ul class="feat-list">${p.list.map(f => `<li>${esc(f)}</li>`).join('')}</ul>
    <div class="plan-cta"><a href="${href}" class="btn ${p.btn[1]}">${p.btn[0]}</a></div>
  </div>`;
}

function reviewHTML(r) {
  return `<figure class="review">
    <span class="stars">★★★★★</span>
    <p>${r.text}</p>
    <figcaption class="review-who"><span class="avatar">${r.ini}</span><div><b>${r.name}</b><small>${r.where}</small></div><span class="vbadge">${icon('check')}Verified</span></figcaption>
  </figure>`;
}

function tipsHTML() {
  return TIPS.map(([b, s]) => `<li><b>${b}</b><span>${s}</span></li>`).join('');
}

function emptyState(title, text, btn = '') {
  return `<div class="empty"><span class="empty-ico">${icon('search')}</span><h3>${title}</h3><p>${text}</p>${btn}</div>`;
}

/* chip filters inside a grid (home page sections) */
function bindChipFilter(bar) {
  bar.addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    $$('button', bar).forEach(x => x.classList.toggle('active', x === b));
    const f = b.dataset.f;
    let i = 0;
    $$(`#${bar.dataset.target} .card`).forEach(c => {
      const show = f === 'all' || c.dataset.t === f || c.dataset.g === f;
      c.style.display = show ? '' : 'none';
      if (show) { c.style.setProperty('--d', `${(i++) * 0.06}s`); replay(c, 'pop-in'); }
    });
  });
}

/* restart a CSS animation class on an element */
function replay(el, cls) {
  el.classList.remove(cls);
  void el.offsetWidth;
  el.classList.add(cls);
}

/* ---------- Animations (scroll reveal + count-up) ---------- */
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
function countUp(el) {
  const m = el.textContent.trim().match(/^(\D*?)([\d,]+)(.*)$/);
  if (!m || el.dataset.counted) return;
  el.dataset.counted = '1';
  const [, pre, num, post] = m;
  const target = parseInt(num.replace(/,/g, ''), 10);
  if (!target) return;
  const dur = Math.min(1600, 600 + target / 50), t0 = performance.now();
  const step = now => {
    const p = Math.min(1, (now - t0) / dur);
    el.textContent = pre + Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('en-US') + post;
    if (p < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}
let revealIO = null;
function initAnimations() {
  if (reduceMotion || !('IntersectionObserver' in window)) return;
  document.documentElement.classList.add('anim');
  revealIO = new IntersectionObserver(entries => entries.forEach(en => {
    if (!en.isIntersecting) return;
    const el = en.target;
    el.classList.add('in');
    const done = ev => { if (ev.target !== el) return; el.classList.remove('reveal', 'from-left', 'from-right', 'zoom'); el.removeEventListener('transitionend', done); };
    el.addEventListener('transitionend', done);
    revealIO.unobserve(el);
  }), { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

  const tag = (sel, { cls = '', stagger = 0, mod = 0 } = {}) => $$(sel).forEach((el, i) => {
    if (el.closest('.no-reveal')) return;
    el.classList.add('reveal');
    if (cls) el.classList.add(cls);
    if (stagger) el.style.setProperty('--d', `${(mod ? i % mod : i) * stagger}s`);
    revealIO.observe(el);
  });
  tag('.section-head'); tag('.page-hero .container');
  tag('.cat-panel:first-child', { cls: 'from-left' }); tag('.cat-panel:last-child', { cls: 'from-right' });
  tag('.listing-grid:not(.results) .card', { stagger: 0.1, mod: 3 });
  tag('.section-foot'); tag('.province-bar'); tag('.district-grid'); tag('.district-panel', { cls: 'zoom' });
  tag('.map-copy', { cls: 'from-left' }); tag('.map-visual.teaser', { cls: 'zoom' });
  tag('.tool-list li', { stagger: 0.08 }); tag('.plan', { stagger: 0.12 }); tag('.compare');
  tag('.why', { stagger: 0.08, mod: 3 }); tag('.trust-item', { stagger: 0.1 }); tag('.seg');
  tag('.review', { stagger: 0.12 }); tag('.safety-copy', { cls: 'from-left' }); tag('.tips li', { stagger: 0.08 });
  tag('.faq', { stagger: 0.06, mod: 2 }); tag('.info-card', { stagger: 0.08, mod: 3 });
  tag('.cta-inner > *', { stagger: 0.15 }); tag('.footer-grid > *', { stagger: 0.1 });

  const counters = $$('[data-count]');
  const cio = new IntersectionObserver(entries => entries.forEach(en => {
    if (en.isIntersecting) { countUp(en.target); cio.unobserve(en.target); }
  }), { threshold: 0.5 });
  counters.forEach(el => cio.observe(el));
}

document.addEventListener('click', async e => {
  if (!e.target.closest('[data-logout]')) return;
  try { await api('/api/auth/logout', { method: 'POST' }); } catch { /* already logged out */ }
  try { localStorage.removeItem(WISH_KEY); } catch { /* private mode */ }
  location.href = '/';
});

/* ---------- Boot ---------- */
renderLayout();
initChrome();
updateWishBadges();
document.addEventListener('DOMContentLoaded', initAnimations);
