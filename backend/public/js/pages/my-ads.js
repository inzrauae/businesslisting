/* Seller account: my ads + buyer messages */

/** Seller's WhatsApp reply to a buyer: names the offer and links the ad (WhatsApp shows its photo). */
const replyText = m => [
  `Hi ${m.name}, about your ${m.type === 'offer' ? `offer of ${formatPrice(m.amount)}` : 'message'} on my Trilink ad:`,
  `*${m.ad_title || m.ad}* (Ad ${m.ad})`,
  '',
  adLink(m.ad),
].join('\n');

const STATUS = {
  pending: ['Waiting for review', 'st-pending'],
  active: ['Live', 'st-live'],
  rejected: ['Not approved', 'st-rejected'],
  expired: ['Expired', 'st-muted'],
  sold: ['Sold', 'st-muted'],
};

function adRow(a) {
  const [label, cls] = STATUS[a.status] || [a.status, ''];
  const live = a.status === 'active';
  const payNote = a.status === 'pending' && a.amount && a.payment !== 'paid'
    ? `<p class="row-note">Payment of ${formatPrice(a.amount)} pending. Use <b>${a.id}</b> as the reference, or <a class="link" href="${WA(`Hi Trilink, about payment for my ad ${a.id}`)}" target="_blank" rel="noopener">contact us</a>.</p>` : '';
  const reason = a.status === 'rejected' && a.reason ? `<p class="row-note warn">Reason: ${esc(a.reason)}</p>` : '';
  const upNote = a.upgrade ? `<p class="row-note">Upgrade to <b>${esc(a.upgrade.plan)}</b>: please pay ${formatPrice(a.upgrade.amount)} with <b>${a.id}</b> as the reference. It starts when we confirm the payment.</p>` : '';
  const canUpgrade = live && !a.upgrade && PLANS.some(p => p.amount > a.plan_price);
  return `
  <article class="my-row" data-ref="${a.id}">
    <a class="my-thumb" href="/ad/${a.id}">${cardImg(a) ? `<img src="${esc(cardImg(a))}" alt="" loading="lazy">` : icon(a.t)}</a>
    <div class="my-body">
      <div class="my-head"><span class="st ${cls}">${label}</span><small>${a.id} · ${esc(a.plan)}</small></div>
      <a href="/ad/${a.id}" class="my-title">${esc(a.title)}</a>
      <div class="my-meta">
        <b>${formatPrice(a.price)}${a.per ? ` <small>${a.per}</small>` : ''}</b>
        <span>${icon('pin')} ${esc(a.town)}, ${esc(a.district)}</span>
        <span>${a.views} views</span>
        <span>${a.inquiries} message${a.inquiries === 1 ? '' : 's'}${a.new_inquiries ? ` <em>(${a.new_inquiries} new)</em>` : ''}</span>
        ${live && a.expires ? `<span>Ends ${new Date(a.expires).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })}</span>` : ''}
      </div>
      ${payNote}${reason}${upNote}
    </div>
    <div class="my-btns">
      ${['pending', 'active', 'rejected'].includes(a.status) ? `<a class="btn btn-sm btn-dark" href="/my-ads/${encodeURIComponent(a.id)}/edit">Edit</a>` : ''}
      ${canUpgrade ? '<button type="button" class="btn btn-sm btn-gold" data-act="upgrade">Upgrade</button>' : ''}
      ${live ? '<button type="button" class="btn btn-sm btn-outline" data-act="sold">Mark sold</button>' : ''}
      <button type="button" class="btn btn-sm btn-ghost-dark" data-act="delete">Delete</button>
    </div>
  </article>`;
}

let ADS = [];
const flash = sessionStorage.getItem('trilink_flash');
if (flash) { sessionStorage.removeItem('trilink_flash'); setTimeout(() => toast(flash), 400); }
async function loadAds() {
  try {
    const { data } = await api('/api/my/listings');
    ADS = data;
    const n = s => data.filter(a => a.status === s).length;
    $('#myStats').innerHTML = [
      ['Live', n('active')], ['In review', n('pending')], ['Total views', data.reduce((t, a) => t + a.views, 0)],
      ['Messages', data.reduce((t, a) => t + a.inquiries, 0)],
    ].map(([k, v]) => `<div><b>${v.toLocaleString('en-US')}</b><span>${k}</span></div>`).join('');
    const unread = data.reduce((t, a) => t + a.new_inquiries, 0);
    $('#newMsgs').hidden = !unread; $('#newMsgs').textContent = unread;
    $('#myList').innerHTML = data.length ? data.map(adRow).join('')
      : emptyState("You haven't posted any ads yet", 'Post your first ad free. It takes about 3 minutes.', '<a class="btn btn-gold" href="/post-ad">Post an ad</a>');
  } catch (err) {
    $('#myList').innerHTML = emptyState('Could not load your ads', err.message);
  }
}

async function loadMsgs() {
  $('#msgList').innerHTML = '<div class="loading-row"><span></span><span></span><span></span></div>';
  try {
    const { data } = await api('/api/my/inquiries');
    $('#newMsgs').hidden = true;
    $('#msgList').innerHTML = data.length ? data.map(m => `
      <article class="msg${m.new ? ' new' : ''}">
        <div class="msg-head">
          <span class="st ${m.type === 'offer' ? 'st-live' : 'st-pending'}">${m.type === 'offer' ? 'Offer' : 'Message'}</span>
          <a href="/ad/${m.ad}" class="link">${esc(m.ad)} · ${esc(m.ad_title || '')}</a>
          <small>${esc(m.at)}</small>
        </div>
        ${m.type === 'offer' ? `<p class="msg-offer">${formatPrice(m.amount)}</p>` : ''}
        ${m.message ? `<p>${esc(m.message)}</p>` : ''}
        <div class="msg-from"><b>${esc(m.name)}</b>
          <a class="btn btn-sm btn-dark" href="tel:${esc(m.phone)}">${icon('phone')} Call</a>
          <a class="btn btn-sm btn-wa" href="${WA(replyText(m), intlPhone(m.phone))}" target="_blank" rel="noopener">${icon('chat')} WhatsApp</a>
        </div>
      </article>`).join('')
      : emptyState('No messages yet', 'When buyers message you or make an offer, it shows here.');
  } catch (err) {
    $('#msgList').innerHTML = emptyState('Could not load messages', err.message);
  }
}

$('#myTabs').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  $$('#myTabs button').forEach(x => x.classList.toggle('active', x === b));
  const msgs = b.dataset.tab === 'msgs';
  $('#adsPane').hidden = msgs; $('#msgsPane').hidden = !msgs;
  if (msgs) loadMsgs();
});

$('#myList').addEventListener('click', async e => {
  const btn = e.target.closest('[data-act]'); if (!btn) return;
  const ref = btn.closest('.my-row').dataset.ref;
  if (btn.dataset.act === 'sold') {
    if (!confirm(`Mark ad ${ref} as sold? It will be removed from search.`)) return;
    try { await api(`/api/my/listings/${ref}/sold`, { method: 'POST' }); toast('Marked as sold'); loadAds(); } catch (err) { toast(err.message); }
  } else if (btn.dataset.act === 'upgrade') {
    openUpgrade(ADS.find(a => a.id === ref));
  } else if (btn.dataset.act === 'delete') {
    if (!confirm(`Delete ad ${ref}? This cannot be undone.`)) return;
    try { await api(`/api/my/listings/${ref}`, { method: 'DELETE' }); toast('Ad deleted'); loadAds(); } catch (err) { toast(err.message); }
  }
});

/* ---------- upgrade a live ad to a bigger package ---------- */
const up = $('#upModal');
let upAd = null;
function openUpgrade(a) {
  upAd = a;
  const options = PLANS.filter(p => p.amount > a.plan_price);
  $('#upFor').textContent = `${a.id} · ${a.title} · now on ${a.plan}`;
  $('#upPlans').innerHTML = options.map((p, i) => `
    <label class="up-plan"><input type="radio" name="upPlan" value="${p.key}"${i === options.length - 1 ? ' checked' : ''}>
      <span><b>${esc(p.name)}</b><small>${p.days} days · ${p.photos} photos${p.key === 'premium' ? ' · offers' : ''}</small></span>
      <em>Pay ${formatPrice(p.amount - a.plan_price)}</em></label>`).join('');
  $('#upStep1').hidden = false; $('#upStep2').hidden = true;
  up.showModal();
}
$('#upSend').addEventListener('click', async () => {
  const plan = $('input[name=upPlan]:checked', up)?.value;
  if (!plan) return;
  const btn = $('#upSend'); btn.disabled = true;
  try {
    const res = await api(`/api/my/listings/${encodeURIComponent(upAd.id)}/upgrade`, { method: 'POST', body: { plan } });
    $('#upAmount').textContent = formatPrice(res.amount);
    $('#upRef').textContent = res.ref;
    $('#upBank').textContent = res.bank_details || `Call or WhatsApp us on ${PHONE_DISPLAY} for payment details.`;
    $('#upStep1').hidden = true; $('#upStep2').hidden = false;
    loadAds();
  } catch (err) {
    toast(err.message);
  } finally {
    btn.disabled = false;
  }
});

loadAds();
