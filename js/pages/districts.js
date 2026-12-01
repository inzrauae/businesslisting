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
  $('#dpProp').href = `listings.html?type=property&district=${encodeURIComponent(d)}`;
  $('#dpVeh').textContent = `Vehicles in ${d}`;
  $('#dpVeh').href = `listings.html?type=vehicle&district=${encodeURIComponent(d)}`;
  const t = TOWNS[d] || [`${d} Town`, `${d} North`, `${d} South`, `Near ${d}`];
  $('#townGrid').innerHTML = t.map(x => `<a href="listings.html?district=${encodeURIComponent(d)}&q=${encodeURIComponent(x.replace(/ Town$/, ''))}" class="town">${x}<span>View listings</span></a>`).join('');

  /* ads in this district (falls back to province, then everything) */
  let ads = LISTINGS.filter(l => l.district === d);
  let label = `Latest ads in ${d}`;
  if (!ads.length) { ads = LISTINGS.filter(l => PROVINCE_OF[l.district] === p); label = `Ads near ${d} (${p} Province)`; }
  if (!ads.length) { ads = LISTINGS.slice(0, 6); label = 'Latest ads across Sri Lanka'; }
  $('#dAdsTitle').textContent = label;
  $('#dAdsMore').href = `listings.html?district=${encodeURIComponent(d)}`;
  $('#districtAds').innerHTML = ads.slice(0, 6).map(cardHTML).join('');
  history.replaceState(null, '', `districts.html?d=${encodeURIComponent(d)}`);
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
