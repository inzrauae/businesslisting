/* =====================================================
   Trilink Holdings — shared site data
   SAMPLE DATA for the UI. Replace with real data from your backend/API.
   ===================================================== */

const PHONE = '0777922772';
const PHONE_DISPLAY = '0777 922 772';
const WA = (text = '') => `https://wa.me/94${PHONE.slice(1)}${text ? `?text=${encodeURIComponent(text)}` : ''}`;
const IMG = (id, w = 900) => `https://images.unsplash.com/${id}?auto=format&fit=crop&w=${w}&q=70`;

/* ---------- Line icons (24x24, stroke) ---------- */
const ICONS = {
  land: '<path d="M3 20h18"/><path d="M7 20v-6"/><circle cx="7" cy="10" r="4"/><path d="M14 20l3-8 4 8"/><path d="M3 17c3-1 6-1 9 0"/>',
  house: '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
  apartment: '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1"/><path d="M11 21v-3h2v3"/>',
  commercial: '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3"/><path d="M5 12v8h14v-8"/><path d="M10 20v-4h4v4"/>',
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

/* ---------- Categories (from the business summary) ---------- */
const CATEGORIES = {
  property: [
    { key: 'land', name: 'Lands', desc: 'Residential & agricultural', n: 124 },
    { key: 'house', name: 'Houses', desc: 'Single & two-storey homes', n: 86 },
    { key: 'apartment', name: 'Apartments', desc: 'Apartments & condominiums', n: 41 },
    { key: 'commercial', name: 'Commercial', desc: 'Shops, offices & warehouses', n: 33 },
    { key: 'rent', name: 'Rentals', desc: 'Houses, rooms & annexes', n: 58 },
    { key: 'chart', name: 'Other Real Estate', desc: 'Investment opportunities', n: 12 },
  ],
  vehicle: [
    { key: 'car', name: 'Cars', desc: 'Sedans & hybrids', n: 142 },
    { key: 'suv', name: 'SUVs & Crossovers', desc: 'Family & off-road SUVs', n: 64 },
    { key: 'van', name: 'Vans', desc: 'Passenger & cargo vans', n: 38 },
    { key: 'bike', name: 'Motorcycles', desc: 'Scooters & sports bikes', n: 97 },
    { key: 'tuk', name: 'Three-wheelers', desc: 'Petrol & diesel', n: 45 },
    { key: 'truck', name: 'Commercial Vehicles', desc: 'Lorries, trucks & tippers', n: 27 },
    { key: 'more', name: 'Other Vehicles', desc: 'Tractors, buses & more', n: 9 },
  ],
};
const CAT_NAME = Object.fromEntries([...CATEGORIES.property, ...CATEGORIES.vehicle].map(c => [c.key, c.name]));
const CAT_GROUP = Object.fromEntries([
  ...CATEGORIES.property.map(c => [c.key, 'property']),
  ...CATEGORIES.vehicle.map(c => [c.key, 'vehicle']),
]);

/* ---------- Provinces, districts, towns ---------- */
const PROVINCES = {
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
const DISTRICTS = Object.values(PROVINCES).flat().sort();
const PROVINCE_OF = Object.fromEntries(Object.entries(PROVINCES).flatMap(([p, ds]) => ds.map(d => [d, p])));
const TOWNS = {
  Colombo: ['Colombo 03', 'Colombo 05', 'Dehiwala', 'Nugegoda', 'Maharagama', 'Battaramulla', 'Kottawa', 'Homagama', 'Moratuwa', 'Kaduwela', 'Malabe', 'Piliyandala'],
  Gampaha: ['Negombo', 'Kadawatha', 'Ja-Ela', 'Wattala', 'Kiribathgoda', 'Gampaha'],
  Kandy: ['Kandy Town', 'Peradeniya', 'Katugastota', 'Gampola', 'Digana', 'Kundasale'],
  Galle: ['Galle Fort', 'Hikkaduwa', 'Unawatuna', 'Ambalangoda', 'Karapitiya', 'Baddegama'],
  Kurunegala: ['Kurunegala Town', 'Kuliyapitiya', 'Pannala', 'Narammala', 'Wariyapola', 'Polgahawela'],
};
const districtCount = d => (d.length * 7 + d.charCodeAt(0)) % 40 + 4; // demo counts

/* rough position of each district on the stylised map (percent of the map box) */
const MAP_POS = {
  Jaffna: [40, 9], Kilinochchi: [44, 15], Mullaitivu: [52, 19], Mannar: [33, 24], Vavuniya: [46, 25],
  Trincomalee: [62, 32], Anuradhapura: [43, 35], Polonnaruwa: [58, 43], Puttalam: [30, 41],
  Kurunegala: [40, 51], Matale: [51, 51], Batticaloa: [72, 51], Ampara: [70, 63], Gampaha: [34, 61],
  Kandy: [52, 58], Kegalle: [43, 62], Colombo: [32, 69], 'Nuwara Eliya': [55, 66], Badulla: [63, 64],
  Monaragala: [66, 73], Kalutara: [35, 78], Ratnapura: [47, 74], Hambantota: [62, 86], Galle: [40, 88], Matara: [50, 91],
};

/* ---------- Photo pools (verified images) ---------- */
const P = {
  field: 'photo-1500382017468-9049fed747ef',
  modern: 'photo-1600596542815-ffad4c1539a9',
  interior: 'photo-1502672260266-1c1ef2d93688',
  towers: 'photo-1486406146926-c627a92ad1ab',
  house: 'photo-1564013799919-ab600027ffc6',
  pool: 'photo-1580587771525-78b9dba3b914',
  villa: 'photo-1512917774080-9991f1c4c750',
  office: 'photo-1497366216548-37526070297c',
  hatch: 'photo-1549317661-bd32c8ce0db2',
  suv: 'photo-1533473359331-0135ef1b58bf',
  bike: 'photo-1558981403-c5f9899a28bc',
  muscle: 'photo-1494976388531-d1058494cdd8',
  pickup: 'photo-1559416523-140ddc3d238c',
  sport: 'photo-1503376780353-7e6692767b70',
};
const HOME_POOL = [P.modern, P.interior, P.pool, P.house, P.villa];
const CAR_POOL = [P.muscle, P.hatch, P.sport, P.suv];

/* ---------- Sellers (sample) ---------- */
const SELLERS = {
  np: { name: 'Nimal Perera', type: 'Owner', ini: 'NP', verified: true, since: 2025, ads: 2 },
  lm: { name: 'Lanka Motors', type: 'Dealer', ini: 'LM', verified: true, since: 2024, ads: 18 },
  sr: { name: 'Shanika Rajapaksha', type: 'Owner', ini: 'SR', verified: true, since: 2025, ads: 1 },
  kd: { name: 'K. Dissanayake', type: 'Agent', ini: 'KD', verified: false, since: 2026, ads: 6 },
  hp: { name: 'Hill Country Properties', type: 'Agent', ini: 'HP', verified: true, since: 2024, ads: 11 },
};

/* ---------- Listings (sample) ----------
   t: category key · g: property | vehicle | rent · price in LKR · days: posted N days ago
   pkg: prem | feat | '' (free) */
const LISTINGS = [
  { id: 'P1001', t: 'land', g: 'property', title: '20 Perches Residential Land Close to Kandy Town', district: 'Kandy', town: 'Peradeniya', price: 7500000, specs: ['20 Perches', 'Clear deed'], photos: [P.field, P.house, P.villa], pkg: 'feat', seller: 'np', days: 0.1,
    details: { 'Land size': '20 perches', 'Land type': 'Residential', 'Road access': '20 ft concrete road', 'Electricity': 'Available', 'Water': 'Pipe-borne', 'Deed': 'Clear title' },
    desc: 'Flat, square residential land in a quiet neighbourhood, 4 km from Kandy town. Suitable for a family home. Electricity and water are available at the boundary. Bank loan facilities possible.' },
  { id: 'P1002', t: 'house', g: 'property', title: 'Modern Two-Storey House with Garden – Battaramulla', district: 'Colombo', town: 'Battaramulla', price: 68000000, specs: ['4 Bed', '3 Bath', '12 Perches'], photos: [P.modern, P.interior, P.pool, P.villa, P.house], pkg: 'prem', seller: 'hp', days: 0.3,
    details: { 'Bedrooms': '4', 'Bathrooms': '3', 'Land size': '12 perches', 'Floor area': '3,200 sqft', 'Parking': '2 vehicles', 'Built': '2022' },
    desc: 'Architect-designed modern house with an open-plan living area, landscaped garden and covered parking. Close to Parliament Road, schools and supermarkets. Ready to move in.' },
  { id: 'V2001', t: 'car', g: 'vehicle', title: 'Toyota Aqua G Grade 2017 – Excellent Condition', district: 'Gampaha', town: 'Gampaha', price: 6950000, specs: ['2017', '68,000 km', 'Auto'], photos: [P.hatch, P.sport, P.muscle], pkg: 'feat', seller: 'lm', days: 1,
    details: { 'Make': 'Toyota', 'Model': 'Aqua G', 'Year': '2017', 'Mileage': '68,000 km', 'Fuel': 'Hybrid', 'Transmission': 'Automatic', 'Condition': 'Registered (used)' },
    desc: 'Well maintained Toyota Aqua with full service records. Hybrid battery in excellent condition. Single owner, accident free. Leasing facilities available.' },
  { id: 'P1003', t: 'apartment', g: 'property', title: 'Luxury 3-Bedroom Apartment with Sea View', district: 'Colombo', town: 'Colombo 03', price: 95000000, specs: ['3 Bed', '2 Bath', '1,650 sqft'], photos: [P.interior, P.towers, P.modern, P.pool], pkg: 'prem', seller: 'hp', days: 2,
    details: { 'Bedrooms': '3', 'Bathrooms': '2', 'Floor area': '1,650 sqft', 'Floor': '18th', 'Parking': '1 slot', 'Amenities': 'Pool, gym, 24h security' },
    desc: 'High-floor apartment with uninterrupted ocean views, in a well-managed complex with a pool, gym and 24-hour security. Fully air-conditioned, with a modern pantry.' },
  { id: 'V2002', t: 'suv', g: 'vehicle', title: 'Mitsubishi Montero Sport 2019 – Full Option', district: 'Kurunegala', town: 'Kurunegala Town', price: 24500000, specs: ['2019', '45,000 km', 'Auto'], photos: [P.suv, P.muscle, P.hatch], pkg: 'feat', seller: 'lm', days: 3,
    details: { 'Make': 'Mitsubishi', 'Model': 'Montero Sport', 'Year': '2019', 'Mileage': '45,000 km', 'Fuel': 'Diesel', 'Transmission': 'Automatic', 'Condition': 'Registered (used)' },
    desc: 'Full option 4WD with sunroof, leather seats and reverse camera. Agent maintained. Genuine mileage.' },
  { id: 'P1004', t: 'commercial', g: 'property', title: 'Three-Storey Commercial Building on Main Road', district: 'Galle', town: 'Galle Fort', price: 120000000, specs: ['6,200 sqft', '18 Perches'], photos: [P.towers, P.office, P.modern], pkg: 'feat', seller: 'kd', days: 4,
    details: { 'Floor area': '6,200 sqft', 'Land size': '18 perches', 'Floors': '3', 'Frontage': '45 ft on main road', 'Parking': '6 vehicles' },
    desc: 'Prime commercial building with high visibility on the main road. Currently leased on the ground floor. Ideal for a showroom, bank or office.' },
  { id: 'V2003', t: 'bike', g: 'vehicle', title: 'Honda CB Shine 2021 – Single Owner', district: 'Matara', town: 'Matara', price: 585000, specs: ['2021', '12,000 km'], photos: [P.bike], pkg: 'feat', seller: 'sr', days: 0.2,
    details: { 'Make': 'Honda', 'Model': 'CB Shine', 'Year': '2021', 'Mileage': '12,000 km', 'Fuel': 'Petrol', 'Engine': '125 cc' },
    desc: 'Lady-owned, garage-kept motorcycle. Recently serviced, new tyres. All documents ready for transfer.' },
  { id: 'P1005', t: 'house', g: 'property', title: 'Brand New Single-Storey House in Quiet Area', district: 'Gampaha', town: 'Kadawatha', price: 32000000, specs: ['3 Bed', '2 Bath', '10 Perches'], photos: [P.house, P.interior, P.villa], pkg: 'feat', seller: 'np', days: 1,
    details: { 'Bedrooms': '3', 'Bathrooms': '2', 'Land size': '10 perches', 'Floor area': '1,800 sqft', 'Parking': '1 vehicle', 'Built': '2026' },
    desc: 'Newly built house with quality finishes, 5 minutes from the Kadawatha highway entrance. Quiet residential lane, suitable for a young family.' },
  { id: 'V2004', t: 'car', g: 'vehicle', title: 'Honda Vezel RS 2018 – Sensing Package', district: 'Colombo', town: 'Colombo 05', price: 12750000, specs: ['2018', '52,000 km', 'Auto'], photos: [P.muscle, P.sport, P.hatch], pkg: 'prem', seller: 'lm', days: 0.5,
    details: { 'Make': 'Honda', 'Model': 'Vezel RS', 'Year': '2018', 'Mileage': '52,000 km', 'Fuel': 'Hybrid', 'Transmission': 'Automatic', 'Condition': 'Registered (used)' },
    desc: 'Top-of-the-range Vezel RS with Honda Sensing, paddle shifters and LED headlights. Full service history at the agent.' },
  { id: 'P1006', t: 'land', g: 'property', title: 'Coconut Land 2 Acres – Ideal for Investment', district: 'Kurunegala', town: 'Kuliyapitiya', price: 18000000, specs: ['2 Acres'], photos: [P.field], pkg: '', seller: 'kd', days: 2,
    details: { 'Land size': '2 acres', 'Land type': 'Agricultural (coconut)', 'Road access': 'Main road frontage', 'Electricity': 'Available', 'Deed': 'Clear title' },
    desc: 'Productive coconut land with around 150 bearing trees and main road frontage. Good monthly income. Can be divided.' },
  { id: 'R3001', t: 'rent', g: 'rent', title: 'Furnished Upstairs House for Rent', district: 'Colombo', town: 'Nugegoda', price: 95000, per: '/month', specs: ['2 Bed', '1 Bath'], photos: [P.pool, P.interior], pkg: '', seller: 'sr', days: 1,
    details: { 'Bedrooms': '2', 'Bathrooms': '1', 'Furnished': 'Yes', 'Separate entrance': 'Yes', 'Advance': '6 months', 'Available from': 'January' },
    desc: 'Fully furnished upstairs unit with a separate entrance, close to Nugegoda junction. Suitable for a small family or professionals.' },
  { id: 'V2005', t: 'van', g: 'vehicle', title: 'Toyota KDH High Roof 2015 – Good Condition', district: 'Gampaha', town: 'Negombo', price: 13900000, specs: ['2015', '160,000 km'], photos: [P.pickup, P.suv], pkg: '', seller: 'lm', days: 3,
    details: { 'Make': 'Toyota', 'Model': 'KDH High Roof', 'Year': '2015', 'Mileage': '160,000 km', 'Fuel': 'Diesel', 'Transmission': 'Manual', 'Seats': '14' },
    desc: 'Well maintained van used for staff transport. A/C working, new tyres, ready for tour or office use.' },
  { id: 'P1007', t: 'house', g: 'property', title: 'Colonial Style House with Large Garden', district: 'Nuwara Eliya', town: 'Nuwara Eliya', price: 54000000, specs: ['5 Bed', '4 Bath', '40 Perches'], photos: [P.villa, P.interior, P.house, P.modern], pkg: 'prem', seller: 'hp', days: 5,
    details: { 'Bedrooms': '5', 'Bathrooms': '4', 'Land size': '40 perches', 'Floor area': '4,100 sqft', 'Fireplace': 'Yes', 'Parking': '3 vehicles' },
    desc: 'Charming colonial bungalow with a fireplace, timber floors and a large garden with mountain views. Ideal as a holiday home or boutique guest house.' },
  { id: 'V2006', t: 'car', g: 'vehicle', title: 'Suzuki Wagon R Stingray 2019', district: 'Kalutara', town: 'Kalutara', price: 5450000, specs: ['2019', '38,000 km', 'Auto'], photos: [P.sport, P.hatch], pkg: '', seller: 'sr', days: 6,
    details: { 'Make': 'Suzuki', 'Model': 'Wagon R Stingray', 'Year': '2019', 'Mileage': '38,000 km', 'Fuel': 'Hybrid', 'Transmission': 'Automatic' },
    desc: 'Economical city car in excellent condition. Push start, reverse camera, alloy wheels.' },
  { id: 'R3002', t: 'rent', g: 'rent', title: 'Office Space for Rent Near Town Centre', district: 'Kandy', town: 'Kandy Town', price: 150000, per: '/month', specs: ['1,200 sqft', 'Parking'], photos: [P.office, P.towers], pkg: 'feat', seller: 'kd', days: 2,
    details: { 'Floor area': '1,200 sqft', 'Floor': '2nd', 'Parking': '2 slots', 'Lift': 'Yes', 'Advance': '12 months' },
    desc: 'Modern office floor with a lift and backup generator, walking distance to Kandy town centre and banks.' },
  { id: 'V2007', t: 'tuk', g: 'vehicle', title: 'Bajaj RE Three-Wheeler 2020 – 4 Stroke', district: 'Ratnapura', town: 'Ratnapura', price: 1650000, specs: ['2020', '40,000 km'], photos: [P.pickup], pkg: '', seller: 'np', days: 4,
    details: { 'Make': 'Bajaj', 'Model': 'RE 4 Stroke', 'Year': '2020', 'Mileage': '40,000 km', 'Fuel': 'Petrol' },
    desc: 'Family-used three-wheeler in good running condition. Meter and hood in good shape.' },
  { id: 'P1008', t: 'land', g: 'property', title: 'Beach-Side Land 30 Perches – Hikkaduwa', district: 'Galle', town: 'Hikkaduwa', price: 42000000, specs: ['30 Perches', 'Beach access'], photos: [P.field, P.villa], pkg: 'prem', seller: 'hp', days: 1,
    details: { 'Land size': '30 perches', 'Land type': 'Residential / tourism', 'Road access': '15 ft road', 'Beach': '100 m', 'Deed': 'Clear title' },
    desc: 'Rare land close to the beach in Hikkaduwa, ideal for a villa or boutique hotel. All utilities available.' },
  { id: 'V2008', t: 'truck', g: 'vehicle', title: 'Isuzu ELF 14.5 ft Lorry 2016', district: 'Anuradhapura', town: 'Anuradhapura', price: 8900000, specs: ['2016', '210,000 km'], photos: [P.pickup, P.suv], pkg: 'feat', seller: 'lm', days: 5,
    details: { 'Make': 'Isuzu', 'Model': 'ELF', 'Year': '2016', 'Mileage': '210,000 km', 'Fuel': 'Diesel', 'Body': '14.5 ft' },
    desc: 'Strong lorry used for agricultural transport. Engine and gearbox in excellent condition.' },
];

/* ---------- Packages (from the business summary) ---------- */
const PLANS = [
  { key: 'free', name: 'Free', price: 'Rs. 0', amount: 0, days: 3, photos: 1, ribbon: 'Start here',
    desc: 'Try the platform and list your ad at no cost.',
    seller: ['3-day website listing', '1 photo upload'],
    buyer: ['Interactive property & vehicle map'],
    both: ['Contact options'],
    btn: ['Post free ad', 'btn-outline'] },
  { key: 'basic', name: 'Basic', price: 'Rs. 1,000', amount: 1000, days: 30, photos: 3,
    desc: 'A longer listing with featured placement and social sharing.',
    seller: ['30-day website listing', '3 photo uploads', 'Featured listings', 'Share on social media'],
    buyer: ['Interactive property & vehicle map', 'Buyer wishlist'],
    both: ['Contact options'],
    btn: ['Choose Basic', 'btn-dark'] },
  { key: 'standard', name: 'Standard', price: 'Rs. 1,500', amount: 1500, days: 60, photos: 5, ribbon: 'Most popular', cls: 'plan-popular',
    desc: 'Adds inquiry management and price drop alerts for buyers.',
    seller: ['60-day website listing', '5 photo uploads', 'Featured listings', 'Share on social media', 'Buyer inquiry management'],
    buyer: ['Interactive property & vehicle map', 'Buyer wishlist', 'Price drop alerts'],
    both: ['Contact options'],
    btn: ['Choose Standard', 'btn-gold'] },
  { key: 'premium', name: 'Premium', price: 'Rs. 2,000', amount: 2000, days: 90, photos: 10, ribbon: 'Maximum exposure', cls: 'premium',
    desc: 'Our most complete package. We create your ad and post it on Facebook.',
    seller: ['90-day website listing', '10 photo uploads', 'Professional advertisement', 'Publish on our Facebook page', 'Featured listings', 'Share on social media', 'Buyer inquiry management'],
    buyer: ['Interactive property & vehicle map', 'Buyer wishlist', 'Price drop alerts', 'Smart buyer alerts'],
    both: ['Contact options', 'Offer & negotiation system'],
    btn: ['Choose Premium', 'btn-gold'] },
];
const COMPARE_ROWS = [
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

/* ---------- FAQ ---------- */
const FAQS = [
  ['Is it really free to post an ad?', 'Yes. The Free package lets you publish a property or vehicle ad with 1 photo for 3 days at no cost. Upgrade anytime for longer listings and more photos.'],
  ['What can I advertise on Trilink Holdings?', 'Lands, houses, apartments, commercial and rental properties, plus cars, SUVs, vans, motorcycles, three-wheelers, commercial vehicles and other motor vehicles.'],
  ['What is a featured listing?', 'Featured ads (Basic, Standard & Premium) appear in highlighted spots on the homepage and in search results, so more buyers see them.'],
  ['What does "Professional advertisement" mean?', 'On the Premium package our team writes and designs your ad for you, then publishes it on the Trilink Holdings Facebook page.'],
  ['How do price drop and smart buyer alerts work?', 'Buyers who save an ad are notified when its price drops (Standard & Premium). Smart alerts (Premium) send buyers new ads that match their saved searches.'],
  ['How do buyers contact sellers?', 'Every ad has contact options, so buyers can call or WhatsApp the seller directly. Premium ads also let buyers send offers and negotiate.'],
  ['How do I pay for a package?', `Choose a package and contact us on ${PHONE_DISPLAY} (call or WhatsApp). We will activate your package once payment is confirmed.`],
  ['Do you charge commission on sales?', 'No. You pay only for the advertising package. Any deal is made directly between the buyer and the seller.'],
];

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
