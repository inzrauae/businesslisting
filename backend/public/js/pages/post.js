/* Post an ad — 5-step form, submitted to POST /api/listings (photos included). */

const f = $('#postForm');
const TOTAL = 5;
let step = 1;
let photos = []; // { file, url }

$('#helpWa').href = WA('Hi Trilink, I need help posting an ad.');
DISTRICTS.forEach(d => $('#pDistrict').insertAdjacentHTML('beforeend', `<option value="${d}">${d}</option>`));

/* ---------- step 1: category tiles ---------- */
function renderTiles() {
  const g = f.group.value;
  // "Rentals" is chosen with the For sale / For rent switch, not as a category
  const cats = CATEGORIES[g].filter(c => !isTile(c));
  $('#catTiles').innerHTML = cats.map(c => `
    <label class="tile"><input type="radio" name="cat" value="${c.key}"><span>${icon(c.key)}<b>${c.name}</b></span></label>`).join('');
  renderExtra();
  renderDeal();
}
/* rentals: property or vehicles, rent per month / week / day */
function renderDeal() {
  const rent = f.deal.value === 'rent';
  const vehicle = f.group.value === 'vehicle';
  $('#rentPeriod').hidden = !rent;
  if (rent && !renderDeal.touched) f.rent_period.value = vehicle ? 'day' : 'month';
  // land and houses for sale: the price can be per perch or the total
  $('#priceUnit').hidden = rent || vehicle;
  const perPerch = !rent && !vehicle && f.price_unit.value === 'perch';
  f.price.placeholder = rent ? (vehicle ? 'e.g. 8000' : 'e.g. 65000') : perPerch ? 'e.g. 450000 per perch' : 'e.g. 7500000';
  f.title.placeholder = vehicle
    ? (rent ? 'e.g. Toyota KDH Van for Hire with Driver' : 'e.g. Toyota Aqua 2018, Hybrid, Low Mileage')
    : (rent ? 'e.g. 2 Bedroom Annex for Rent in Nugegoda' : 'e.g. 20 Perches Land Close to Kandy Town');
}
f.price_unit.addEventListener('change', renderDeal);
/** " / perch" after the price when the land is priced per perch */
const unitTxt = () => (!$('#priceUnit').hidden && f.price_unit.value === 'perch' ? ' / perch' : '');
f.rent_period.addEventListener('change', () => { renderDeal.touched = true; });
$('#dealRadios').addEventListener('change', renderDeal);
$('#groupRadios').addEventListener('change', renderTiles);
$('#catTiles').addEventListener('change', () => { $('[data-for="cat"]').classList.remove('show'); renderExtra(); });

/* ---------- step 2: fields depend on the category ---------- */
const field = (name, label, attrs = '') => `<label class="f-block"><span class="f-label">${label}</span><input class="input" name="${name}" ${attrs}></label>`;
const extent = () => `<label class="f-block"><span class="f-label">Extent</span>${extentHTML('', 'name="size" required')}</label>`;
const select = (name, label, opts) => `<label class="f-block"><span class="f-label">${label}</span><select class="input" name="${name}"><option value="">Select</option>${opts.map(o => `<option>${o}</option>`).join('')}</select></label>`;
/** the Extent number goes out with its unit, e.g. "20 Perches" */
const withUnit = x => (x.name === 'size' ? extentValue(x.value, x.parentElement.querySelector('.unit').value) : x.value);
function renderExtra() {
  const cat = f.cat?.value || '';
  const g = f.group.value;
  let html = '';
  const yr = new Date().getFullYear() + 1;
  if (g === 'vehicle') {
    html = field('make', 'Make', 'required maxlength="40" placeholder="e.g. Toyota"') + field('model', 'Model', 'required maxlength="40" placeholder="e.g. Aqua"') +
      field('grade', 'Grade', 'placeholder="e.g. G, S, X Package"') +
      field('year', 'Manufacture year', `type="number" min="1950" max="${yr}" inputmode="numeric" placeholder="e.g. 2018"`) +
      field('reg_year', 'Registration year', `type="number" min="1950" max="${yr}" inputmode="numeric" placeholder="e.g. 2019"`) +
      field('engine', 'Engine capacity (cc)', 'type="number" min="50" max="20000" inputmode="numeric" placeholder="e.g. 1500"') +
      select('fuel', 'Fuel type', ['Petrol', 'Diesel', 'Hybrid', 'Electric', 'Gas']) +
      select('gear', 'Transmission', ['Automatic', 'Manual', 'Tiptronic']) +
      field('mileage', 'Mileage (km)', 'type="number" min="0" inputmode="numeric" placeholder="e.g. 45000"') +
      select('condition', 'Condition', ['Brand New', 'Reconditioned', 'Used – Like New', 'Used – Good', 'Used – Fair']);
  } else if (cat === 'land') {
    html = extent() + select('landType', 'Land type', ['Residential', 'Agricultural', 'Commercial', 'Tea / Rubber / Coconut']);
  } else {
    html = extent() +
      field('floor_area', 'Floor area (sqft)', 'required maxlength="40" inputmode="decimal" placeholder="e.g. 1800"') +
      field('beds', 'No. of bedrooms', 'type="number" min="0" max="50" inputmode="numeric"') +
      field('baths', 'No. of bathrooms', 'type="number" min="0" max="50" inputmode="numeric"');
  }
  $('#extraFields').innerHTML = html;
  $('#extraFields').classList.toggle('four', g !== 'vehicle' && cat !== 'land');

  /* facilities tick boxes (kept when switching between categories of the same kind) */
  const kind = g === 'vehicle' ? 'vehicle' : cat === 'land' ? 'land' : 'property';
  const ticked = new Set($$('#featureGrid input:checked').map(x => x.value));
  const list = (window.BOOT.features || {})[kind] || [];
  $('#featureGrid').innerHTML = list.map(x => `<label class="feat-box"><input type="checkbox" name="features" value="${esc(x)}"${ticked.has(x) ? ' checked' : ''}><span>${esc(x)}</span></label>`).join('');
  $('#featureBoxes').hidden = !list.length;
}

f.title.addEventListener('input', () => { $('#titleCount').textContent = f.title.value.length; });

/* ---------- step 3: package ---------- */
// a broker with a paid broker package posts from it (no payment per ad); its ads get the package's ad level
// an agent posting for a customer from the agent area (/agent/post-ad)
const AGENT = window.BOOT.agentMode || null;
const BROKER = USER?.broker && PLANS.find(p => p.key === USER.broker.plan)
  ? { ...PLANS.find(p => p.key === USER.broker.plan), key: 'broker', name: USER.broker.name, price: 'Included', ribbon: 'Your broker package' } : null;
const startPlan = PLANS.find(p => p.key === qs.get('plan'))?.key || (BROKER ? 'broker' : 'free');
$('#pkgGrid').innerHTML = (BROKER ? `
  <label class="pkg pkg-broker">
    <input type="radio" name="plan" value="broker"${startPlan === 'broker' ? ' checked' : ''}>
    <span class="pkg-body">
      <em>Your broker package</em>
      <b>${esc(BROKER.name)}</b>
      <strong>${USER.broker.left} of ${USER.broker.limit} ads left</strong>
      <small>No payment for this ad · until ${esc(USER.broker.ends)}</small>
      <ul><li>Posted as a ${esc(PLANS.find(p => p.key === USER.broker.plan).name)} ad</li><li>${BROKER.dur} · ${BROKER.photos} photos</li>${BROKER.list.slice(2).map(x => `<li>${esc(x)}</li>`).join('')}</ul>
    </span>
  </label>` : '') + PLANS.map(p => `
  <label class="pkg${p.key === 'standard' ? ' pkg-popular' : ''}">
    <input type="radio" name="plan" value="${p.key}"${p.key === startPlan ? ' checked' : ''}>
    <span class="pkg-body">
      ${p.ribbon ? `<em>${p.ribbon}</em>` : ''}
      <b>${p.name}</b>
      <strong>${p.price}</strong>
      <small>${p.dur} · ${p.photos} photo${p.photos > 1 ? 's' : ''}</small>
      <ul>${p.list.slice(2).map(x => `<li>${esc(x)}</li>`).join('')}</ul>
    </span>
  </label>`).join('');
const plan = () => (f.plan.value === 'broker' ? BROKER : PLANS.find(p => p.key === f.plan.value));
function syncPlan() {
  const p = plan();
  $('#pkgName').textContent = p.name;
  $('#photoLimit').textContent = p.photos;
  $('#photoPlural').textContent = p.photos > 1 ? 's' : '';
  if (photos.length > p.photos) {
    photos.splice(p.photos).forEach(x => URL.revokeObjectURL(x.url));
    renderPreviews();
    toast(`Kept the first ${p.photos} photo${p.photos > 1 ? 's' : ''} for the ${p.name} package`);
  }
}
$('#pkgGrid').addEventListener('change', syncPlan);

/* ---------- step 4: photos ---------- */
async function addFiles(files) {
  const limit = plan().photos;
  const imgs = [...files].filter(x => x.type.startsWith('image/'));
  const room = limit - photos.length;
  if (room <= 0) { toast(`Your package allows ${limit} photo${limit > 1 ? 's' : ''}. Choose a bigger package for more.`); return; }
  for (const raw of imgs.slice(0, room)) {
    const file = await shrinkPhoto(raw);
    photos.push({ file, url: URL.createObjectURL(file) });
  }
  if (photos.length) $('[data-for="photos"]').classList.remove('show');
  if (imgs.length > room) toast(`Only ${room} more photo${room > 1 ? 's' : ''} allowed on this package`);
  renderPreviews();
}
function renderPreviews() {
  $('#previews').innerHTML = photos.map((p, i) => `
    <div class="pv"><img src="${p.url}" alt="Photo ${i + 1}">${i === 0 ? '<span class="pv-cover">Cover</span>' : `<button type="button" class="pv-set" data-cover="${i}">Make cover</button>`}
    <button type="button" data-i="${i}" aria-label="Remove photo ${i + 1}">${icon('x')}</button></div>`).join('');
}
$('#photoInput').addEventListener('change', e => { addFiles(e.target.files); e.target.value = ''; });
$('#previews').addEventListener('click', e => {
  const c = e.target.closest('[data-cover]');
  if (c) { photos.unshift(...photos.splice(+c.dataset.cover, 1)); renderPreviews(); toast('Cover photo changed'); return; }
  const b = e.target.closest('button[data-i]'); if (!b) return;
  const [x] = photos.splice(+b.dataset.i, 1);
  URL.revokeObjectURL(x.url);
  renderPreviews();
});
const dz = $('#dropzone');
['dragenter', 'dragover'].forEach(t => dz.addEventListener(t, e => { e.preventDefault(); dz.classList.add('over'); }));
['dragleave', 'drop'].forEach(t => dz.addEventListener(t, e => { e.preventDefault(); dz.classList.remove('over'); }));
dz.addEventListener('drop', e => addFiles(e.dataTransfer.files));

/* ---------- step 5: summary ---------- */
function summary() {
  const p = plan();
  const cat = CAT_NAME[f.cat.value] || '';
  const extras = $$('#extraFields .input').filter(x => x.value).map(x => `${x.closest('label').querySelector('.f-label').textContent}: ${withUnit(x)}`);
  return {
    p, cat,
    lines: [
      `Category: ${cat}${f.deal.value === 'rent' ? ` (for rent, per ${f.rent_period.value})` : ' (for sale)'}`,
      `Title: ${f.title.value}`,
      `Price: ${formatPrice(f.price.value)}${unitTxt()}${f.negotiable.checked ? ' (negotiable)' : ''}`,
      `Location: ${f.town.value}, ${f.district.value}`,
      ...extras,
      `Package: ${p.name} (${p.price})`,
      `Photos: ${photos.length}`,
      `Name: ${f.name.value}`,
      `Mobile: ${f.phone.value}${f.whatsapp.checked ? ' (WhatsApp OK)' : ''}`,
      `Description: ${f.desc.value}`,
    ],
  };
}
function renderReview() {
  const p = plan();
  $('#reviewBox').innerHTML = `
    <div class="rv-head">${photos[0] ? `<img src="${photos[0].url}" alt="">` : `<span class="rv-ph">${icon(f.cat.value || 'grid')}</span>`}
      <div><small>${CAT_NAME[f.cat.value] || ''} · ${esc(f.town.value)}, ${esc(f.district.value)}</small><b>${esc(f.title.value)}</b><span class="price">${formatPrice(f.price.value || 0)}${unitTxt()}</span></div></div>
    <div class="rv-row"><span>Package</span><b>${p.name} · ${p.price}</b></div>
    <div class="rv-row"><span>Listing period</span><b>${p.dur}</b></div>
    <div class="rv-row"><span>Photos</span><b>${photos.length} of ${p.photos}</b></div>${AGENT ? `<div class="rv-row"><span>Agent</span><b>${esc(AGENT.code)} (you)</b></div>` : f.agent?.value.trim() ? `<div class="rv-row"><span>Agent ID</span><b>${esc(f.agent.value.trim().toUpperCase())}</b></div>` : ''}`;
}

/* ---------- navigation + validation ---------- */
function validStep(n) {
  const fs = $(`.wstep[data-step="${n}"]`);
  if (n === 1 && !f.cat?.value) { $('[data-for="cat"]').classList.add('show'); return false; }
  if (n === 4 && !photos.length) { $('[data-for="photos"]').classList.add('show'); $('#dropzone').scrollIntoView({ block: 'center', behavior: 'smooth' }); return false; }
  if (n === 5 && !f.agree.checked) { $('[data-for="agree"]').classList.add('show'); }
  const bad = $$('input, select, textarea', fs).find(x => !x.checkValidity());
  if (bad) { bad.reportValidity(); bad.focus(); return false; }
  return true;
}
function go(n) {
  step = n;
  $$('.wstep').forEach(s => s.classList.toggle('active', +s.dataset.step === n));
  $$('#stepper li').forEach((li, i) => { li.classList.toggle('active', i + 1 === n); li.classList.toggle('done', i + 1 < n); });
  $('#stepMobile').textContent = `Step ${n} of ${TOTAL}`;
  $('#backBtn').hidden = n === 1;
  $('#nextBtn').textContent = n === TOTAL ? 'Submit ad' : 'Continue →';
  if (n === 4) syncPlan();
  if (n === 5) renderReview();
  $('#wizard').scrollIntoView({ behavior: 'smooth', block: 'start' });
}
$('#nextBtn').addEventListener('click', () => {
  if (!validStep(step)) return;
  if (step < TOTAL) go(step + 1); else submitAd();
});
$('#backBtn').addEventListener('click', () => go(step - 1));
f.agree.addEventListener('change', () => $('[data-for="agree"]').classList.toggle('show', !f.agree.checked));
f.addEventListener('submit', e => e.preventDefault());

async function submitAd() {
  const fd = new FormData();
  const val = n => f.elements[n] ? f.elements[n].value : '';
  ['group', 'deal', 'rent_period', 'price_unit', 'cat', 'title', 'price', 'district', 'town', 'desc', 'plan', 'name', 'phone', 'email', 'agent'].forEach(n => fd.append(n, val(n)));
  fd.append('negotiable', f.negotiable.checked ? 1 : 0);
  fd.append('whatsapp', f.whatsapp.checked ? 1 : 0);
  fd.append('agree', f.agree.checked ? 1 : 0);
  $$('#extraFields .input').forEach(x => { if (x.value) fd.append(x.name, withUnit(x)); });
  $$('#featureGrid input:checked').forEach(x => fd.append('features[]', x.value));
  photos.forEach(x => fd.append('photos[]', x.file, x.file.name));

  const btn = $('#nextBtn');
  btn.disabled = true;
  btn.textContent = 'Uploading…';
  try {
    const res = await api(AGENT ? '/api/agent/listings' : '/api/listings', { method: 'POST', form: fd });
    $('#refNo').textContent = res.ref;
    $('#successText').textContent = res.broker
      ? `Posted from your ${res.broker.name} package (${res.broker.left} of ${res.broker.limit} ads left). No payment is needed. Our team will review it and it goes live soon.`
      : res.amount
      ? `Your ${res.plan} package costs Rs. ${Number(res.amount).toLocaleString('en-US')}. Pay using the details below and use ${res.ref} as the reference. Our team will call ${val('phone')} to confirm, and your ad goes live after review.`
      : `Our team will review your ad. Free ads usually go live within one working day.`;
    if (res.email) $('#successText').textContent += ` We sent the details to ${res.email}, and we will email you when it goes live.`;
    const bank = $('#bankBox');
    bank.hidden = !res.bank_details;
    if (res.bank_details) $('#bankText').textContent = res.bank_details;
    $('#viewAd').hidden = !USER && !AGENT;
    if (AGENT) { $('#viewAd').textContent = 'Back to agent dashboard'; }
    $('#viewAd').href = AGENT ? '/agent' : res.url;
    $('#sendWa').href = WA(`Hi Trilink, I just posted ad ${res.ref} (${res.plan}).${res.amount ? ' I will send the payment slip here.' : ''}`);
    f.hidden = true;
    $('#stepper').hidden = true;
    $('#stepMobile').hidden = true;
    $('#success').hidden = false;
    $('#wizard').scrollIntoView({ behavior: 'smooth', block: 'start' });
  } catch (err) {
    // go back to the step that has the first problem
    const first = Object.keys(err.errors || {})[0];
    const field = first && f.querySelector(`[name="${first.split('.')[0]}"], [name="${first.split('.')[0]}[]"]`);
    const stepEl = field?.closest('.wstep') || (first?.startsWith('photos') ? $('.wstep[data-step="4"]') : null);
    if (stepEl) go(+stepEl.dataset.step);
    showErrors(f, err);
  } finally {
    btn.disabled = false;
    btn.textContent = step === TOTAL ? 'Submit ad' : 'Continue →';
  }
}

renderTiles();
syncPlan();
// an agent link (?agent=TLA001) or an ID remembered from one fills in the Agent ID
if (f.agent) f.agent.value = (qs.get('agent') || localStorage.getItem('tl_agent') || '').toUpperCase().slice(0, 12);
// logged in: contact details come from the account; the account email cannot be changed here.
// agents post for customers, so their own details are not filled in.
if (AGENT) {
  const label = (n, t) => { const l = f[n]?.closest('.f-block')?.querySelector('.f-label'); if (l) l.textContent = t; };
  const hint = (n, t) => { const h = f[n]?.closest('.f-block')?.querySelector('.hint'); if (h) h.textContent = t; };
  label('name', "Customer's name"); label('phone', "Customer's mobile number"); label('email', "Customer's email address");
  hint('phone', 'Shown on the ad so buyers can call the customer.');
  hint('email', "The ad goes into this customer's account. We email them when it is approved and when buyers send messages.");
  f.whatsapp.nextElementSibling.textContent = 'Buyers can contact the customer on WhatsApp';
}
if (USER && !AGENT) {
  f.name.value = USER.name || '';
  f.phone.value = USER.phone || '';
  if (USER.email) {
    f.email.value = USER.email;
    f.email.readOnly = true;
    f.email.closest('.f-block').querySelector('.hint').textContent = 'Your account email. Approval notices and buyer messages are sent here.';
  }
}
