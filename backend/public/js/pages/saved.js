/* Saved ads — from the account when logged in, otherwise from this device */

async function renderSaved() {
  const grid = $('#savedGrid');
  const ids = Wish.ids();
  if (!ids.length) {
    grid.innerHTML = emptyState('No saved ads yet', 'Tap the heart on any ad to save it here and compare later.', '<a class="btn btn-gold" href="/ads">Browse ads</a>');
    $('#savedSub').textContent = USER ? 'Ads you save are kept in your account.' : 'Ads you save are kept on this device.';
    return;
  }
  grid.innerHTML = '<div class="loading-row"><span></span><span></span><span></span></div>';
  try {
    const res = USER ? await api('/api/saved') : await api(`/api/listings/by-refs?refs=${encodeURIComponent(ids.join(','))}`);
    const ads = res.data;
    $('#savedSub').textContent = `${ads.length} saved ad${ads.length === 1 ? '' : 's'} · ${USER ? 'kept in your account' : 'kept on this device'}`;
    grid.innerHTML = ads.length ? ads.map(cardHTML).join('')
      : emptyState('Your saved ads have ended', 'The ads you saved are no longer live.', '<a class="btn btn-gold" href="/ads">Browse ads</a>');
  } catch (err) {
    grid.innerHTML = emptyState('Could not load saved ads', err.message);
  }
}

if (USER) $('.alert-banner')?.remove();
renderSaved();
document.addEventListener('wish:change', e => { if (!e.detail.saved) setTimeout(renderSaved, 300); });
