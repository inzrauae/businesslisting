/* Listings / search results page — results come from GET /api/listings */

const PER_PAGE = 9;
const form = $('#filterForm');
const fCat = $('#fCat');
let page = Math.max(1, parseInt(qs.get('page'), 10) || 1);
let sort = qs.get('sort') || 'rel';
let view = localStorage.getItem('trilink_view') || 'grid';
let reqId = 0;

/* ----- fill selects ----- */
DISTRICTS.forEach(d => $('#fDistrict').insertAdjacentHTML('beforeend', `<option value="${d}">${d}</option>`));
function fillCats(type) {
  const groups = type === 'vehicle' ? ['vehicle'] : type === 'property' ? ['property'] : ['property', 'vehicle'];
  const keep = fCat.value;
  fCat.innerHTML = type === 'rent'
    ? '<option value="">All rentals</option>' + rentalOptions()
    : '<option value="">All categories</option>' + groups.map(g =>
      `<optgroup label="${g === 'property' ? 'Property' : 'Vehicles'}">${CATEGORIES[g].filter(c => !isTile(c)).map(c => `<option value="${c.key}">${c.name}</option>`).join('')}</optgroup>`).join('');
  if ([...fCat.options].some(o => o.value === keep)) fCat.value = keep;
}

/* ----- read URL into the form ----- */
let cat0 = qs.get('cat') || '';
let type0 = qs.get('type') || '';
let group0 = qs.get('group') || '';
if (cat0 === 'rent' || cat0 === 'vrent') { type0 = 'rent'; group0 = cat0 === 'rent' ? 'property' : 'vehicle'; cat0 = ''; }
else if (cat0 && !type0) type0 = CAT_GROUP[cat0] || '';
form.type.value = type0;
fillCats(type0);
fCat.value = cat0 || (type0 === 'rent' && RENT_NAME[group0] ? '@' + group0 : '');
form.q.value = qs.get('q') || '';
form.district.value = qs.get('district') || '';
form.min.value = qs.get('min') || '';
form.max.value = qs.get('max') || '';
form.verified.checked = qs.get('verified') === '1';
form.featured.checked = qs.get('featured') === '1';
$('#sortSelect').value = sort;

function state() {
  return {
    type: form.type.value, group: fCat.value.startsWith('@') ? fCat.value.slice(1) : '',
    q: form.q.value.trim(), cat: fCat.value.startsWith('@') ? '' : fCat.value, district: form.district.value,
    min: form.min.value, max: form.max.value,
    verified: form.verified.checked ? '1' : '', featured: form.featured.checked ? '1' : '',
  };
}

function titleFor(s) {
  const what = s.cat ? CAT_NAME[s.cat] : s.type === 'property' ? 'Properties' : s.type === 'vehicle' ? 'Vehicles' : s.type === 'rent' ? (RENT_NAME[s.group] || 'Rentals') : 'All Ads';
  const verb = s.type === 'rent' ? (s.cat ? 'for Rent' : '') : (s.cat || s.type) ? 'for Sale' : '';
  return `${what} ${verb}${s.district ? ` in ${s.district}` : ''}`.replace(/\s+/g, ' ').trim();
}

const LABELS = { q: v => `“${v}”`, cat: v => CAT_NAME[v], district: v => v, min: v => `From ${formatPrice(v)}`, max: v => `Up to ${formatPrice(v)}`, verified: () => 'Verified sellers', featured: () => 'Featured ads', group: v => RENT_NAME[v], type: v => ({ property: 'Property', vehicle: 'Vehicles', rent: 'Rentals' }[v]) };

function skeleton() {
  return Array.from({ length: 6 }, () => '<div class="card skeleton"><div class="sk-media"></div><div class="sk-line"></div><div class="sk-line short"></div></div>').join('');
}

async function render(scroll = false) {
  const s = state();
  const id = ++reqId;

  /* header, chips and URL update straight away */
  const title = titleFor(s);
  $('#resultsTitle').textContent = title;
  $('#crumbLast').textContent = title;
  document.title = `${title === 'All Ads' ? 'Properties & Vehicles for Sale in Sri Lanka' : s.district ? title : title + ' in Sri Lanka'} | Trilink Holdings`;
  $('#resultsSub').textContent = s.district
    ? `${PROVINCE_OF[s.district]} Province · contact sellers directly, no commission.`
    : 'Across all 25 districts of Sri Lanka · contact sellers directly, no commission.';
  const active = Object.entries(s).filter(([, v]) => v);
  $('#activeChips').innerHTML = active.map(([k, v]) => `<button type="button" class="chip-x" data-k="${k}">${esc(LABELS[k](v))} ${icon('x')}</button>`).join('')
    + (active.length > 1 ? '<button type="button" class="chip-clear" id="clearAll2">Clear all</button>' : '');
  $('#fCount').hidden = !active.length; $('#fCount').textContent = active.length;

  const p = new URLSearchParams();
  Object.entries(s).forEach(([k, v]) => v && p.set(k, v));
  if (sort !== 'rel') p.set('sort', sort);
  if (page > 1) p.set('page', page);
  history.replaceState(null, '', `/ads${p.toString() ? '?' + p : ''}`);

  const grid = $('#results');
  grid.classList.toggle('as-list', view === 'list');
  grid.innerHTML = skeleton();
  grid.setAttribute('aria-busy', 'true');
  if (scroll) $('.results-section').scrollIntoView({ behavior: 'smooth' });

  let res;
  try {
    p.set('per_page', PER_PAGE);
    p.set('page', page);
    res = await api(`/api/listings?${p}`);
  } catch (err) {
    if (id !== reqId) return;
    grid.innerHTML = emptyState('Could not load ads', err.message, '<button class="btn btn-gold" type="button" id="retry">Try again</button>');
    grid.removeAttribute('aria-busy');
    return;
  }
  if (id !== reqId) return; // a newer search started

  const { data, meta } = res;
  page = meta.page;
  $('#resultCount').innerHTML = `<b>${meta.total}</b> ad${meta.total === 1 ? '' : 's'} found`;
  grid.removeAttribute('aria-busy');
  grid.innerHTML = data.length ? data.map(cardHTML).join('') : emptyState(
    'No ads match your search',
    'Try removing a filter or searching a nearby district.',
    '<button class="btn btn-gold" type="button" id="clearAll">Clear all filters</button>');
  $$('.card', grid).forEach((c, i) => { c.style.setProperty('--d', `${i * 0.04}s`); c.classList.add('pop-in'); });

  const pages = meta.pages;
  $('#pager').innerHTML = pages < 2 ? '' :
    `<button type="button" data-p="${page - 1}" ${page === 1 ? 'disabled' : ''} aria-label="Previous page">${icon('arrowL')}</button>` +
    pageNumbers(page, pages).map(n => n === '…' ? '<span class="pager-gap">…</span>' : `<button type="button" data-p="${n}" class="${n === page ? 'active' : ''}">${n}</button>`).join('') +
    `<button type="button" data-p="${page + 1}" ${page === pages ? 'disabled' : ''} aria-label="Next page">${icon('arrowR')}</button>`;
}

/* 1 … 4 5 6 … 20 */
function pageNumbers(cur, total) {
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
  const set = new Set([1, total, cur - 1, cur, cur + 1].filter(n => n >= 1 && n <= total));
  const list = [...set].sort((a, b) => a - b);
  return list.flatMap((n, i) => (i && n - list[i - 1] > 1 ? ['…', n] : [n]));
}

/* ----- events ----- */
const desktop = () => window.matchMedia('(min-width:961px)').matches;
let typing;
form.addEventListener('change', e => {
  if (e.target.name === 'type') fillCats(form.type.value);
  if (e.target.name === 'q') return;
  page = 1;
  if (desktop()) render();
});
form.q.addEventListener('input', () => {
  clearTimeout(typing);
  typing = setTimeout(() => { page = 1; if (desktop()) render(); }, 350);
});
form.addEventListener('submit', e => { e.preventDefault(); page = 1; render(); closeSheet(); });
$('#applyFilters').addEventListener('click', () => { page = 1; render(true); closeSheet(); });
$('#resetFilters').addEventListener('click', () => setTimeout(() => { fillCats(''); page = 1; render(); }, 0));
$('#sortSelect').addEventListener('change', e => { sort = e.target.value; page = 1; render(); });

function clearAll() { form.reset(); fillCats(''); page = 1; render(); }
document.addEventListener('click', e => {
  if (e.target.closest('#clearAll, #clearAll2')) return clearAll();
  if (e.target.closest('#retry')) return render();
  const chip = e.target.closest('.chip-x');
  if (chip) {
    const k = chip.dataset.k;
    if (k === 'verified' || k === 'featured') form[k].checked = false;
    else if (k === 'type') { form.type.value = ''; fillCats(''); }
    else if (k === 'cat' || k === 'group') fCat.value = '';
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
    $('#results').classList.toggle('as-list', view === 'list');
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
