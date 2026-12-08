/* Home page */

/* categories */
function renderCatPanel(group, elId, totalId, label) {
  const list = CATEGORIES[group];
  const total = list.filter(c => !isTile(c)).reduce((s, c) => s + c.n, 0);
  $('#' + totalId).textContent = total;
  const items = list.map(catItemHTML);
  items.push(`<a href="/ads?type=${group}" class="cat-item all"><span class="cat-ico">${icon('grid')}</span>
    <span class="cat-txt"><b>View all ${label} →</b><small>${total} ads across Sri Lanka</small></span></a>`);
  $('#' + elId).innerHTML = items.join('');
}
renderCatPanel('property', 'propCats', 'propTotal', 'property');
renderCatPanel('vehicle', 'vehCats', 'vehTotal', 'vehicles');
$$('.cat-n').forEach(el => el.setAttribute('data-count', ''));

/* featured + latest */
$('#featuredGrid').innerHTML = (PAGE_DATA.featured || []).map(cardHTML).join('') || emptyState('No featured ads yet', 'Be the first to feature your property or vehicle.', '<a class="btn btn-gold" href="/post-ad">Post an ad</a>');
$('#latestGrid').innerHTML = (PAGE_DATA.latest || []).map(cardHTML).join('') || emptyState('No ads yet', 'New ads will appear here.');
$$('.filter-chips').forEach(bindChipFilter);

/* popular districts */
$('#popularDistricts').innerHTML = ['Colombo', 'Gampaha', 'Kandy', 'Galle', 'Kurunegala', 'Kalutara', 'Matara', 'Nuwara Eliya', 'Ratnapura', 'Anuradhapura']
  .map(d => `<a class="district" href="/ads?district=${encodeURIComponent(d)}">
    <small>${PROVINCE_OF[d]}</small><b>${d}</b>
    <div class="d-foot"><span>${districtCount(d)} ads</span><em>View →</em></div></a>`).join('');

/* packages, reviews, faq */
$('#pricingGrid').innerHTML = PLANS.map(p => planHTML(p)).join('');
$$('.plan-price b').forEach(el => el.setAttribute('data-count', ''));
$('#reviewGrid').innerHTML = REVIEWS.map(reviewHTML).join('');

/* how it works toggle */
$('#howSeg').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  $$('#howSeg button').forEach(x => x.classList.toggle('active', x === b));
  $$('.steps').forEach(s => { s.hidden = s.dataset.how !== b.dataset.how; });
});

/* hero search: tabs switch the category list */
DISTRICTS.forEach(d => $('#districtSelect').insertAdjacentHTML('beforeend', `<option value="${d}">${d}</option>`));
const catOptions = {
  property: [['', 'All Categories'], ...CATEGORIES.property.filter(c => !isTile(c)).map(c => [c.key, c.name])],
  vehicle: [['', 'All Vehicles'], ...CATEGORIES.vehicle.filter(c => !isTile(c)).map(c => [c.key, c.name])],
};
function setMode(m) {
  $('#typeInput').value = m;
  $('#catSelect').innerHTML = m === 'rent'
    ? '<option value="">All Rentals</option>' + rentalOptions()
    : catOptions[m].map(([v, t]) => `<option value="${v}">${t}</option>`).join('');
  const small = window.matchMedia('(max-width:760px)').matches;
  // example text follows the chosen tab (short versions on phones)
  const examples = {
    property: ['e.g. Land in Kandy, house in Galle', 'Search land, houses, towns…'],
    vehicle: ['e.g. Toyota Aqua, Honda Vezel', 'Search Toyota, Honda, bikes…'],
    rent: ['e.g. Annex in Colombo, van for hire', 'Search house or vehicle rentals…'],
  };
  $('#kw').placeholder = (examples[m] || examples.property)[small ? 1 : 0];
}
$$('.search-tabs button').forEach(b => b.addEventListener('click', () => {
  $$('.search-tabs button').forEach(x => x.classList.toggle('active', x === b));
  setMode(b.dataset.mode);
}));
setMode('property');
window.matchMedia('(max-width:760px)').addEventListener('change', () => setMode($('.search-tabs button.active').dataset.mode));

/* don't send empty fields in the search URL */
/* price boxes: digits only, shown with commas (7,500,000) */
const digitsOf = v => v.replace(/\D/g, '');
$$('[data-money]').forEach(inp => inp.addEventListener('input', () => {
  const d = digitsOf(inp.value).slice(0, 11);
  inp.value = d ? Number(d).toLocaleString('en-US') : '';
}));
$('.search-grid').addEventListener('submit', e => {
  const [minBox, maxBox] = $$('[data-money]', e.target);
  let lo = Number(digitsOf(minBox.value)) || 0;
  let hi = Number(digitsOf(maxBox.value)) || 0;
  if (lo && hi && lo > hi) { const t = lo; lo = hi; hi = t; } // typed the wrong way round
  minBox.value = lo ? String(lo) : '';
  maxBox.value = hi ? String(hi) : '';
  // rentals: "@vehicle" means all vehicle rentals
  const cat = $('#catSelect');
  if (cat.value.startsWith('@')) {
    e.target.insertAdjacentHTML('beforeend', `<input type="hidden" name="group" value="${cat.value.slice(1)}" data-tmp>`);
    cat.disabled = true;
    setTimeout(() => $$('[data-tmp]', e.target).forEach(x => x.remove()), 0);
  }
  $$('input, select', e.target).forEach(f => { if (!f.value) f.disabled = true; });
  setTimeout(() => $$('input, select', e.target).forEach(f => { f.disabled = false; }), 0);
});
