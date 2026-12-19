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

// a broker's ads: those from the broker package are tagged "Broker", the others "Personal"
let HAS_BROKER = false;
const kindTag = a => !HAS_BROKER ? ''
  : a.broker ? '<span class="st st-broker" title="Posted from your broker package">Broker ad</span>'
    : '<span class="st st-personal" title="Posted as a normal personal ad">Personal ad</span>';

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
      <div class="my-head"><span class="st ${cls}">${label}</span>${a.reserved ? '<span class="st st-muted">Reserved</span>' : ''}${kindTag(a)}<small>${a.id} · ${esc(a.plan)}</small></div>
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
      ${live ? `<button type="button" class="btn btn-sm btn-outline" data-act="reserve">${a.reserved ? 'Unreserve' : 'Mark reserved'}</button>` : ''}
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
    HAS_BROKER = data.some(a => a.broker);
    const n = s => data.filter(a => a.status === s).length;
    const brokerAds = data.filter(a => a.broker).length;
    $('#myStats').innerHTML = [
      ['Live', n('active')], ['In review', n('pending')], ['Total views', data.reduce((t, a) => t + a.views, 0)],
      ['Messages', data.reduce((t, a) => t + a.inquiries, 0)],
      ...(HAS_BROKER ? [['Broker ads', brokerAds], ['Personal ads', data.length - brokerAds]] : []),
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

function openTab(tab) {
  $$('#myTabs button').forEach(x => x.classList.toggle('active', x.dataset.tab === tab));
  $('#adsPane').hidden = tab !== 'ads'; $('#msgsPane').hidden = tab !== 'msgs'; $('#offersPane').hidden = tab !== 'offers';
  if (tab === 'msgs') loadMsgs();
  if (tab === 'offers') loadOffers();
}
$('#myTabs').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  openTab(b.dataset.tab);
  history.replaceState(null, '', b.dataset.tab === 'ads' ? location.pathname : `#${b.dataset.tab}`);
});

/* ---------- offers (bidding) ---------- */
const ACTS = {
  seller: { offer: 'Buyer offered', revised: 'Buyer offered again', countered: 'You countered', accepted: 'Accepted', rejected: 'You rejected', withdrawn: 'Buyer withdrew', closed: 'Closed (reserved or sold)' },
  buyer: { offer: 'You offered', revised: 'You offered again', countered: 'Seller countered', accepted: 'Accepted', rejected: 'Seller rejected', withdrawn: 'You withdrew', closed: 'Closed by the seller' },
};
const OFFERS = {};
function offerCard(o, side) {
  OFFERS[o.id] = o;
  const hist = o.history.map(h => `<li><span>${h.at}</span>${h.action === 'accepted' ? (h.by === side ? 'You accepted' : 'They accepted') : ACTS[side][h.action] || h.action}${h.amount ? ` · <b>${formatPrice(h.amount)}</b>` : ''}</li>`).join('');
  const acts = side === 'seller'
    ? (o.can.length ? `<div class="offer-acts" data-id="${o.id}">
        <button type="button" class="btn btn-sm btn-gold" data-do="accept">Accept ${formatPrice(o.amount)}</button>
        <span class="counter-box"><input class="input" type="number" min="1" inputmode="numeric" placeholder="Counteroffer (Rs.)" aria-label="Counteroffer amount"><button type="button" class="btn btn-sm btn-dark" data-do="counter">Send counteroffer</button></span>
        <label class="check small"><input type="checkbox" class="allow"> Let the buyer offer again</label>
        <button type="button" class="btn btn-sm btn-outline" data-do="reject">Reject</button>
      </div>` : '')
    : `<div class="offer-acts" data-id="${o.id}">
        ${o.can.includes('accept_counter') ? `<button type="button" class="btn btn-sm btn-gold" data-do="accept_counter">Accept ${formatPrice(o.counter)}</button>` : ''}
        ${o.can.includes('offer') ? `<span class="counter-box"><input class="input" type="number" min="1" inputmode="numeric" placeholder="New offer (Rs.)" aria-label="New offer amount"><button type="button" class="btn btn-sm btn-dark" data-do="offer">Send new offer</button></span>` : ''}
        ${o.can.includes('withdraw') ? '<button type="button" class="btn btn-sm btn-outline" data-do="withdraw">Withdraw</button>' : ''}
      </div>`;
  return `
  <article class="msg offer-card${o.new ? ' new' : ''}">
    <div class="msg-head">
      <span class="st ${o.status === 'agreed' ? 'st-live' : ['rejected', 'withdrawn', 'closed'].includes(o.status) ? 'st-muted' : 'st-pending'}">${esc(o.label)}</span>
      <a href="/ad/${o.ad}" class="link">${esc(o.ad)} · ${esc(o.ad_title || '')}</a>
      <small>${esc(o.updated)}</small>
    </div>
    <p class="msg-offer">${formatPrice(o.amount)}${o.status === 'countered' ? ` <small>· counteroffer ${formatPrice(o.counter)}</small>` : ''} <small>· asking ${formatPrice(o.asking)}${o.per ? ' ' + o.per : ''}</small></p>
    ${side === 'seller' ? `<div class="msg-from"><b>${esc(o.buyer.name)}</b>
      <a class="btn btn-sm btn-dark" href="tel:${esc(o.buyer.phone)}">${icon('phone')} Call</a>
      <a class="btn btn-sm btn-wa" href="${WA(replyText({ name: o.buyer.name, type: 'offer', amount: o.amount, ad: o.ad, ad_title: o.ad_title }), intlPhone(o.buyer.phone))}" target="_blank" rel="noopener">${icon('chat')} WhatsApp</a></div>` : ''}
    <details class="offer-hist-box"><summary>History (${o.history.length})</summary><ol class="offer-hist">${hist}</ol></details>
    ${acts}
  </article>`;
}
async function loadOffers() {
  ['#offersIn', '#offersOut'].forEach(s => { $(s).innerHTML = '<div class="loading-row"><span></span><span></span><span></span></div>'; });
  try {
    const { received, sent } = await api('/api/my/offers');
    $('#newOffers').hidden = true;
    $('#offersIn').innerHTML = received.length ? received.map(o => offerCard(o, 'seller')).join('')
      : emptyState('No offers on your ads yet', 'Buyers can make offers on Premium ads. You can accept, reject or counter each one here.');
    $('#offersOut').innerHTML = sent.length ? sent.map(o => offerCard(o, 'buyer')).join('')
      : emptyState('You have not made any offers', 'Use "Make an offer" on a Premium ad to start bidding.');
  } catch (err) {
    $('#offersIn').innerHTML = emptyState('Could not load offers', err.message);
    $('#offersOut').innerHTML = '';
  }
}
$('#offersPane').addEventListener('click', async e => {
  const b = e.target.closest('[data-do]'); if (!b) return;
  const box = b.closest('.offer-acts');
  const o = OFFERS[box.dataset.id];
  const act = b.dataset.do;
  const amount = $('.counter-box input', box)?.value;
  let url, body;
  if (['accept', 'reject', 'counter'].includes(act)) {
    if (act === 'counter' && !(+amount > 0)) { toast('Enter your counteroffer amount.'); $('.counter-box input', box).focus(); return; }
    if (act === 'accept' && !confirm(`Accept ${formatPrice(o.amount)} from ${o.buyer.name}? This marks it as Agreement reached.`)) return;
    if (act === 'reject' && !confirm('Reject this offer?')) return;
    url = `/api/my/offers/${o.id}/seller`; body = { action: act, amount: act === 'counter' ? amount : undefined, allow_revise: $('.allow', box)?.checked ? 1 : 0 };
  } else if (act === 'offer') {
    if (!(+amount > 0)) { toast('Enter your new offer.'); $('.counter-box input', box).focus(); return; }
    url = `/api/listings/${encodeURIComponent(o.ad)}/offers`; body = { amount, name: o.buyer.name, phone: o.buyer.phone };
  } else {
    if (act === 'withdraw' && !confirm('Withdraw your offer?')) return;
    url = `/api/my/offers/${o.id}/buyer`; body = { action: act };
  }
  b.disabled = true;
  try { const res = await api(url, { method: 'POST', body }); toast(res.message); loadOffers(); } catch (err) { toast(err.message); b.disabled = false; }
});
api('/api/my/offers/count').then(r => { $('#newOffers').hidden = !r.n; $('#newOffers').textContent = r.n; }).catch(() => {});
if (location.hash === '#offers' || location.hash === '#msgs') openTab(location.hash.slice(1));

$('#myList').addEventListener('click', async e => {
  const btn = e.target.closest('[data-act]'); if (!btn) return;
  const ref = btn.closest('.my-row').dataset.ref;
  if (btn.dataset.act === 'reserve') {
    try { const res = await api(`/api/my/listings/${ref}/reserve`, { method: 'POST' }); toast(res.message); loadAds(); } catch (err) { toast(err.message); }
  } else if (btn.dataset.act === 'sold') {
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
      <span><b>${esc(p.name)}</b><small>${p.dur} · ${p.photos} photos${p.key === 'premium' ? ' · bidding' : ''}</small></span>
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
