/* Listings / search results page */

const PER_PAGE = 9;
const form = $('#filterForm');
const fCat = $('#fCat');
let page = Math.max(1, parseInt(qs.get('page'), 10) || 1);
let sort = qs.get('sort') || 'rel';
let view = localStorage.getItem('trilink_view') || 'grid';

/* ----- fill selects ----- */
DISTRICTS.forEach(d => $('#fDistrict').insertAdjacentHTML('beforeend', `<option value="${d}">${d}</option>`));
function fillCats(type) {
  const groups = type === 'vehicle' ? ['vehicle'] : type === 'property' ? ['property'] : type === 'rent' ? [] : ['property', 'vehicle'];
  const keep = fCat.value;
  fCat.innerHTML = '<option value="">All categories</option>' + groups.map(g =>
    `<optgroup label="${g === 'property' ? 'Property' : 'Vehicles'}">${CATEGORIES[g].filter(c => c.key !== 'rent').map(c => `<option value="${c.key}">${c.name}</option>`).join('')}</optgroup>`).join('');
  if ([...fCat.options].some(o => o.value === keep)) fCat.value = keep;
}

/* ----- read URL into the form ----- */
const cat0 = qs.get('cat') || '';
let type0 = qs.get('type') || '';
if (cat0 === 'rent') type0 = 'rent';
else if (cat0 && !type0) type0 = CAT_GROUP[cat0] || '';
form.type.value = type0;
fillCats(type0);
fCat.value = cat0 === 'rent' ? '' : cat0;
form.q.value = qs.get('q') || '';
form.district.value = qs.get('district') || '';
form.min.value = qs.get('min') || '';
form.max.value = qs.get('max') || '';
form.verified.checked = qs.get('verified') === '1';
form.featured.checked = qs.get('featured') === '1';
$('#sortSelect').value = sort;

function state() {
  return {
    type: form.type.value, q: form.q.value.trim(), cat: fCat.value, district: form.district.value,
    min: form.min.value, max: form.max.value,
    verified: form.verified.checked ? '1' : '', featured: form.featured.checked ? '1' : '',
  };
}

function filtered(s) {
  const q = s.q.toLowerCase();
  let list = LISTINGS.filter(l =>
    (!s.type || l.g === s.type) &&
    (!s.cat || l.t === s.cat) &&
    (!s.district || l.district === s.district) &&
    (!s.min || l.price >= +s.min) &&
    (!s.max || l.price <= +s.max) &&
    (!s.verified || SELLERS[l.seller]?.verified) &&
    (!s.featured || l.pkg) &&
    (!q || `${l.title} ${l.town} ${l.district} ${CAT_NAME[l.t]} ${Object.values(l.details).join(' ')}`.toLowerCase().includes(q)));
  const rank = { prem: 0, feat: 1, '': 2 };
  const by = {
    rel: (a, b) => rank[a.pkg] - rank[b.pkg] || a.days - b.days,
    new: (a, b) => a.days - b.days,
    low: (a, b) => a.price - b.price,
    high: (a, b) => b.price - a.price,
  }[sort];
  return list.sort(by);
}

function titleFor(s) {
  const what = s.cat ? CAT_NAME[s.cat] : s.type === 'property' ? 'Properties' : s.type === 'vehicle' ? 'Vehicles' : s.type === 'rent' ? 'Rentals' : 'All Ads';
  const verb = s.type === 'rent' ? 'for Rent' : (s.cat || s.type) ? 'for Sale' : '';
  return `${what} ${verb}${s.district ? ` in ${s.district}` : ''}`.replace(/\s+/g, ' ').trim();
}

const LABELS = { q: v => `“${v}”`, cat: v => CAT_NAME[v], district: v => v, min: v => `From ${formatPrice(v)}`, max: v => `Up to ${formatPrice(v)}`, verified: () => 'Verified sellers', featured: () => 'Featured ads', type: v => ({ property: 'Property', vehicle: 'Vehicles', rent: 'Rentals' }[v]) };

function render(scroll = false) {
  const s = state();
  const all = filtered(s);
  const pages = Math.max(1, Math.ceil(all.length / PER_PAGE));
  page = Math.min(page, pages);
  const slice = all.slice((page - 1) * PER_PAGE, page * PER_PAGE);

  const title = titleFor(s);
  $('#resultsTitle').textContent = title;
  $('#crumbLast').textContent = title;
  document.title = `${title} | Trilink Holdings`;
  $('#resultsSub').textContent = s.district
    ? `${PROVINCE_OF[s.district]} Province · contact sellers directly, no commission.`
    : 'Across all 25 districts of Sri Lanka · contact sellers directly, no commission.';
  $('#resultCount').innerHTML = `<b>${all.length}</b> ad${all.length === 1 ? '' : 's'} found`;

  const grid = $('#results');
  grid.classList.toggle('as-list', view === 'list');
  grid.innerHTML = slice.length ? slice.map(cardHTML).join('') : emptyState(
    'No ads match your search',
    'Try removing a filter or searching a nearby district.',
    '<button class="btn btn-gold" type="button" id="clearAll">Clear all filters</button>');
  $$('.card', grid).forEach((c, i) => { c.style.setProperty('--d', `${i * 0.04}s`); c.classList.add('pop-in'); });

  /* active filter chips */
  const active = Object.entries(s).filter(([, v]) => v);
  $('#activeChips').innerHTML = active.map(([k, v]) => `<button type="button" class="chip-x" data-k="${k}">${esc(LABELS[k](v))} ${icon('x')}</button>`).join('')
    + (active.length > 1 ? '<button type="button" class="chip-clear" id="clearAll2">Clear all</button>' : '');
  const n = active.length;
  $('#fCount').hidden = !n; $('#fCount').textContent = n;

  /* pager */
  $('#pager').innerHTML = pages < 2 ? '' :
    `<button type="button" data-p="${page - 1}" ${page === 1 ? 'disabled' : ''} aria-label="Previous page">${icon('arrowL')}</button>` +
    Array.from({ length: pages }, (_, i) => `<button type="button" data-p="${i + 1}" class="${i + 1 === page ? 'active' : ''}">${i + 1}</button>`).join('') +
    `<button type="button" data-p="${page + 1}" ${page === pages ? 'disabled' : ''} aria-label="Next page">${icon('arrowR')}</button>`;

  /* keep the URL shareable */
  const p = new URLSearchParams();
  Object.entries(s).forEach(([k, v]) => v && p.set(k, v));
  if (sort !== 'rel') p.set('sort', sort);
  if (page > 1) p.set('page', page);
  history.replaceState(null, '', `listings.html${p.toString() ? '?' + p : ''}`);
  if (scroll) $('.results-section').scrollIntoView({ behavior: 'smooth' });
}

/* ----- events ----- */
const desktop = () => window.matchMedia('(min-width:961px)').matches;
form.addEventListener('change', e => {
  if (e.target.name === 'type') fillCats(form.type.value);
  page = 1;
  if (desktop()) render();
});
form.q.addEventListener('input', () => { page = 1; if (desktop()) render(); });
form.addEventListener('submit', e => { e.preventDefault(); page = 1; render(); closeSheet(); });
$('#applyFilters').addEventListener('click', () => { page = 1; render(true); closeSheet(); });
$('#resetFilters').addEventListener('click', () => setTimeout(() => { fillCats(''); page = 1; render(); }, 0));
$('#sortSelect').addEventListener('change', e => { sort = e.target.value; page = 1; render(); });

function clearAll() { form.reset(); fillCats(''); page = 1; render(); }
document.addEventListener('click', e => {
  if (e.target.closest('#clearAll, #clearAll2')) return clearAll();
  const chip = e.target.closest('.chip-x');
  if (chip) {
    const k = chip.dataset.k;
    if (k === 'verified' || k === 'featured') form[k].checked = false;
    else if (k === 'type') { form.type.value = ''; fillCats(''); }
    else if (k === 'cat') fCat.value = '';
    else form[k].value = '';
    page = 1; render();
  }
  const pb = e.target.closest('#pager button[data-p]');
  if (pb && !pb.disabled) { page = +pb.dataset.p; render(true); }
});

$$('.view-toggle button').forEach(b => {
  b.classList.toggle('active', b.dataset.view === view);
  b.addEventListener('click', () => {
    view = b.dataset.view;
    localStorage.setItem('trilink_view', view);
    $$('.view-toggle button').forEach(x => x.classList.toggle('active', x === b));
    render();
  });
});

/* ----- mobile filter sheet ----- */
const sheet = $('#filters'), sheetBg = $('#sheetBackdrop');
function openSheet() { sheet.classList.add('open'); sheetBg.classList.add('open'); document.body.classList.add('drawer-open'); }
function closeSheet() { sheet.classList.remove('open'); sheetBg.classList.remove('open'); document.body.classList.remove('drawer-open'); }
$('#openFilters').addEventListener('click', openSheet);
$('#closeFilters').addEventListener('click', closeSheet);
sheetBg.addEventListener('click', closeSheet);

render();
