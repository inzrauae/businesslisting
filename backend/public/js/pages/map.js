/* Map search page */

let mType = '';
let mDistrict = DISTRICTS.includes(qs.get('district')) ? qs.get('district') : '';
DISTRICTS.forEach(d => $('#mapDistrict').insertAdjacentHTML('beforeend', `<option value="${d}">${d}</option>`));
$('#mapDistrict').value = mDistrict;

/* spread pins that share a district so they don't sit on top of each other */
function pinPos(l, i) {
  const [x, y] = MAP_POS[l.district] || [50, 50];
  const k = i % 6, ring = k === 0 ? 0 : 3.2;
  const a = (k / 6) * Math.PI * 2;
  return [x + Math.cos(a) * ring, y + Math.sin(a) * ring * 0.8];
}
const short = n => n >= 1e6 ? `${+(n / 1e6).toFixed(1)}M` : n >= 1e3 ? `${Math.round(n / 1e3)}K` : n;

function miniCard(l) {
  return `<a class="mini-card" href="${listingUrl(l)}" data-id="${l.id}">
    <img src="${esc(cardImg(l))}" alt="" loading="lazy">
    <div><small>${esc(l.town)}, ${esc(l.district)}</small><b>${esc(l.title)}</b><span class="price">${formatPrice(l.price)}${l.per ? ` <small>${l.per}</small>` : ''}</span></div>
  </a>`;
}

function render() {
  const list = (PAGE_DATA.listings || []).filter(l => (!mType || l.g === mType) && (!mDistrict || l.district === mDistrict));
  const seen = {};
  $('#mapPins').innerHTML = list.map(l => {
    const i = (seen[l.district] = (seen[l.district] ?? -1) + 1);
    const [x, y] = pinPos(l, i);
    return `<button class="mpin${(l.grp || l.g) === 'vehicle' ? ' car' : ''}" style="left:${x}%;top:${y}%" data-id="${l.id}" aria-label="${esc(l.title)}, ${formatPrice(l.price)}"><span>Rs. ${short(l.price)}${l.per ? ({ '/month': '/mo', '/week': '/wk', '/day': '/day' }[l.per] || '') : ''}</span></button>`;
  }).join('');
  $('#mapList').innerHTML = `<p class="count"><b>${list.length}</b> ad${list.length === 1 ? '' : 's'} on the map${mDistrict ? ` in ${mDistrict}` : ''}</p>` +
    (list.length ? list.map(miniCard).join('') : emptyState('No ads here yet', 'Try another district or category.'));
  $('#mapPop').hidden = true;
}

function focusAd(id, fromPin) {
  const l = findListing(id);
  $$('.mpin').forEach(p => p.classList.toggle('active', p.dataset.id === id));
  $$('.mini-card').forEach(c => c.classList.toggle('active', c.dataset.id === id));
  if (fromPin) {
    const pin = $(`.mpin[data-id="${id}"]`);
    const pop = $('#mapPop');
    pop.innerHTML = miniCard(l);
    pop.style.left = pin.style.left;
    pop.style.top = pin.style.top;
    pop.hidden = false;
    const card = $(`.mini-card[data-id="${id}"]`, $('#mapList'));
    if (card && window.matchMedia('(min-width:961px)').matches) card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
}

$('#mapPins').addEventListener('click', e => {
  const p = e.target.closest('.mpin'); if (p) focusAd(p.dataset.id, true);
});
$('#mapStage').addEventListener('click', e => {
  if (!e.target.closest('.mpin, .map-pop')) { $('#mapPop').hidden = true; $$('.mpin').forEach(p => p.classList.remove('active')); }
});
$('#mapList').addEventListener('mouseover', e => {
  const c = e.target.closest('.mini-card'); if (c) focusAd(c.dataset.id, false);
});
$('#mapChips').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  $$('#mapChips button').forEach(x => x.classList.toggle('active', x === b));
  mType = b.dataset.f; render();
});
$('#mapDistrict').addEventListener('change', e => { mDistrict = e.target.value; render(); });

render();
