(() => {
  const loader = document.getElementById('preloader');
  const started = performance.now();
  let dismissed = false;
  document.documentElement.classList.add('is-loading');
  const dismiss = () => {
    if (dismissed) return;
    dismissed = true;
    document.documentElement.classList.remove('is-loading');
    loader.classList.add('is-finished');
    setTimeout(() => loader.remove(), 650);
  };
  const ready = () => setTimeout(dismiss, Math.max(0, 1400 - (performance.now() - started)));
  if (document.readyState === 'complete') ready();
  else window.addEventListener('load', ready, { once: true });
  setTimeout(dismiss, 4500);
  window.addEventListener('pageshow', event => { if (event.persisted) dismiss(); });
})();
