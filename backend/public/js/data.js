/* =====================================================
   Trilink Holdings — site data
   Live data (categories, districts, packages, settings, ads) comes from the server as window.BOOT.
   ===================================================== */

const BOOT = window.BOOT || {};
const SET = BOOT.settings || {};
const PHONE = SET.phone || '0777922772';
const PHONE_DISPLAY = PHONE.replace(/^(\d{4})(\d{3})(\d{3})$/, '$1 $2 $3');
const WA_NUMBER = SET.whatsapp || '94' + PHONE.slice(1);
const WA = (text = '', number = WA_NUMBER) => `https://wa.me/${number}${text ? `?text=${encodeURIComponent(text)}` : ''}`;
const intlPhone = p => '94' + String(p || '').replace(/\D/g, '').replace(/^94/, '').replace(/^0/, '');

/* ---------- Line icons (24x24, stroke) ---------- */
const ICONS = {
  land: '<path d="M3 20h18"/><path d="M7 20v-6"/><circle cx="7" cy="10" r="4"/><path d="M14 20l3-8 4 8"/><path d="M3 17c3-1 6-1 9 0"/>',
  house: '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
  apartment: '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1"/><path d="M11 21v-3h2v3"/>',
  commercial: '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3"/><path d="M5 12v8h14v-8"/><path d="M10 20v-4h4v4"/>',
  vrent: '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9"/><path d="M17 6l3 3"/><path d="M14 9l2 2"/>',
  rent: '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9"/><path d="M17 6l3 3"/><path d="M14 9l2 2"/>',
  chart: '<path d="M3 20h18"/><path d="M5 16l5-5 4 3 6-7"/><path d="M15 7h5v5"/>',
  car: '<path d="M5 16H3v-4l2-5h14l2 5v4h-2"/><path d="M3 12h18"/><circle cx="7.5" cy="16.5" r="1.8"/><circle cx="16.5" cy="16.5" r="1.8"/><path d="M9.5 16.5h5"/>',
  suv: '<path d="M4 16H2v-5l3-5h11l4 5h2v5h-2"/><path d="M2 11h20"/><path d="M10 6v5"/><circle cx="7" cy="16.5" r="2"/><circle cx="17" cy="16.5" r="2"/><path d="M9 16.5h6"/>',
  van: '<path d="M4 17H2V6h13l5 5h2v6h-2"/><path d="M15 6v5h7"/><path d="M6 6v5M10 6v5"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M9 17h6"/>',
  bike: '<circle cx="5.5" cy="16" r="3.5"/><circle cx="18.5" cy="16" r="3.5"/><path d="M5.5 16l4-6h5l4 6"/><path d="M14 6h3l1.5 4"/><path d="M9.5 10L12 16h3"/>',
  tuk: '<path d="M4 17V8a4 4 0 0 1 4-4h6l4 6v7"/><path d="M4 11h14"/><path d="M11 4v7"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/><path d="M8 18h7"/>',
  truck: '<path d="M2 6h11v10H2z"/><path d="M13 9h4l4 4v3h-8"/><circle cx="6" cy="17.5" r="2"/><circle cx="17" cy="17.5" r="2"/>',
  more: '<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>',
  grid: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M17.5 14v7M14 17.5h7"/>',
  heart: '<path d="M12 21s-7.5-4.6-9.5-9.2C1.2 8.6 3.3 5 6.8 5c2 0 3.4 1.1 4.2 2.3h2C13.8 6.1 15.2 5 17.2 5c3.5 0 5.6 3.6 4.3 6.8C19.5 16.4 12 21 12 21z"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
  bell: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
  home: '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
  phone: '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
  chat: '<path d="M4 20l1.3-4A8 8 0 1 1 8 19z"/>',
  shield: '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6l8-3z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
  doc: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
  coin: '<circle cx="12" cy="12" r="9"/><path d="M15 9.5c-.5-1-1.6-1.5-3-1.5-1.7 0-3 .9-3 2.2 0 3 6 1.6 6 4.6 0 1.3-1.3 2.2-3 2.2-1.4 0-2.6-.6-3-1.6M12 6.5V8M12 16v1.5"/>',
  pin: '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
  clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  camera: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
  share: '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/>',
  flag: '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
  filter: '<path d="M4 5h16M7 12h10M10 19h4"/>',
  list: '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
  tag: '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
  mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
  check: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
  x: '<path d="M6 6l12 12M18 6L6 18"/>',
  arrowL: '<path d="M15 5l-7 7 7 7"/>',
  arrowR: '<path d="M9 5l7 7-7 7"/>',
  upload: '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/>',
  map: '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>',
  info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>',
  star: '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
};
const icon = (k, cls = '') => `<svg viewBox="0 0 24 24"${cls ? ` class="${cls}"` : ''} aria-hidden="true">${ICONS[k] || ''}</svg>`;

/* ---------- Categories, districts, packages (from the server) ---------- */
const CATEGORIES = BOOT.categories || { property: [], vehicle: [] };
const isTile = c => c.key === 'rent' || c.key === 'vrent'; // rental tiles are not real categories
const RENT_NAME = { property: 'Property Rentals', vehicle: 'Vehicle Rentals' };
/* rentals: "@property" / "@vehicle" pick a whole group, other values are categories */
const rentalOptions = () => ['property', 'vehicle'].map(g =>
  `<optgroup label="${RENT_NAME[g]}"><option value="@${g}">All ${RENT_NAME[g].toLowerCase()}</option>${CATEGORIES[g].filter(c => !isTile(c)).map(c => `<option value="${c.key}">${c.name}</option>`).join('')}</optgroup>`).join('');
const CAT_NAME = Object.fromEntries([...CATEGORIES.property, ...CATEGORIES.vehicle].map(c => [c.key, c.name]));
const CAT_GROUP = Object.fromEntries([
  ...CATEGORIES.property.map(c => [c.key, 'property']),
  ...CATEGORIES.vehicle.map(c => [c.key, 'vehicle']),
]);

const DISTRICT_LIST = BOOT.districts || [];
const PROVINCES = DISTRICT_LIST.reduce((acc, d) => ((acc[d.province] = acc[d.province] || []).push(d.name), acc), {});
const DISTRICTS = DISTRICT_LIST.map(d => d.name).sort();
const PROVINCE_OF = Object.fromEntries(DISTRICT_LIST.map(d => [d.name, d.province]));
const TOWNS = Object.fromEntries(DISTRICT_LIST.filter(d => d.towns.length).map(d => [d.name, d.towns]));
const MAP_POS = Object.fromEntries(DISTRICT_LIST.map(d => [d.name, [d.x, d.y]]));
const districtCount = name => (DISTRICT_LIST.find(d => d.name === name) || {}).n || 0;

const PLANS = BOOT.plans || [];
/* compare table: one row per feature; a tick when the package's list includes it */
const COMPARE_FEATS = ['Interactive property and vehicle map', 'Contact options', 'Verified badge', 'Featured listings',
  'Share on social media', 'Buyer inquiry management', 'Offer & negotiation system', 'Professional advertisement',
  'Publish on our Facebook page'];
const COMPARE_ROWS = [
  ['Website listing duration', ...PLANS.map(p => p.dur)],
  ['Photo uploads', ...PLANS.map(p => String(p.photos))],
  ...COMPARE_FEATS.map(f => [f, ...PLANS.map(p => (p.list.includes(f) ? 1 : 0))]),
];

/* tap-to-ask questions in "Message the seller" */
const QUICK_QS = [
  'Is this still available?', 'Where is the exact location?', 'Are you the direct owner?',
  'Are additional photos or videos available?', 'Is the advertised information accurate?', 'Is the advertised price negotiable?',
  'What is the lowest price you can offer?', 'Can I arrange a viewing or inspection?', 'Do you accept bank loans or leases?',
  'What is the advance payment required?',
];

/* ads handed over by the page (home, ad details, map) */
const PAGE_DATA = BOOT.page || {};

/* ---------- FAQ ---------- */
/* FAQs are rendered on the server (Seo::faqs in app/Support/Seo.php) so search engines can read them. */

/* ---------- Reviews (SAMPLE — replace with real customer reviews before launch) ---------- */
const REVIEWS = [
  { text: 'I posted my land on the Standard package and got serious calls within the first week. The inquiry list made it easy to follow up.', name: 'Nimal P.', where: 'Sold land · Kurunegala', ini: 'NP' },
  { text: 'The Premium package was worth it. Their team designed the ad and shared it on Facebook. I sold my car in 12 days.', name: 'Shanika R.', where: 'Sold a car · Gampaha', ini: 'SR' },
  { text: 'The price drop alert told me when a house I liked became cheaper. I called the owner directly and we agreed on a price.', name: 'Kasun D.', where: 'Bought a house · Kandy', ini: 'KD' },
];

/* ---------- Safety tips ---------- */
const TIPS = [
  ['Never pay in advance', "Don't send money before you have seen the property or vehicle in person."],
  ['Check the documents', 'For land and houses, check the deed and survey plan. For vehicles, check the CR book, revenue licence and insurance.'],
  ['Meet in a safe place', 'Meet in daylight in a public place, and bring someone with you.'],
  ['Use a lawyer for property', 'Have a lawyer do a title search before you buy land or a house.'],
  ['Get the vehicle inspected', 'Ask a trusted mechanic to check the vehicle, and verify the chassis and engine numbers.'],
];
