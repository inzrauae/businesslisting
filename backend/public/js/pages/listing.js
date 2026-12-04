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
  const waText = `Hi, I'm interested in your ad on Trilink Holdings: ${l.title} (Ad ${l.id})`;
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
            <button class="g-btn" id="shareBtn" aria-label="Share ad">${icon('share')}</button>
          </div>
          ${l.photos.length > 1 ? `<button class="g-nav prev" aria-label="Previous photo">${icon('arrowL')}</button><button class="g-nav next" aria-label="Next photo">${icon('arrowR')}</button>` : ''}
          <span class="g-count" id="gCount">1 / ${l.photos.length}</span>
        </div>
        ${l.photos.length > 1 ? `<div class="g-thumbs">${l.photos.map((p, i) => `<button class="${i ? '' : 'active'}" data-i="${i}" aria-label="Photo ${i + 1}"><img src="${esc(thumbImg(i))}" alt="" loading="lazy"></button>`).join('')}</div>` : ''}
      </div>

      <div class="d-card d-head">
        <div class="d-meta">${icon('pin')} ${esc(l.town)}, ${esc(l.district)} <span>·</span> ${icon('clock')} Posted ${ago(l.days)} <span>·</span> Ad ID ${l.id}</div>
        <h1>${esc(l.title)}</h1>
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

      <section class="d-card">
        <h2>Location</h2>
        <div class="d-map">
          <svg viewBox="0 0 300 420" class="sl-map"><path d="M128 18c14-6 30 2 38 16 10 18 22 30 34 52 14 26 34 52 46 86 12 34 20 66 14 100-6 34-24 62-50 82-24 18-54 30-84 28-26-2-46-18-58-40-14-24-22-52-30-80-8-30-10-62-6-94 4-28 12-56 26-82 14-26 34-54 70-68z"/></svg>
          <span class="d-pin" style="left:${mx}%;top:${my}%"><i></i></span>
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
        <p class="cc-sub">${l.g === 'rent' ? ({ '/day': 'Daily rent', '/week': 'Weekly rent' }[l.per] || 'Monthly rent') : 'Asking price'} · Contact the seller directly</p>
        <button class="btn btn-dark btn-block" id="revealPhone">${icon('phone')} <span>Show phone number</span></button>
        <a class="btn btn-wa btn-block" href="${WA(waText, sellerWa)}" target="_blank" rel="noopener">${icon('chat')} Chat on WhatsApp</a>
        ${canOffer
          ? `<button class="btn btn-gold btn-block" id="offerBtn">${icon('tag')} Make an offer</button>`
          : `<p class="fine center">Offers &amp; negotiation are available on Premium ads.</p>`}
        <div class="cc-tools">
          <button class="wish-text${saved ? ' on' : ''}" data-wish="${l.id}" aria-pressed="${saved}">${icon('heart')} <span>${saved ? 'Saved' : 'Save ad'}</span></button>
          <button id="shareBtn2">${icon('share')} Share</button>
          <a href="${WA(`I want to report an ad on Trilink: ${l.id}`)}" target="_blank" rel="noopener">${icon('flag')} Report</a>
        </div>
      </div>

      ${canMessage ? `<form class="d-card msg-card" id="msgForm" novalidate>
        <b>Message the seller</b>
        <label class="f-block"><span class="f-label">Your name</span><input class="input" name="name" required maxlength="80" autocomplete="name" value="${esc(USER?.name || '')}"></label>
        <label class="f-block"><span class="f-label">Mobile number</span><input class="input" name="phone" type="tel" required inputmode="tel" autocomplete="tel" placeholder="07X XXX XXXX" value="${esc(USER?.phone || '')}"></label>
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
  $('#shareBtn').addEventListener('click', share);
  $('#shareBtn2').addEventListener('click', share);

  /* keep the save buttons' labels in sync */
  document.addEventListener('wish:change', ev => {
    if (ev.detail.id !== l.id) return;
    $$('.wish-text span').forEach(sp => { sp.textContent = ev.detail.saved ? 'Saved' : 'Save ad'; });
    $$('.price-alert .alert-btn').forEach(b => { b.textContent = ev.detail.saved ? 'Alert is on' : 'Turn on alert'; });
  });

  /* offer */
  const modal = $('#offerModal');
  $('#offerFor').textContent = `${l.title} · asking ${formatPrice(l.price)}`;
  $('#offerBtn')?.addEventListener('click', () => modal.showModal());
  $('#offerForm').addEventListener('submit', async e => {
    if (e.submitter?.value !== 'send') return;
    e.preventDefault();
    const f = e.target;
    if (!f.checkValidity()) { f.reportValidity(); return; }
    const btn = e.submitter;
    btn.disabled = true;
    try {
      const res = await api(`/api/listings/${encodeURIComponent(l.id)}/inquiries`, {
        method: 'POST',
        body: { type: 'offer', amount: f.amount.value, name: f.name.value, phone: f.phone.value, message: f.msg.value },
      });
      modal.close();
      f.reset();
      toast(res.message);
    } catch (err) {
      showErrors(f, err);
    } finally {
      btn.disabled = false;
    }
  });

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
