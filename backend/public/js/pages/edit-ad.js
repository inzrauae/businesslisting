/* Seller edits one of their ads — POST /api/my/listings/{ref}/edit (an agent editing an ad they posted: AD.save_url) */

const AD = PAGE_DATA.ad;
const ef = $('#editForm');
let keep = [...AD.photos];   // existing photos still kept
const removed = [];          // ids of existing photos to delete
const added = [];            // { file, url } new photos
let cover = null;            // the photo chosen as cover (an item of keep or added); null = the first

$('#editFor').textContent = `${AD.id} · ${AD.cat} · ${AD.plan} package${AD.customer ? ` · customer: ${AD.customer}` : ''}`;
$('#editNote').innerHTML = AD.status === 'active'
  ? '<b>Price changes go live straight away.</b> Changes to the title, details, facilities, description or photos are checked by our team first; the ad is hidden until approved, and keeps its end date.'
  : AD.status === 'rejected'
    ? '<b>Fix the ad and save</b> to send it to our team for review again.'
    : 'Your ad is waiting for review. You can still change it.';

/* fill the form */
DISTRICTS.forEach(d => $('#eDistrict').insertAdjacentHTML('beforeend', `<option value="${esc(d)}">${esc(d)}</option>`));
ef.title.value = AD.title;
ef.price.value = AD.price;
ef.negotiable.checked = AD.negotiable;
ef.district.value = AD.district;
ef.town.value = AD.town;
ef.desc.value = AD.desc;
$('#rentPeriod').hidden = AD.deal !== 'rent';
$('#priceUnit').hidden = !AD.per_perch_ok;
ef.price_unit.value = AD.price_unit;
ef.rent_period.value = AD.rent_period;

const SELECTS = {
  'Fuel type': ['Petrol', 'Diesel', 'Hybrid', 'Electric', 'Gas'],
  Transmission: ['Automatic', 'Manual', 'Tiptronic'],
  Condition: ['Brand New', 'Reconditioned', 'Used – Like New', 'Used – Good', 'Used – Fair'],
  'Land type': ['Residential', 'Agricultural', 'Commercial', 'Tea / Rubber / Coconut'],
};
$('#detailFields').innerHTML = AD.fields.map(k => {
  const v = AD.details[k] || '';
  const opts = SELECTS[k];
  const input = k === 'Extent' ? extentHTML(v, 'data-detail="Extent"') : opts
    ? `<select class="input" data-detail="${esc(k)}"><option value="">Select</option>${[...new Set([...opts, v].filter(Boolean))].map(o => `<option${o === v ? ' selected' : ''}>${esc(o)}</option>`).join('')}</select>`
    : `<input class="input" data-detail="${esc(k)}" value="${esc(v)}" maxlength="80">`;
  return `<label class="f-block"><span class="f-label">${esc(k)}</span>${input}</label>`;
}).join('');
$('#detailFields').classList.toggle('four', AD.kind === 'property');

$('#featureGrid').innerHTML = AD.feature_list.map(x =>
  `<label class="feat-box"><input type="checkbox" value="${esc(x)}"${AD.features.includes(x) ? ' checked' : ''}><span>${esc(x)}</span></label>`).join('');
$('#featureBoxes').hidden = !AD.feature_list.length;

/* photos */
$('#ePlan').textContent = AD.plan;
$('#eLimit').textContent = AD.photo_limit;
function renderPhotos() {
  if (cover && !keep.includes(cover) && !added.includes(cover)) cover = null; // the cover was removed
  const all = [...keep.map(p => ({ url: p.url, id: p.id, ref: p })), ...added.map((p, i) => ({ url: p.url, n: i, ref: p }))];
  const c = all.findIndex(p => p.ref === cover);
  if (c > 0) all.unshift(...all.splice(c, 1)); // the cover is shown first
  $('#ePhotos').innerHTML = all.map((p, i) => `
    <div class="pv"><img src="${esc(p.url)}" alt="Photo ${i + 1}">${i === 0 ? '<span class="pv-cover">Cover</span>' : `<button type="button" class="pv-set" ${p.id ? `data-cid="${p.id}"` : `data-cn="${p.n}"`}>Make cover</button>`}${p.n !== undefined ? '<span class="pv-new">New</span>' : ''}
    <button type="button" ${p.id ? `data-id="${p.id}"` : `data-n="${p.n}"`} aria-label="Remove photo ${i + 1}">${icon('x')}</button></div>`).join('');
  $('#eDrop').hidden = all.length >= AD.photo_limit;
}
renderPhotos();
$('#ePhotos').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  if (b.classList.contains('pv-set')) {
    cover = b.dataset.cid ? keep.find(p => p.id === +b.dataset.cid) : added[+b.dataset.cn];
    renderPhotos(); toast('Cover photo changed'); return;
  }
  if (b.dataset.id) { removed.push(+b.dataset.id); keep = keep.filter(p => p.id !== +b.dataset.id); }
  else { const [x] = added.splice(+b.dataset.n, 1); URL.revokeObjectURL(x.url); }
  renderPhotos();
});
async function addFiles(files) {
  const room = AD.photo_limit - keep.length - added.length;
  const imgs = [...files].filter(x => x.type.startsWith('image/'));
  if (room <= 0) { toast(`Your package allows ${AD.photo_limit} photos. Remove one first.`); return; }
  for (const raw of imgs.slice(0, room)) {
    const file = await shrinkPhoto(raw);
    added.push({ file, url: URL.createObjectURL(file) });
  }
  if (imgs.length > room) toast(`Only ${room} more photo${room > 1 ? 's' : ''} allowed on your package`);
  renderPhotos();
}
$('#ePhotoInput').addEventListener('change', e => { addFiles(e.target.files); e.target.value = ''; });
const dz = $('#eDrop');
['dragenter', 'dragover'].forEach(t => dz.addEventListener(t, e => { e.preventDefault(); dz.classList.add('over'); }));
['dragleave', 'drop'].forEach(t => dz.addEventListener(t, e => { e.preventDefault(); dz.classList.remove('over'); }));
dz.addEventListener('drop', e => addFiles(e.dataTransfer.files));

/* save */
ef.addEventListener('submit', async e => {
  e.preventDefault();
  const bad = $$('.input', ef).find(x => !x.closest('[hidden]') && !x.checkValidity());
  if (bad) { bad.reportValidity(); return; }
  if (!keep.length && !added.length) { toast('Please keep at least 1 photo.'); return; }

  const fd = new FormData();
  ['title', 'price', 'district', 'town', 'desc'].forEach(n => fd.append(n, ef[n].value));
  fd.append('negotiable', ef.negotiable.checked ? 1 : 0);
  if (AD.deal === 'rent') fd.append('rent_period', ef.rent_period.value);
  if (AD.per_perch_ok) fd.append('price_unit', ef.price_unit.value);
  if (cover) fd.append('cover', keep.includes(cover) ? `id:${cover.id}` : `new:${added.indexOf(cover)}`);
  $$('[data-detail]', ef).forEach(x => fd.append(`details[${x.dataset.detail}]`,
    x.dataset.detail === 'Extent' ? extentValue(x.value, x.parentElement.querySelector('.unit').value) : x.value));
  $$('#featureGrid input:checked').forEach(x => fd.append('features[]', x.value));
  removed.forEach(id => fd.append('remove_photos[]', id));
  added.forEach(p => fd.append('photos[]', p.file, p.file.name));

  const btn = $('#saveBtn');
  btn.disabled = true; btn.textContent = 'Saving…';
  try {
    const res = await api(AD.save_url || `/api/my/listings/${encodeURIComponent(AD.id)}/edit`, { method: 'POST', form: fd });
    sessionStorage.setItem('trilink_flash', res.message);
    location.href = AD.back_url || '/my-ads';
  } catch (err) {
    showErrors(ef, err);
    btn.disabled = false; btn.textContent = 'Save changes';
  }
});
