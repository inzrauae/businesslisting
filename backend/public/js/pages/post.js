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
  $('#rentPeriod').hidden = !rent;
  if (rent && !renderDeal.touched) f.rent_period.value = f.group.value === 'vehicle' ? 'day' : 'month';
  f.price.placeholder = rent ? (f.group.value === 'vehicle' ? 'e.g. 8000' : 'e.g. 65000') : 'e.g. 7500000';
}
f.rent_period.addEventListener('change', () => { renderDeal.touched = true; });
$('#dealRadios').addEventListener('change', renderDeal);
$('#groupRadios').addEventListener('change', renderTiles);
$('#catTiles').addEventListener('change', () => { $('[data-for="cat"]').classList.remove('show'); renderExtra(); });

/* ---------- step 2: fields depend on the category ---------- */
const field = (name, label, attrs = '') => `<label class="f-block"><span class="f-label">${label}</span><input class="input" name="${name}" ${attrs}></label>`;
const select = (name, label, opts) => `<label class="f-block"><span class="f-label">${label}</span><select class="input" name="${name}"><option value="">Select</option>${opts.map(o => `<option>${o}</option>`).join('')}</select></label>`;
function renderExtra() {
  const cat = f.cat?.value || '';
  const g = f.group.value;
  let html = '';
  const yr = new Date().getFullYear() + 1;
  if (g === 'vehicle') {
    html = field('make', 'Make', 'placeholder="e.g. Toyota"') + field('model', 'Model', 'placeholder="e.g. Aqua"') +
      field('grade', 'Grade', 'placeholder="e.g. G, S, X Package"') +
      field('year', 'Manufacture year', `type="number" min="1950" max="${yr}" inputmode="numeric" placeholder="e.g. 2018"`) +
      field('reg_year', 'Registration year', `type="number" min="1950" max="${yr}" inputmode="numeric" placeholder="e.g. 2019"`) +
      field('engine', 'Engine capacity (cc)', 'type="number" min="50" max="20000" inputmode="numeric" placeholder="e.g. 1500"') +
      select('fuel', 'Fuel type', ['Petrol', 'Diesel', 'Hybrid', 'Electric', 'Gas']) +
      select('gear', 'Transmission', ['Automatic', 'Manual', 'Tiptronic']) +
      field('mileage', 'Mileage (km)', 'type="number" min="0" inputmode="numeric" placeholder="e.g. 45000"') +
      select('condition', 'Condition', ['Brand New', 'Reconditioned', 'Used – Like New', 'Used – Good', 'Used – Fair']);
  } else if (cat === 'land') {
    html = field('size', 'Extent', 'placeholder="e.g. 20 perches"') + select('landType', 'Land type', ['Residential', 'Agricultural', 'Commercial', 'Tea / Rubber / Coconut']);
  } else {
    html = field('size', 'Extent', 'placeholder="e.g. 10 perches"') +
      field('floor_area', 'Floor area', 'placeholder="e.g. 1,800 sqft"') +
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
const startPlan = PLANS.find(p => p.key === qs.get('plan'))?.key || 'free';
$('#pkgGrid').innerHTML = PLANS.map(p => `
  <label class="pkg${p.key === 'standard' ? ' popular' : ''}">
    <input type="radio" name="plan" value="${p.key}"${p.key === startPlan ? ' checked' : ''}>
    <span class="pkg-body">
      ${p.ribbon ? `<em>${p.ribbon}</em>` : ''}
      <b>${p.name}</b>
      <strong>${p.price}</strong>
      <small>${p.days} days · ${p.photos} photo${p.photos > 1 ? 's' : ''}</small>
      <ul>${p.seller.slice(2, 5).map(x => `<li>${x}</li>`).join('')}${p.key === 'free' ? '<li>Contact options</li>' : ''}</ul>
    </span>
  </label>`).join('');
const plan = () => PLANS.find(p => p.key === f.plan.value);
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
/* shrink big phone photos before upload (max 1920px JPEG): faster uploads and under the server's size limit */
async function shrinkPhoto(file) {
  if (file.size < 900 * 1024 && /jpe?g|png|webp/.test(file.type)) return file;
  try {
    const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const k = Math.min(1, 1920 / Math.max(bmp.width, bmp.height));
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
    const g = c.getContext('2d');
    g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
    g.drawImage(bmp, 0, 0, c.width, c.height);
    bmp.close?.();
    const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', 0.85));
    if (!blob || blob.size >= file.size) return file;
    return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
  } catch {
    return file; // the browser cannot read this format: send it as it is
  }
}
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
    <div class="pv"><img src="${p.url}" alt="Photo ${i + 1}">${i === 0 ? '<span class="pv-cover">Cover</span>' : ''}
    <button type="button" data-i="${i}" aria-label="Remove photo ${i + 1}">${icon('x')}</button></div>`).join('');
}
$('#photoInput').addEventListener('change', e => { addFiles(e.target.files); e.target.value = ''; });
$('#previews').addEventListener('click', e => {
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
  const extras = $$('#extraFields .input').filter(x => x.value).map(x => `${x.closest('label').querySelector('.f-label').textContent}: ${x.value}`);
  return {
    p, cat,
    lines: [
      `Category: ${cat}${f.deal.value === 'rent' ? ` (for rent, per ${f.rent_period.value})` : ' (for sale)'}`,
      `Title: ${f.title.value}`,
      `Price: ${formatPrice(f.price.value)}${f.negotiable.checked ? ' (negotiable)' : ''}`,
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
      <div><small>${CAT_NAME[f.cat.value] || ''} · ${esc(f.town.value)}, ${esc(f.district.value)}</small><b>${esc(f.title.value)}</b><span class="price">${formatPrice(f.price.value || 0)}</span></div></div>
    <div class="rv-row"><span>Package</span><b>${p.name} · ${p.price}</b></div>
    <div class="rv-row"><span>Listing period</span><b>${p.days} days</b></div>
    <div class="rv-row"><span>Photos</span><b>${photos.length} of ${p.photos}</b></div>`;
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
  ['group', 'deal', 'rent_period', 'cat', 'title', 'price', 'district', 'town', 'desc', 'plan', 'name', 'phone', 'email'].forEach(n => fd.append(n, val(n)));
  fd.append('negotiable', f.negotiable.checked ? 1 : 0);
  fd.append('whatsapp', f.whatsapp.checked ? 1 : 0);
  fd.append('agree', f.agree.checked ? 1 : 0);
  $$('#extraFields .input').forEach(x => { if (x.value) fd.append(x.name, x.value); });
  $$('#featureGrid input:checked').forEach(x => fd.append('features[]', x.value));
  photos.forEach(x => fd.append('photos[]', x.file, x.file.name));

  const btn = $('#nextBtn');
  btn.disabled = true;
  btn.textContent = 'Uploading…';
  try {
    const res = await api('/api/listings', { method: 'POST', form: fd });
    $('#refNo').textContent = res.ref;
    $('#successText').textContent = res.amount
      ? `Your ${res.plan} package costs Rs. ${Number(res.amount).toLocaleString('en-US')}. Pay using the details below and use ${res.ref} as the reference. Our team will call ${val('phone')} to confirm, and your ad goes live after review.`
      : `Our team will review your ad. Free ads usually go live within one working day.`;
    if (res.email) $('#successText').textContent += ` We sent the details to ${res.email}, and we will email you when it goes live.`;
    const bank = $('#bankBox');
    bank.hidden = !res.bank_details;
    if (res.bank_details) $('#bankText').textContent = res.bank_details;
    $('#viewAd').hidden = !USER;
    $('#viewAd').href = res.url;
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
// logged in: contact details come from the account; the account email cannot be changed here
if (USER) {
  f.name.value = USER.name || '';
  f.phone.value = USER.phone || '';
  if (USER.email) {
    f.email.value = USER.email;
    f.email.readOnly = true;
    f.email.closest('.f-block').querySelector('.hint').textContent = 'Your account email. Approval notices and buyer messages are sent here.';
  }
}
