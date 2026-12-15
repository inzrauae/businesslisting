/* Ad details page */

const ad = PAGE_DATA.listing;
const root = $('#detail');

if (!ad) {
  document.body.classList.remove('has-actionbar');
  const notice = l.status && l.status !== 'active'
    ? `<div class="status-note">This ad is <b>${l.status}</b>${l.status === 'pending' ? ' — our team will review it soon. Only you can see this page.' : '.'}</div>` : '';
  root.innerHTML = notice + `<div class="section">${emptyState('Ad not found', 'This ad may have expired or been removed by the seller.', '<a class="btn btn-gold" href="/ads">Browse all ads</a>')}</div>`;
} else {
  renderAd(ad);
}

function renderAd(l) {
  const s = l.seller;
  const sellerTel = l.phone || PHONE;
  const sellerWa = l.wa !== false ? intlPhone(l.phone) : WA_NUMBER;
  const fullImg = i => l.photos[i];
  const thumbImg = i => (l.thumbs && l.thumbs[i]) || l.photos[i];
  const saved = Wish.has(l.id);
  const groupName = l.g === 'vehicle' ? 'Vehicles' : l.g === 'rent' ? (RENT_NAME[l.grp] || 'Rentals') : 'Properties';
  const groupHref = l.g === 'rent' ? `/ads?type=rent&group=${l.grp}` : `/ads?type=${l.g}`;
  const priceTxt = `${formatPrice(l.price)}${l.per ? ` <small>${l.per}</small>` : ''}`;
  const canOffer = l.can_offer;
  const canMessage = l.can_message;
  const waText = adWaText(l);
  const [mx, my] = MAP_POS[l.district] || [50, 50];

  root.innerHTML = `
  <nav class="crumbs dark-crumbs" aria-label="Breadcrumb">
    <a href="/">Home</a><span>/</span><a href="${groupHref}">${groupName}</a><span>/</span>
    <a href="/ads?cat=${l.t}">${CAT_NAME[l.t]}</a><span>/</span><span>${esc(l.district)}</span>
  </nav>

  <div class="detail-layout">
    <div class="detail-main">
      <div class="gallery">
        <div class="g-main">
          <img id="gMain" src="${esc(fullImg(0))}" alt="${esc(l.title)} — photo 1">
          <div class="tags">${l.pkg === 'prem' ? '<span class="tag prem">Premium</span>' : l.pkg === 'feat' ? '<span class="tag feat">Featured</span>' : ''}<span class="tag">${typeLabel(l)}</span></div>
          <div class="g-actions">
            <button class="g-btn${saved ? ' on' : ''}" data-wish="${l.id}" aria-pressed="${saved}" aria-label="Save ad">${icon('heart')}</button>
            ${l.can_share ? `<button class="g-btn" id="shareBtn" aria-label="Share ad">${icon('share')}</button>` : ''}
          </div>
          ${l.photos.length > 1 ? `<button class="g-nav prev" aria-label="Previous photo">${icon('arrowL')}</button><button class="g-nav next" aria-label="Next photo">${icon('arrowR')}</button>` : ''}
          <span class="g-count" id="gCount">1 / ${l.photos.length}</span>
        </div>
        ${l.photos.length > 1 ? `<div class="g-thumbs">${l.photos.map((p, i) => `<button class="${i ? '' : 'active'}" data-i="${i}" aria-label="Photo ${i + 1}"><img src="${esc(thumbImg(i))}" alt="" loading="lazy"></button>`).join('')}</div>` : ''}
      </div>

      <div class="d-card d-head">
        <div class="d-meta">${icon('pin')} ${esc(l.town)}, ${esc(l.district)} <span>·</span> ${icon('clock')} Posted ${ago(l.days)} <span>·</span> Ad ID ${l.id}</div>
        <h1>${esc(l.title)}${l.verified ? ` <span class="verified-ad" title="Checked by Trilink">${icon('check')}Verified ad</span>` : ''}${l.reserved ? ' <span class="reserved-tag">Reserved</span>' : ''}</h1>
        <div class="d-price">${priceTxt}</div>
        <div class="d-specs">${l.specs.map(x => `<span>${esc(x)}</span>`).join('')}</div>
      </div>

      <section class="d-card">
        <h2>Description</h2>
        <p class="d-desc">${esc(l.desc)}</p>
      </section>

      <section class="d-card">
        <h2>Details</h2>
        <dl class="d-table">
          <div><dt>Category</dt><dd>${CAT_NAME[l.t]}</dd></div>
          ${Object.entries(l.details).map(([k, v]) => `<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('')}
          <div><dt>Location</dt><dd>${esc(l.town)}, ${esc(l.district)}</dd></div>
        </dl>
      </section>
      ${(l.features || []).length ? `<section class="d-card">
        <h2>Facilities</h2>
        <ul class="d-feats">${l.features.map(x => `<li><i>${icon('check')}</i>${esc(x)}</li>`).join('')}</ul>
      </section>` : ''}

      <section class="d-card">
        <h2>Location</h2>
        <div class="d-map">
          <div class="d-map-fig"><svg viewBox="0 0 300 420" class="sl-map"><path d="M83.0 18.0C88.0 17.5 96.0 15.5 101.0 17.0C106.0 18.5 109.7 22.8 113.0 27.0C116.3 31.2 116.8 37.0 121.0 42.0C125.2 47.0 131.5 51.8 138.0 57.0C144.5 62.2 154.2 65.3 160.0 73.0C165.8 80.7 168.3 94.3 173.0 103.0C177.7 111.7 183.3 118.3 188.0 125.0C192.7 131.7 197.2 137.5 201.0 143.0C204.8 148.5 207.8 151.5 211.0 158.0C214.2 164.5 216.3 174.2 220.0 182.0C223.7 189.8 228.3 197.3 233.0 205.0C237.7 212.7 243.5 219.2 248.0 228.0C252.5 236.8 257.3 247.7 260.0 258.0C262.7 268.3 263.7 280.5 264.0 290.0C264.3 299.5 264.3 305.8 262.0 315.0C259.7 324.2 255.3 337.0 250.0 345.0C244.7 353.0 236.5 357.3 230.0 363.0C223.5 368.7 217.7 374.8 211.0 379.0C204.3 383.2 198.8 384.8 190.0 388.0C181.2 391.2 166.8 394.7 158.0 398.0C149.2 401.3 143.3 407.2 137.0 408.0C130.7 408.8 126.2 404.8 120.0 403.0C113.8 401.2 105.3 399.8 100.0 397.0C94.7 394.2 91.7 392.2 88.0 386.0C84.3 379.8 80.3 367.3 78.0 360.0C75.7 352.7 76.3 350.3 74.0 342.0C71.7 333.7 66.2 320.5 64.0 310.0C61.8 299.5 62.0 290.3 61.0 279.0C60.0 267.7 58.8 254.3 58.0 242.0C57.2 229.7 57.3 215.7 56.0 205.0C54.7 194.3 49.0 187.2 50.0 178.0C51.0 168.8 59.0 158.8 62.0 150.0C65.0 141.2 67.3 133.0 68.0 125.0C68.7 117.0 64.0 109.5 66.0 102.0C68.0 94.5 76.3 87.3 80.0 80.0C83.7 72.7 87.7 64.7 88.0 58.0C88.3 51.3 85.7 45.0 82.0 40.0C78.3 35.0 67.8 31.3 66.0 28.0C64.2 24.7 68.2 21.7 71.0 20.0C73.8 18.3 78.0 18.5 83.0 18.0Z"/></svg><span class="d-pin" style="left:${mx}%;top:${my}%"><i></i></span></div>
          <div class="d-map-txt"><b>${esc(l.town)}</b><span>${esc(l.district)} District · ${PROVINCE_OF[l.district]} Province</span><a href="/map?district=${encodeURIComponent(l.district)}" class="link">View nearby ads on map →</a></div>
        </div>
        <p class="fine">The exact address is shared by the seller when you contact them.</p>
      </section>

      <section class="d-card safety-mini">
        <h2>${icon('shield')} Stay safe with this deal</h2>
        <ul>${TIPS.slice(0, 3).map(([b, t]) => `<li><b>${b}.</b> ${t}</li>`).join('')}</ul>
        <a href="/how-it-works#safety" class="link">All safety tips →</a>
      </section>
    </div>

    <aside class="detail-side">
      <div class="d-card contact-card">
        <div class="cc-price">${priceTxt}</div>
        <p class="cc-sub">${l.g === 'rent' ? ({ '/day': 'Daily rent', '/week': 'Weekly rent' }[l.per] || 'Monthly rent') : l.per === '/perch' ? 'Price per perch' : 'Asking price'} · Contact the seller directly</p>
        ${l.reserved ? '<p class="reserved-note">Reserved: the seller has a buyer for this item and is not taking new offers.</p>' : ''}
        <button class="btn btn-dark btn-block" id="revealPhone">${icon('phone')} <span>Show phone number</span></button>
        <a class="btn btn-wa btn-block" href="${WA(waText, sellerWa)}" target="_blank" rel="noopener">${icon('chat')} Chat on WhatsApp</a>
        ${canOffer
          ? (l.reserved ? '' : `<button class="btn btn-gold btn-block" id="offerBtn">${icon('tag')} Make an offer</button>`)
          : `<p class="fine center">Offers &amp; bidding are available on Premium ads.</p>`}
        <div class="cc-tools">
          <button class="wish-text${saved ? ' on' : ''}" data-wish="${l.id}" aria-pressed="${saved}">${icon('heart')} <span>${saved ? 'Saved' : 'Save ad'}</span></button>
          ${l.can_share ? `<button id="shareBtn2">${icon('share')} Share</button>` : ''}
          <a href="${WA(`I want to report an ad on Trilink: ${l.id}`)}" target="_blank" rel="noopener">${icon('flag')} Report</a>
        </div>
      </div>

      ${canMessage ? `<form class="d-card msg-card" id="msgForm" novalidate>
        <b>Message the seller</b>
        <label class="f-block"><span class="f-label">Your name</span><input class="input" name="name" required maxlength="80" autocomplete="name" value="${esc(USER?.name || '')}"></label>
        <label class="f-block"><span class="f-label">Mobile number</span><input class="input" name="phone" type="tel" required inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX" value="${esc(USER?.phone || '')}"></label>
        <div class="quick-qs" aria-label="Common questions">${QUICK_QS.map((q, i) => `<button type="button" class="qq"${i > 3 ? ' hidden' : ''}>${q}</button>`).join('')}<button type="button" class="qq-more">+ More questions</button></div>
        <label class="f-block"><span class="f-label">Message</span><textarea class="input" name="message" rows="3" maxlength="4000" data-words="600" placeholder="Is this still available?">Is this still available?</textarea>
          <small class="hint word-count"></small></label>
        <button type="submit" class="btn btn-dark btn-block">Send message</button>
      </form>` : `<div class="d-card msg-card"><b>Contact the seller</b><p class="muted small">Call or WhatsApp the seller using the buttons above. Messaging through Trilink is available on Standard and Premium ads.</p></div>`}

      <div class="d-card seller-card">
        <div class="sc-top">
          <span class="avatar lg">${s.ini}</span>
          <div>
            <b>${esc(s.name)}</b>
            <span>${s.type}${s.verified ? ` · <span class="vbadge">${icon('check')}Verified</span>` : ''}</span>
          </div>
        </div>
        <ul class="sc-facts">
          <li>${icon('user')} Member since ${s.since}</li>
          <li>${icon('doc')} ${s.ads} active ad${s.ads > 1 ? 's' : ''}</li>
          <li>${icon('shield')} ${s.verified ? 'Phone number verified' : 'Phone not verified yet'}</li>
        </ul>
      </div>

      <div class="d-card price-alert">
        <b>${icon('bell')} Get a price drop alert</b>
        <p>Save this ad and we'll tell you if the price goes down.</p>
        <button class="btn btn-outline btn-sm alert-btn" data-wish="${l.id}">${saved ? 'Alert is on' : 'Turn on alert'}</button>
      </div>
    </aside>
  </div>

  <div class="action-bar" role="region" aria-label="Contact seller">
    <div class="ab-price">${priceTxt}</div>
    <a class="btn btn-wa" href="${WA(waText, sellerWa)}" target="_blank" rel="noopener" aria-label="WhatsApp">${icon('chat')}</a>
    <a class="btn btn-gold" href="tel:${esc(sellerTel)}">${icon('phone')} Call</a>
  </div>`;

  /* gallery */
  let gi = 0;
  const show = i => {
    gi = (i + l.photos.length) % l.photos.length;
    const img = $('#gMain');
    img.classList.remove('fade'); void img.offsetWidth; img.classList.add('fade');
    img.src = fullImg(gi);
    img.alt = `${l.title} — photo ${gi + 1}`;
    $('#gCount').textContent = `${gi + 1} / ${l.photos.length}`;
    $$('.g-thumbs button').forEach((b, j) => b.classList.toggle('active', j === gi));
  };
  $$('.g-thumbs button').forEach(b => b.addEventListener('click', () => show(+b.dataset.i)));
  $('.g-nav.prev')?.addEventListener('click', () => show(gi - 1));
  $('.g-nav.next')?.addEventListener('click', () => show(gi + 1));
  let sx = null;
  $('.g-main').addEventListener('touchstart', e => { sx = e.touches[0].clientX; }, { passive: true });
  $('.g-main').addEventListener('touchend', e => {
    if (sx === null || l.photos.length < 2) return;
    const dx = e.changedTouches[0].clientX - sx;
    if (Math.abs(dx) > 40) show(gi + (dx < 0 ? 1 : -1));
    sx = null;
  });

  /* phone reveal */
  $('#revealPhone').addEventListener('click', e => {
    const b = e.currentTarget;
    if (b.dataset.shown) { location.href = `tel:${sellerTel}`; return; }
    b.dataset.shown = '1';
    $('span', b).textContent = `Call ${sellerTel.replace(/^(\d{3})(\d{3})(\d{4})$/, '$1 $2 $3')}`;
  });

  /* share */
  const share = async () => {
    const data = { title: l.title, text: `${l.title} — ${formatPrice(l.price)}`, url: location.href };
    if (navigator.share) { try { await navigator.share(data); } catch { /* cancelled */ } return; }
    try { await navigator.clipboard.writeText(location.href); toast('Link copied'); } catch { toast('Copy the link from the address bar'); }
  };
  $('#shareBtn')?.addEventListener('click', share);
  $('#shareBtn2')?.addEventListener('click', share);

  /* keep the save buttons' labels in sync */
  document.addEventListener('wish:change', ev => {
    if (ev.detail.id !== l.id) return;
    $$('.wish-text span').forEach(sp => { sp.textContent = ev.detail.saved ? 'Saved' : 'Save ad'; });
    $$('.price-alert .alert-btn').forEach(b => { b.textContent = ev.detail.saved ? 'Alert is on' : 'Turn on alert'; });
  });

  /* offer (bidding): amounts only; the buyer needs an account to follow the negotiation */
  const modal = $('#offerModal');
  const of = $('#offerForm');
  $('#offerFor').textContent = `${l.title} · asking ${formatPrice(l.price)}${l.per ? ' ' + l.per : ''}`;
  const ACT = { offer: 'You offered', revised: 'You offered again', countered: 'Seller countered', accepted: 'Accepted', rejected: 'Seller rejected', withdrawn: 'You withdrew', closed: 'Seller closed offers' };
  let mine = null;
  function renderOffer() {
    const o = mine;
    const canOffer = !o || o.can.includes('offer');
    $('#offerFields').hidden = !canOffer;
    $('#offerLabel').textContent = o ? 'Your new offer (LKR)' : 'Your offer (LKR)';
    $('#offerSend').textContent = o ? 'Send new offer' : 'Send offer to seller';
    $('#offerState').innerHTML = o ? `
      <div class="offer-state st-${o.status}">
        <b>${esc(o.label)}</b>
        ${o.status === 'countered' ? `<p>The seller asks for <b>${formatPrice(o.counter)}</b>.</p>` : ''}
        ${o.status === 'agreed' ? `<p>Agreement reached at <b>${formatPrice(o.amount)}</b>. Contact the seller to arrange the next steps.</p>` : ''}
        ${o.status === 'rejected' && !o.can_revise ? '<p>The seller is not taking another offer from you.</p>' : ''}
        <ol class="offer-hist">${o.history.map(h => `<li><span>${h.at}</span>${h.by === 'buyer' && h.action === 'accepted' ? 'You accepted' : ACT[h.action] || h.action}${h.amount ? ` · <b>${formatPrice(h.amount)}</b>` : ''}</li>`).join('')}</ol>
        <div class="offer-acts">
          ${o.can.includes('accept_counter') ? `<button type="button" class="btn btn-gold btn-sm" data-buyer="accept_counter">Accept ${formatPrice(o.counter)}</button>` : ''}
          ${o.can.includes('withdraw') ? '<button type="button" class="btn btn-outline btn-sm" data-buyer="withdraw">Withdraw my offer</button>' : ''}
        </div>
      </div>` : '';
  }
  $('#offerBtn')?.addEventListener('click', async () => {
    if (!USER) { location.href = `/login?next=${encodeURIComponent(location.pathname)}`; return; }
    try { mine = (await api(`/api/listings/${encodeURIComponent(l.id)}/my-offer`)).offer; } catch { mine = null; }
    renderOffer();
    modal.showModal();
  });
  $('#offerState').addEventListener('click', async e => {
    const b = e.target.closest('[data-buyer]'); if (!b) return;
    if (b.dataset.buyer === 'withdraw' && !confirm('Withdraw your offer?')) return;
    b.disabled = true;
    try {
      const res = await api(`/api/my/offers/${mine.id}/buyer`, { method: 'POST', body: { action: b.dataset.buyer } });
      mine = res.offer; renderOffer(); toast(res.message);
    } catch (err) { toast(err.message); b.disabled = false; }
  });
  of.addEventListener('submit', async e => {
    if (e.submitter?.value !== 'send') return;
    e.preventDefault();
    if (!of.amount.value || +of.amount.value < 1) { of.amount.focus(); toast('Please enter your offer.'); return; }
    const btn = e.submitter;
    btn.disabled = true;
    try {
      const res = await api(`/api/listings/${encodeURIComponent(l.id)}/offers`, {
        method: 'POST', body: { amount: of.amount.value, name: of.name.value, phone: of.phone.value },
      });
      mine = res.offer; of.amount.value = ''; renderOffer();
      toast(res.message);
    } catch (err) {
      showErrors(of, err);
    } finally {
      btn.disabled = false;
    }
  });

  $('.quick-qs .qq-more')?.addEventListener('click', e => { $$('.quick-qs .qq[hidden]').forEach(q => { q.hidden = false; }); e.currentTarget.remove(); });
  /* message box: tap a common question to add it */
  $$('.quick-qs .qq').forEach(q => q.addEventListener('click', () => {
    const t = $('#msgForm textarea[name=message]');
    const cur = t.value.trim();
    t.value = !cur || cur === 'Is this still available?' && q.textContent !== cur ? q.textContent : cur.includes(q.textContent) ? cur : `${cur}\n${q.textContent}`;
    t.dispatchEvent(new Event('input'));
    t.focus();
  }));

  /* 600-word limit on messages and offers, with a live count */
  $$('textarea[data-words]').forEach(t => {
    const max = +t.dataset.words, out = t.closest('label').querySelector('.word-count');
    const upd = () => {
      const n = (t.value.trim().match(/\S+/g) || []).length;
      if (out) { out.textContent = `${n} / ${max} words`; out.style.color = n > max ? '#c62828' : ''; }
      t.setCustomValidity(n > max ? `Please keep it under ${max} words.` : '');
    };
    t.addEventListener('input', upd); upd();
  });

  /* message the seller (Standard and Premium ads) */
  $('#msgForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    const f = e.target;
    if (!f.checkValidity()) { f.reportValidity(); return; }
    const btn = $('button[type=submit]', f);
    btn.disabled = true;
    try {
      const res = await api(`/api/listings/${encodeURIComponent(l.id)}/inquiries`, {
        method: 'POST', body: { type: 'inquiry', name: f.name.value, phone: f.phone.value, message: f.message.value },
      });
      f.reset();
      toast(res.message);
    } catch (err) {
      showErrors(f, err);
    } finally {
      btn.disabled = false;
    }
  });

  /* similar ads */
  const similar = PAGE_DATA.similar || [];
  if (similar.length) {
    $('#similarSection').hidden = false;
    $('#similar').innerHTML = similar.map(cardHTML).join('');
    $('#similarMore').href = `/ads?type=${l.g}`;
  }
}
