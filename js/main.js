/* Trilink Holdings — homepage UI (sample data; replace with API later) */

const PHONE = '0777922772';
const U = id => `https://images.unsplash.com/${id}?auto=format&fit=crop&w=800&q=70`;

/* ---------- Categories (from business summary) ---------- */
/* gold line icons (24x24, stroke) */
const ICONS = {
  land: '<path d="M3 20h18"/><path d="M7 20v-6"/><circle cx="7" cy="10" r="4"/><path d="M14 20l3-8 4 8"/><path d="M3 17c3-1 6-1 9 0"/>',
  house: '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
  apartment: '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1"/><path d="M11 21v-3h2v3"/>',
  commercial: '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3"/><path d="M5 12v8h14v-8"/><path d="M10 20v-4h4v4"/>',
  key: '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9"/><path d="M17 6l3 3"/><path d="M14 9l2 2"/>',
  chart: '<path d="M3 20h18"/><path d="M5 16l5-5 4 3 6-7"/><path d="M15 7h5v5"/>',
  car: '<path d="M5 16H3v-4l2-5h14l2 5v4h-2"/><path d="M3 12h18"/><circle cx="7.5" cy="16.5" r="1.8"/><circle cx="16.5" cy="16.5" r="1.8"/><path d="M9.5 16.5h5"/>',
  suv: '<path d="M4 16H2v-5l3-5h11l4 5h2v5h-2"/><path d="M2 11h20"/><path d="M10 6v5"/><circle cx="7" cy="16.5" r="2"/><circle cx="17" cy="16.5" r="2"/><path d="M9 16.5h6"/>',
  van: '<path d="M4 17H2V6h13l5 5h2v6h-2"/><path d="M15 6v5h7"/><path d="M6 6v5M10 6v5"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M9 17h6"/>',
  bike: '<circle cx="5.5" cy="16" r="3.5"/><circle cx="18.5" cy="16" r="3.5"/><path d="M5.5 16l4-6h5l4 6"/><path d="M14 6h3l1.5 4"/><path d="M9.5 10L12 16h3"/>',
  tuk: '<path d="M4 17V8a4 4 0 0 1 4-4h6l4 6v7"/><path d="M4 11h14"/><path d="M11 4v7"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/><path d="M8 18h7"/>',
  truck: '<path d="M2 6h11v10H2z"/><path d="M13 9h4l4 4v3h-8"/><circle cx="6" cy="17.5" r="2"/><circle cx="17" cy="17.5" r="2"/>',
  more: '<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>',
  grid: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M17.5 14v7M14 17.5h7"/>',
};
const icon = k => `<svg viewBox="0 0 24 24">${ICONS[k]}</svg>`;

const propertyCats = [
  { ico: 'land', name: 'Lands', desc: 'Residential & agricultural', n: 124 },
  { ico: 'house', name: 'Houses', desc: 'Single & two-storey homes', n: 86 },
  { ico: 'apartment', name: 'Apartments', desc: 'Apartments & condominiums', n: 41 },
  { ico: 'commercial', name: 'Commercial', desc: 'Shops, offices & warehouses', n: 33 },
  { ico: 'key', name: 'Rentals', desc: 'Houses, rooms & annexes', n: 58 },
  { ico: 'chart', name: 'Other Real Estate', desc: 'Investment opportunities', n: 12 },
];
const vehicleCats = [
  { ico: 'car', name: 'Cars', desc: 'Sedans & hybrids', n: 142 },
  { ico: 'suv', name: 'SUVs & Crossovers', desc: 'Family & off-road SUVs', n: 64 },
  { ico: 'van', name: 'Vans', desc: 'Passenger & cargo vans', n: 38 },
  { ico: 'bike', name: 'Motorcycles', desc: 'Scooters & sports bikes', n: 97 },
  { ico: 'tuk', name: 'Three-wheelers', desc: 'Petrol & diesel', n: 45 },
  { ico: 'truck', name: 'Commercial Vehicles', desc: 'Lorries, trucks & tippers', n: 27 },
  { ico: 'more', name: 'Other Vehicles', desc: 'Tractors, buses & more', n: 9 },
];

/* ---------- Listings ---------- */
const listings = [
  { t: 'land', g: 'property', title: '20 Perches Residential Land Close to Kandy Town', loc: 'Peradeniya, Kandy', type: 'Land · For Sale', img: U('photo-1500382017468-9049fed747ef'), price: 'Rs. 7,500,000', specs: ['20 Perches', 'Clear deed'], photos: 5, pkg: 'feat' },
  { t: 'house', g: 'property', title: 'Modern Two-Storey House with Garden – Battaramulla', loc: 'Battaramulla, Colombo', type: 'House · For Sale', img: U('photo-1600596542815-ffad4c1539a9'), price: 'Rs. 68,000,000', specs: ['4 Bed', '3 Bath', '12 Perches'], photos: 10, pkg: 'prem' },
  { t: 'car', g: 'vehicle', title: 'Toyota Aqua G Grade 2017 – Excellent Condition', loc: 'Gampaha', type: 'Car · Hybrid', img: U('photo-1549317661-bd32c8ce0db2'), price: 'Rs. 6,950,000', specs: ['2017', '68,000 km', 'Auto'], photos: 5, pkg: 'feat' },
  { t: 'apartment', g: 'property', title: 'Luxury 3-Bedroom Apartment with Sea View', loc: 'Colombo 03', type: 'Apartment · For Sale', img: U('photo-1502672260266-1c1ef2d93688'), price: 'Rs. 95,000,000', specs: ['3 Bed', '2 Bath', '1,650 sqft'], photos: 10, pkg: 'prem' },
  { t: 'suv', g: 'vehicle', title: 'Mitsubishi Montero Sport 2019 – Full Option', loc: 'Kurunegala', type: 'SUV · Diesel', img: U('photo-1533473359331-0135ef1b58bf'), price: 'Rs. 24,500,000', specs: ['2019', '45,000 km', 'Auto'], photos: 3, pkg: 'feat' },
  { t: 'commercial', g: 'property', title: 'Three-Storey Commercial Building on Main Road', loc: 'Galle', type: 'Commercial · For Sale', img: U('photo-1486406146926-c627a92ad1ab'), price: 'Rs. 120,000,000', specs: ['6,200 sqft', '18 Perches'], photos: 5, pkg: 'feat' },
  { t: 'bike', g: 'vehicle', title: 'Honda CB Shine 2021 – Single Owner', loc: 'Matara', type: 'Motorcycle', img: U('photo-1558981403-c5f9899a28bc'), price: 'Rs. 585,000', specs: ['2021', '12,000 km'], photos: 3, pkg: 'feat' },
  { t: 'house', g: 'property', title: 'Brand New Single-Storey House in Quiet Area', loc: 'Kadawatha, Gampaha', type: 'House · For Sale', img: U('photo-1564013799919-ab600027ffc6'), price: 'Rs. 32,000,000', specs: ['3 Bed', '2 Bath', '10 Perches'], photos: 5, pkg: 'feat' },
  { t: 'car', g: 'vehicle', title: 'Honda Vezel RS 2018 – Sensing Package', loc: 'Colombo 05', type: 'Car · Hybrid', img: U('photo-1494976388531-d1058494cdd8'), price: 'Rs. 12,750,000', specs: ['2018', '52,000 km', 'Auto'], photos: 10, pkg: 'prem' },
];

const latest = [
  { t: 'land', g: 'property', title: 'Coconut Land 2 Acres – Ideal for Investment', loc: 'Kuliyapitiya, Kurunegala', type: 'Land · For Sale', img: U('photo-1500382017468-9049fed747ef'), price: 'Rs. 18,000,000', specs: ['2 Acres'], photos: 1, pkg: '' },
  { t: 'rent', g: 'rent', title: 'Furnished Upstairs House for Rent', loc: 'Nugegoda, Colombo', type: 'House · For Rent', img: U('photo-1580587771525-78b9dba3b914'), price: 'Rs. 95,000', per: '/month', specs: ['2 Bed', '1 Bath'], photos: 3, pkg: '' },
  { t: 'van', g: 'vehicle', title: 'Toyota KDH High Roof 2015 – Good Condition', loc: 'Negombo, Gampaha', type: 'Van · Diesel', img: U('photo-1559416523-140ddc3d238c'), price: 'Rs. 13,900,000', specs: ['2015', '160,000 km'], photos: 5, pkg: '' },
  { t: 'house', g: 'property', title: 'Colonial Style House with Large Garden', loc: 'Nuwara Eliya', type: 'House · For Sale', img: U('photo-1512917774080-9991f1c4c750'), price: 'Rs. 54,000,000', specs: ['5 Bed', '4 Bath', '40 Perches'], photos: 10, pkg: 'prem' },
  { t: 'car', g: 'vehicle', title: 'Suzuki Wagon R Stingray 2019', loc: 'Kalutara', type: 'Car · Petrol', img: U('photo-1503376780353-7e6692767b70'), price: 'Rs. 5,450,000', specs: ['2019', '38,000 km', 'Auto'], photos: 3, pkg: '' },
  { t: 'rent', g: 'rent', title: 'Office Space for Rent Near Town Centre', loc: 'Kandy', type: 'Commercial · For Rent', img: U('photo-1497366216548-37526070297c'), price: 'Rs. 150,000', per: '/month', specs: ['1,200 sqft', 'Parking'], photos: 5, pkg: '' },
];

const heart = '<svg viewBox="0 0 24 24"><path d="M12 21s-7.5-4.6-9.5-9.2C1.2 8.6 3.3 5 6.8 5c2 0 3.4 1.1 4.2 2.3h2C13.8 6.1 15.2 5 17.2 5c3.5 0 5.6 3.6 4.3 6.8C19.5 16.4 12 21 12 21z"/></svg>';
const fallbackIcon = { land: '🌳', house: '🏡', apartment: '🏢', commercial: '🏬', rent: '🔑', car: '🚗', suv: '🚙', bike: '🏍', van: '🚐' };

/* sample seller info (replace with real data from the backend) */
const SELLERS = [
  { name: 'Owner', ini: 'NP', verified: true },
  { name: 'Dealer · Lanka Motors', ini: 'LM', verified: true },
  { name: 'Owner', ini: 'SR', verified: true },
  { name: 'Agent', ini: 'KD', verified: false },
];
const AGO = ['2 hours ago', 'Today', 'Yesterday', '3 days ago', '5 hours ago', '1 day ago'];
const tick = '<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';

let cardIdx = 0;
function cardHTML(l) {
  const s = SELLERS[cardIdx % SELLERS.length];
  const ago = AGO[cardIdx++ % AGO.length];
  const sellerRow = `<div class="seller"><span class="avatar">${s.ini}</span><b>${s.name}</b>${s.verified ? `<span class="vbadge">${tick}Verified</span>` : ''}<span class="ago">${ago}</span></div>`;
  const tag = l.g === 'vehicle' ? 'Vehicle' : l.g === 'rent' ? 'Rent' : 'Property';
  const pkgTag = l.pkg === 'prem' ? '<span class="tag prem">Premium</span>' : l.pkg === 'feat' ? '<span class="tag feat">Featured</span>' : '';
  return `
  <article class="card" data-t="${l.t}" data-g="${l.g}">
    <div class="card-media">
      <span class="fallback">${fallbackIcon[l.t] || '📍'}</span>
      <img src="${l.img}" alt="${l.title}" loading="lazy" onerror="this.remove()">
      <div class="tags"><span class="tag">${tag}</span>${pkgTag}</div>
      <button class="wish" aria-label="Save to wishlist">${heart}</button>
      <span class="photos">📷 ${l.photos} Photo${l.photos > 1 ? 's' : ''}</span>
    </div>
    <div class="card-body">
      <div class="card-meta"><span class="loc">${l.loc}</span><span>${l.type}</span></div>
      <h3>${l.title}</h3>
      <div class="specs">${l.specs.map(s => `<span>${s}</span>`).join('')}</div>
      ${sellerRow}
    </div>
    <div class="card-foot">
      <div class="price">${l.price}${l.per ? ` <small>${l.per}</small>` : ''}</div>
      <div class="card-actions">
        <a href="https://wa.me/94${PHONE.slice(1)}" target="_blank" rel="noopener">WhatsApp</a>
        <a href="tel:${PHONE}" class="call">Call</a>
      </div>
    </div>
  </article>`;
}

function catHTML(c) {
  return `<a href="#" class="cat-item">
    <span class="cat-ico">${icon(c.ico)}</span>
    <span class="cat-txt"><b>${c.name}</b><small>${c.desc}</small></span>
    <span class="cat-n">${c.n}</span></a>`;
}
function renderCats(list, elId, totalId, label) {
  const total = list.reduce((s, c) => s + c.n, 0);
  document.getElementById(totalId).textContent = total;
  // pad to an even count so both columns end level
  const items = list.map(catHTML);
  items.push(`<a href="#" class="cat-item all"><span class="cat-ico">${icon('grid')}</span>
    <span class="cat-txt"><b>View all ${label} →</b><small>${total} ads across Sri Lanka</small></span></a>`);
  if (items.length % 2) items.splice(items.length - 1, 0, '');
  document.getElementById(elId).innerHTML = items.join('');
}

/* ---------- Districts ---------- */
const provinces = {
  'Western': ['Colombo', 'Gampaha', 'Kalutara'],
  'Central': ['Kandy', 'Matale', 'Nuwara Eliya'],
  'Southern': ['Galle', 'Matara', 'Hambantota'],
  'Northern': ['Jaffna', 'Kilinochchi', 'Mannar', 'Vavuniya', 'Mullaitivu'],
  'Eastern': ['Batticaloa', 'Ampara', 'Trincomalee'],
  'North Western': ['Kurunegala', 'Puttalam'],
  'North Central': ['Anuradhapura', 'Polonnaruwa'],
  'Uva': ['Badulla', 'Monaragala'],
  'Sabaragamuwa': ['Ratnapura', 'Kegalle'],
};
const towns = {
  Colombo: ['Colombo 03', 'Colombo 05', 'Dehiwala', 'Nugegoda', 'Maharagama', 'Battaramulla', 'Kottawa', 'Homagama', 'Moratuwa', 'Kaduwela', 'Malabe', 'Piliyandala'],
  Gampaha: ['Negombo', 'Kadawatha', 'Ja-Ela', 'Wattala', 'Kiribathgoda', 'Gampaha'],
  Kandy: ['Kandy Town', 'Peradeniya', 'Katugastota', 'Gampola', 'Digana', 'Kundasale'],
  Galle: ['Galle Fort', 'Hikkaduwa', 'Unawatuna', 'Ambalangoda', 'Karapitiya', 'Baddegama'],
};
const counts = d => (d.length * 7 + d.charCodeAt(0)) % 40 + 4; // demo counts

const districtSelect = document.getElementById('districtSelect');
Object.values(provinces).flat().sort().forEach(d => districtSelect.insertAdjacentHTML('beforeend', `<option>${d}</option>`));

const provinceBar = document.getElementById('provinceBar');
const districtGrid = document.getElementById('districtGrid');
let activeProvince = 'All';
let activeDistrict = 'Colombo';

function renderProvinces() {
  const all = Object.values(provinces).flat().length;
  provinceBar.innerHTML = `<button data-p="All" class="${activeProvince === 'All' ? 'active' : ''}">All Provinces (${all})</button>` +
    Object.entries(provinces).map(([p, ds]) => `<button data-p="${p}" class="${activeProvince === p ? 'active' : ''}">${p} (${ds.length})</button>`).join('');
}
function renderDistricts() {
  const list = Object.entries(provinces).filter(([p]) => activeProvince === 'All' || p === activeProvince);
  districtGrid.innerHTML = list.flatMap(([p, ds]) => ds.map(d => `
    <button class="district ${d === activeDistrict ? 'active' : ''}" data-d="${d}" data-p="${p}">
      <small>${p}</small><b>${d}</b>
      <div class="d-foot"><span>${counts(d)} ads</span><em>View →</em></div>
    </button>`)).join('');
}
function renderPanel(p) {
  const d = activeDistrict;
  document.getElementById('dpProvince').textContent = `${p} Province`;
  document.getElementById('dpName').textContent = `${d} District`;
  document.getElementById('dpDesc').textContent = `Lands, houses, apartments and vehicles listed for sale and rent in ${d}`;
  document.getElementById('dpProp').textContent = `Properties in ${d}`;
  document.getElementById('dpVeh').textContent = `Vehicles in ${d}`;
  const t = towns[d] || [`${d} Town`, `${d} North`, `${d} South`, `Near ${d}`];
  document.getElementById('townGrid').innerHTML = t.map(x => `<a href="#" class="town">${x}<span>View listings</span></a>`).join('');
}
provinceBar.addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  activeProvince = b.dataset.p; renderProvinces(); renderDistricts();
});
districtGrid.addEventListener('click', e => {
  const b = e.target.closest('.district'); if (!b) return;
  activeDistrict = b.dataset.d; renderDistricts(); renderPanel(b.dataset.p);
  document.getElementById('districtPanel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
});

/* ---------- Packages (from business summary) ---------- */
const plans = [
  {
    key: 'free', name: 'Free', price: 'Rs. 0', days: 3, photos: 1, ribbon: 'Start here',
    desc: 'Try the platform and list your ad at no cost.',
    seller: ['3-day website listing', '1 photo upload'],
    buyer: ['Interactive property & vehicle map'],
    both: ['Contact options'],
    btn: ['Post free ad', 'btn-outline'],
  },
  {
    key: 'basic', name: 'Basic', price: 'Rs. 1,000', days: 30, photos: 3,
    desc: 'A longer listing with featured placement and social sharing.',
    seller: ['30-day website listing', '3 photo uploads', 'Featured listings', 'Share on social media'],
    buyer: ['Interactive property & vehicle map', 'Buyer wishlist'],
    both: ['Contact options'],
    btn: ['Choose Basic', 'btn-dark'],
  },
  {
    key: 'standard', name: 'Standard', price: 'Rs. 1,500', days: 60, photos: 5, ribbon: 'Most popular', cls: 'plan-popular',
    desc: 'Adds inquiry management and price drop alerts for buyers.',
    seller: ['60-day website listing', '5 photo uploads', 'Featured listings', 'Share on social media', 'Buyer inquiry management'],
    buyer: ['Interactive property & vehicle map', 'Buyer wishlist', 'Price drop alerts'],
    both: ['Contact options'],
    btn: ['Choose Standard', 'btn-gold'],
  },
  {
    key: 'premium', name: 'Premium', price: 'Rs. 2,000', days: 90, photos: 10, ribbon: 'Maximum exposure', cls: 'premium',
    desc: 'Our most complete package. We create your ad and post it on Facebook.',
    seller: ['90-day website listing', '10 photo uploads', 'Professional advertisement', 'Publish on our Facebook page', 'Featured listings', 'Share on social media', 'Buyer inquiry management'],
    buyer: ['Interactive property & vehicle map', 'Buyer wishlist', 'Price drop alerts', 'Smart buyer alerts'],
    both: ['Contact options', 'Offer & negotiation system'],
    btn: ['Choose Premium', 'btn-gold'],
  },
];

document.getElementById('pricingGrid').innerHTML = plans.map(p => `
  <div class="plan ${p.cls || ''}">
    ${p.ribbon ? `<span class="ribbon">${p.ribbon}</span>` : ''}
    <div class="plan-name">${p.name}</div>
    <div class="plan-price"><b>${p.price}</b><span class="per">/ ad</span></div>
    <span class="plan-dur">${p.days} days · ${p.photos} photo${p.photos > 1 ? 's' : ''}</span>
    <p class="plan-desc">${p.desc}</p>
    <hr>
    <div class="feat-group"><h6>Seller</h6><ul class="feat-list">${p.seller.map(f => `<li>${f}</li>`).join('')}</ul></div>
    <div class="feat-group"><h6>Buyer</h6><ul class="feat-list">${p.buyer.map(f => `<li>${f}</li>`).join('')}</ul></div>
    <div class="feat-group"><h6>Buyer &amp; Seller</h6><ul class="feat-list">${p.both.map(f => `<li>${f}</li>`).join('')}</ul></div>
    <div class="plan-cta"><a href="https://wa.me/94${PHONE.slice(1)}?text=${encodeURIComponent('Hi Trilink, I want the ' + p.name + ' package')}" target="_blank" rel="noopener" class="btn ${p.btn[1]}">${p.btn[0]}</a></div>
  </div>`).join('');

/* comparison table */
const rows = [
  ['Seller'],
  ['Website listing duration', '3 days', '30 days', '60 days', '90 days'],
  ['Photo uploads', '1', '3', '5', '10'],
  ['Featured listings', 0, 1, 1, 1],
  ['Share on social media', 0, 1, 1, 1],
  ['Buyer inquiry management', 0, 0, 1, 1],
  ['Professional advertisement', 0, 0, 0, 1],
  ['Publish on Facebook page', 0, 0, 0, 1],
  ['Buyer'],
  ['Interactive property & vehicle map', 1, 1, 1, 1],
  ['Buyer wishlist', 0, 1, 1, 1],
  ['Price drop alerts', 0, 0, 1, 1],
  ['Smart buyer alerts', 0, 0, 0, 1],
  ['Buyer & Seller'],
  ['Contact options', 1, 1, 1, 1],
  ['Offer & negotiation system', 0, 0, 0, 1],
];
const cell = (v, i) => {
  const hl = i === 2 ? ' class="hl"' : '';
  if (v === 1) return `<td${hl}><span class="yes">✓</span></td>`;
  if (v === 0) return `<td${hl}><span class="no">—</span></td>`;
  return `<td${hl}><b>${v}</b></td>`;
};
document.getElementById('compareTable').innerHTML =
  `<thead><tr><th>Feature</th>${plans.map((p, i) => `<th${i === 2 ? ' class="hl"' : ''}>${p.name}<small>${p.price}</small></th>`).join('')}</tr></thead>
   <tbody>${rows.map(r => r.length === 1
    ? `<tr class="grp"><td colspan="5">${r[0]}</td></tr>`
    : `<tr><td>${r[0]}</td>${r.slice(1).map(cell).join('')}</tr>`).join('')}</tbody>`;

/* ---------- FAQ ---------- */
const faqs = [
  ['Is it really free to post an ad?', 'Yes. The Free package lets you publish a property or vehicle ad with 1 photo for 3 days at no cost. Upgrade anytime for longer listings and more photos.'],
  ['What can I advertise on Trilink Holdings?', 'Lands, houses, apartments, commercial and rental properties, plus cars, SUVs, vans, motorcycles, three-wheelers, commercial vehicles and other motor vehicles.'],
  ['What is a featured listing?', 'Featured ads (Basic, Standard & Premium) appear in highlighted spots on the homepage and in search results, so more buyers see them.'],
  ['What does "Professional advertisement" mean?', 'On the Premium package our team writes and designs your ad for you, then publishes it on the Trilink Holdings Facebook page.'],
  ['How do price drop and smart buyer alerts work?', 'Buyers who save an ad are notified when its price drops (Standard & Premium). Smart alerts (Premium) send buyers new ads that match their saved searches.'],
  ['How do buyers contact sellers?', 'Every ad has contact options, so buyers can call or WhatsApp the seller directly. Premium ads also let buyers send offers and negotiate.'],
  ['How do I pay for a package?', 'Choose a package and contact us on 0777 922 772 (call or WhatsApp). We will activate your package once payment is confirmed.'],
  ['Do you charge commission on sales?', 'No. You pay only for the advertising package. Any deal is made directly between the buyer and the seller.'],
];
document.getElementById('faqGrid').innerHTML = faqs.map(([q, a], i) =>
  `<details class="faq"${i === 0 ? ' open' : ''}><summary>${q}</summary><p>${a}</p></details>`).join('');

/* ---------- Render listings + filters ---------- */
renderCats(propertyCats, 'propCats', 'propTotal', 'property');
renderCats(vehicleCats, 'vehCats', 'vehTotal', 'vehicles');
document.getElementById('featuredGrid').innerHTML = listings.map(cardHTML).join('');
document.getElementById('latestGrid').innerHTML = latest.map(cardHTML).join('');

document.querySelectorAll('.filter-chips').forEach(bar => {
  bar.addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    bar.querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
    const f = b.dataset.f;
    let i = 0;
    document.querySelectorAll(`#${bar.dataset.target} .card`).forEach(c => {
      const show = f === 'all' || c.dataset.t === f || c.dataset.g === f;
      c.style.display = show ? '' : 'none';
      if (show) { c.style.setProperty('--d', `${(i++) * 0.06}s`); replay(c, 'pop-in'); }
    });
  });
});

/* restart a CSS animation class on an element */
function replay(el, cls) {
  el.classList.remove(cls);
  void el.offsetWidth; // force reflow so the animation runs again
  el.classList.add(cls);
}

/* wishlist */
let wish = 0;
document.addEventListener('click', e => {
  const w = e.target.closest('.wish'); if (!w) return;
  w.classList.toggle('on');
  replay(w, 'beat');
  wish += w.classList.contains('on') ? 1 : -1;
  const badge = document.getElementById('wishCount');
  badge.textContent = wish;
  replay(badge, 'bump');
});

/* hero search tabs -> category list */
const catSelect = document.getElementById('catSelect');
const catOptions = {
  property: ['All Categories', 'Lands', 'Houses', 'Apartments', 'Commercial', 'Other Real Estate'],
  vehicle: ['All Vehicles', 'Cars', 'SUVs & Crossovers', 'Vans', 'Motorcycles', 'Three-wheelers', 'Commercial Vehicles', 'Other'],
  rent: ['All Rentals', 'Houses', 'Apartments', 'Rooms & Annexes', 'Commercial Space'],
};
function setMode(m) {
  catSelect.innerHTML = catOptions[m].map(o => `<option>${o}</option>`).join('');
  const small = window.matchMedia('(max-width:760px)').matches;
  document.getElementById('kw').placeholder = m === 'vehicle'
    ? (small ? 'Search Toyota, Honda, bikes…' : 'e.g. Toyota Aqua, Honda Vezel')
    : (small ? (m === 'rent' ? 'Search rentals by town…' : 'Search land, houses, towns…') : 'e.g. Land in Kandy, House in Gampaha');
}
document.querySelectorAll('.search-tabs button').forEach(b => b.addEventListener('click', () => {
  document.querySelectorAll('.search-tabs button').forEach(x => x.classList.toggle('active', x === b));
  setMode(b.dataset.mode);
}));
setMode('property');
window.matchMedia('(max-width:760px)').addEventListener('change', () => setMode(document.querySelector('.search-tabs button.active').dataset.mode));

/* nav "Vehicles" jumps to vehicle filter */
document.querySelector('[data-jump="vehicle"]').addEventListener('click', () => {
  document.querySelector('#featured .filter-chips [data-f="car"]').click();
});

/* ---------- Drawer menu (hamburger + Account tab) ---------- */
const nav = document.getElementById('mainNav');
const backdrop = document.getElementById('navBackdrop');
function setDrawer(open) {
  nav.classList.toggle('open', open);
  backdrop.classList.toggle('open', open);
  document.body.classList.toggle('drawer-open', open);
}
document.getElementById('menuToggle').addEventListener('click', () => setDrawer(!nav.classList.contains('open')));
document.getElementById('tabMenu').addEventListener('click', () => setDrawer(true));
document.getElementById('drawerClose').addEventListener('click', () => setDrawer(false));
backdrop.addEventListener('click', () => setDrawer(false));
nav.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setDrawer(false)));
document.addEventListener('keydown', e => { if (e.key === 'Escape') setDrawer(false); });

/* ---------- App tab bar ---------- */
const tabs = [...document.querySelectorAll('.tabbar .tab[data-sec]')];
document.querySelector('.tab[data-sec="top"]').addEventListener('click', e => {
  e.preventDefault();
  window.scrollTo({ top: 0, behavior: 'smooth' });
});
// highlight the tab for the section currently on screen
const tabSections = { 'hero-search': 'hero-search', packages: 'packages' };
function updateTabs() {
  let current = 'top';
  const probe = window.innerHeight * 0.4;
  Object.keys(tabSections).forEach(id => {
    const r = document.getElementById(id).getBoundingClientRect();
    if (r.top < probe && r.bottom > probe) current = tabSections[id];
  });
  if (window.scrollY < 120) current = 'top';
  tabs.forEach(t => t.classList.toggle('active', t.dataset.sec === current));
}
window.addEventListener('scroll', updateTabs, { passive: true });
// keep the Saved tab badge in sync with the header wishlist count
new MutationObserver(() => {
  const n = document.getElementById('wishCount').textContent;
  const tb = document.getElementById('tabWish');
  tb.textContent = n; tb.hidden = n === '0';
}).observe(document.getElementById('wishCount'), { childList: true });

/* ---------- Districts: show 8 on phones, expand on tap ---------- */
const moreBtn = document.getElementById('moreDistricts');
moreBtn.addEventListener('click', () => {
  const collapsed = districtGrid.classList.toggle('collapsed');
  moreBtn.textContent = collapsed ? 'Show all 25 districts' : 'Show fewer districts';
});
provinceBar.addEventListener('click', () => {
  const all = activeProvince === 'All';
  moreBtn.hidden = !all;
  districtGrid.classList.toggle('collapsed', all && moreBtn.textContent.startsWith('Show all'));
});

/* ---------- How it works: sell / buy toggle ---------- */
document.getElementById('howSeg').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  document.querySelectorAll('#howSeg button').forEach(x => x.classList.toggle('active', x === b));
  document.querySelectorAll('.steps').forEach(s => { s.hidden = s.dataset.how !== b.dataset.how; });
});

/* ---------- Reviews (SAMPLE — replace with real customer reviews before launch) ---------- */
const reviews = [
  { text: 'I posted my land on the Standard package and got serious calls within the first week. The inquiry list made it easy to follow up.', name: 'Nimal P.', where: 'Sold land · Kurunegala', ini: 'NP' },
  { text: 'The Premium package was worth it. Their team designed the ad and shared it on Facebook. I sold my car in 12 days.', name: 'Shanika R.', where: 'Sold a car · Gampaha', ini: 'SR' },
  { text: 'The price drop alert told me when a house I liked became cheaper. I called the owner directly and we agreed on a price.', name: 'Kasun D.', where: 'Bought a house · Kandy', ini: 'KD' },
];
document.getElementById('reviewGrid').innerHTML = reviews.map(r => `
  <figure class="review">
    <span class="stars">★★★★★</span>
    <p>${r.text}</p>
    <figcaption class="review-who"><span class="avatar">${r.ini}</span><div><b>${r.name}</b><small>${r.where}</small></div><span class="vbadge">${tick}Verified</span></figcaption>
  </figure>`).join('');

renderProvinces(); renderDistricts(); renderPanel('Western');
document.getElementById('yr').textContent = new Date().getFullYear();

/* =====================================================
   ANIMATIONS
   ===================================================== */
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* header state on scroll */
const header = document.querySelector('.site-header');
const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 40);
window.addEventListener('scroll', onScroll, { passive: true });
onScroll();

/* replay district / town animations when the user changes province or district */
provinceBar.addEventListener('click', () => {
  districtGrid.querySelectorAll('.district').forEach((d, i) => d.style.setProperty('--d', `${i * 0.025}s`));
  replay(districtGrid, 'swap');
});
districtGrid.addEventListener('click', () => {
  const tg = document.getElementById('townGrid');
  tg.querySelectorAll('.town').forEach((t, i) => t.style.setProperty('--d', `${i * 0.04}s`));
  replay(tg, 'swap');
});

/* count-up numbers: keeps any "Rs. " prefix and thousands separators */
function countUp(el) {
  const raw = el.textContent.trim();
  const m = raw.match(/^(\D*?)([\d,]+)(.*)$/);
  if (!m || el.dataset.counted) return;
  el.dataset.counted = '1';
  const [, pre, num, post] = m;
  const target = parseInt(num.replace(/,/g, ''), 10);
  if (!target) return;
  const dur = Math.min(1600, 600 + target / 50);
  const t0 = performance.now();
  const step = now => {
    const p = Math.min(1, (now - t0) / dur);
    const eased = 1 - Math.pow(1 - p, 3);
    el.textContent = pre + Math.round(target * eased).toLocaleString('en-US') + post;
    if (p < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}

if (!reduceMotion && 'IntersectionObserver' in window) {
  document.documentElement.classList.add('anim');

  /* tag elements to reveal; `stagger` spaces out siblings */
  const tag = (sel, { cls = '', stagger = 0, mod = 0 } = {}) =>
    document.querySelectorAll(sel).forEach((el, i) => {
      el.classList.add('reveal');
      if (cls) el.classList.add(cls);
      if (stagger) el.style.setProperty('--d', `${(mod ? i % mod : i) * stagger}s`);
    });

  tag('.section-head');
  tag('.cat-panel:first-child', { cls: 'from-left' });
  tag('.cat-panel:last-child', { cls: 'from-right' });
  tag('.listing-grid .card', { stagger: 0.1, mod: 3 });
  tag('.section-foot');
  tag('.province-bar');
  tag('.district-grid');
  tag('.district-panel', { cls: 'zoom' });
  tag('.map-copy', { cls: 'from-left' });
  tag('.map-visual', { cls: 'zoom' });
  tag('.tool-list li', { stagger: 0.08 });
  tag('.plan', { stagger: 0.12 });
  tag('.compare');
  tag('.why', { stagger: 0.08, mod: 3 });
  tag('.trust-item', { stagger: 0.1 });
  tag('.seg');
  tag('.review', { stagger: 0.12 });
  tag('.safety-copy', { cls: 'from-left' });
  tag('.tips li', { stagger: 0.08 });
  tag('.faq', { stagger: 0.06, mod: 2 });
  tag('.cta-inner > *', { stagger: 0.15 });
  tag('.footer-grid > *', { stagger: 0.1 });

  const io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      const el = en.target;
      el.classList.add('in');
      // once revealed, drop the reveal classes so hover transforms work again
      const done = e => { if (e.target !== el) return; el.classList.remove('reveal', 'from-left', 'from-right', 'zoom'); el.removeEventListener('transitionend', done); };
      el.addEventListener('transitionend', done);
      el.querySelectorAll('[data-count]').forEach(countUp);
      if (el.matches("[data-count]")) countUp(el);
      io.unobserve(el);
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

  document.querySelectorAll('.reveal').forEach(el => io.observe(el));

  /* numbers that count up when seen */
  const counters = document.querySelectorAll('.hero-stats b, #propTotal, #vehTotal, .cat-n, .plan-price b');
  counters.forEach(el => el.setAttribute('data-count', ''));
  const cio = new IntersectionObserver(entries => entries.forEach(en => {
    if (en.isIntersecting) { countUp(en.target); cio.unobserve(en.target); }
  }), { threshold: 0.5 });
  counters.forEach(el => cio.observe(el));
}
