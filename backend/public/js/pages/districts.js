/* Districts page */

const provinceBar = $('#provinceBar');
const districtGrid = $('#districtGrid');
const moreBtn = $('#moreDistricts');
let activeProvince = 'All';
let activeDistrict = DISTRICTS.includes(qs.get('d')) ? qs.get('d') : 'Colombo';

function renderProvinces() {
  provinceBar.innerHTML = `<button data-p="All" class="${activeProvince === 'All' ? 'active' : ''}">All Provinces (${DISTRICTS.length})</button>` +
    Object.entries(PROVINCES).map(([p, ds]) => `<button data-p="${p}" class="${activeProvince === p ? 'active' : ''}">${p} (${ds.length})</button>`).join('');
}
function renderDistricts() {
  const list = Object.entries(PROVINCES).filter(([p]) => activeProvince === 'All' || p === activeProvince);
  districtGrid.innerHTML = list.flatMap(([p, ds]) => ds.map(d => `
    <button class="district ${d === activeDistrict ? 'active' : ''}" data-d="${d}" data-p="${p}">
      <small>${p}</small><b>${d}</b>
      <div class="d-foot"><span>${districtCount(d)} ads</span><em>View →</em></div>
    </button>`)).join('');
}
function renderPanel() {
  const d = activeDistrict, p = PROVINCE_OF[d];
  $('#dpProvince').textContent = `${p} Province`;
  $('#dpName').textContent = `${d} District`;
  $('#dpDesc').textContent = `Lands, houses, apartments and vehicles listed for sale and rent in ${d}`;
  $('#dpProp').textContent = `Properties in ${d}`;
  $('#dpProp').href = `/ads?type=property&district=${encodeURIComponent(d)}`;
  $('#dpVeh').textContent = `Vehicles in ${d}`;
  $('#dpVeh').href = `/ads?type=vehicle&district=${encodeURIComponent(d)}`;
  const t = TOWNS[d] || [`${d} Town`, `${d} North`, `${d} South`, `Near ${d}`];
  $('#townGrid').innerHTML = t.map(x => `<a href="/ads?district=${encodeURIComponent(d)}&q=${encodeURIComponent(x.replace(/ Town$/, ''))}" class="town">${x}<span>View listings</span></a>`).join('');

  /* ads in this district (falls back to province, then everything) */
  $('#dAdsTitle').textContent = `Latest ads in ${d}`;
  $('#dAdsMore').href = `/ads?district=${encodeURIComponent(d)}`;
  const grid = $('#districtAds');
  grid.innerHTML = '<div class="loading-row"><span></span><span></span><span></span></div>';
  const want = d;
  api(`/api/listings?district=${encodeURIComponent(d)}&sort=new&per_page=6`).then(async res => {
    if (want !== activeDistrict) return;
    let ads = res.data;
    if (!ads.length) {
      ads = (await api('/api/listings?sort=new&per_page=6')).data;
      $('#dAdsTitle').textContent = `No ads in ${d} yet · latest across Sri Lanka`;
    }
    grid.innerHTML = ads.map(cardHTML).join('') || emptyState('No ads yet', 'Be the first to post an ad here.', '<a class="btn btn-gold" href="/post-ad">Post an ad</a>');
  }).catch(() => { grid.innerHTML = emptyState('Could not load ads', 'Please check your connection and try again.'); });
  history.replaceState(null, '', `/districts?d=${encodeURIComponent(d)}`);
}

provinceBar.addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  activeProvince = b.dataset.p;
  renderProvinces(); renderDistricts();
  const all = activeProvince === 'All';
  moreBtn.hidden = !all;
  districtGrid.classList.toggle('collapsed', all && moreBtn.textContent.startsWith('Show all'));
  $$('.district', districtGrid).forEach((x, i) => x.style.setProperty('--d', `${i * 0.025}s`));
  replay(districtGrid, 'swap');
});
districtGrid.addEventListener('click', e => {
  const b = e.target.closest('.district'); if (!b) return;
  activeDistrict = b.dataset.d;
  renderDistricts(); renderPanel();
  $$('.town', $('#townGrid')).forEach((t, i) => t.style.setProperty('--d', `${i * 0.04}s`));
  replay($('#townGrid'), 'swap');
  $('#districtPanel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
});
moreBtn.addEventListener('click', () => {
  const collapsed = districtGrid.classList.toggle('collapsed');
  moreBtn.textContent = collapsed ? 'Show all 25 districts' : 'Show fewer districts';
});

renderProvinces(); renderDistricts(); renderPanel();
