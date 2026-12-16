/* Login / register with a 6-digit code sent by email (or SMS when the site switches to SMS) */

// only same-site paths are allowed after login (no redirects to other websites)
const NEXT = (n => (n && n.startsWith('/') && !n.startsWith('//') ? n : '/my-ads'))(qs.get('next'));
if (USER) location.replace(NEXT);
// came from Post Free Ad: say why, and open Register for new visitors
if (NEXT.startsWith('/post-ad')) $('#postNote').hidden = false;

let mode = 'login';
let target = '';
const FIELD = BOOT.auth === 'sms' ? 'phone' : 'email';
const WHAT = FIELD === 'email' ? 'email address' : 'mobile number';
const pf = $('#phoneForm'), cf = $('#codeForm');

$('#authTabs').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  mode = b.dataset.mode;
  $$('#authTabs button').forEach(x => x.classList.toggle('active', x === b));
  $('#authTitle').textContent = mode === 'login' ? 'Welcome back' : 'Create your account';
  $('#authSub').textContent = mode === 'login' ? `Log in with your ${WHAT}. We'll send you a one-time code.` : `Register free with your ${WHAT}. No password needed.`;
  $('#nameField').hidden = mode === 'login';
  pf.name.required = mode === 'register';
  pf.hidden = false; cf.hidden = true;
});
if (qs.get('mode') === 'register') $('#authTabs [data-mode="register"]').click();

let tick;
function startTimer(seconds) {
  let s = seconds;
  const btn = $('#resend');
  btn.disabled = true;
  btn.innerHTML = `Resend in <span id="timer">${s}</span>s`;
  clearInterval(tick);
  tick = setInterval(() => {
    s--;
    $('#timer') && ($('#timer').textContent = s);
    if (s <= 0) { clearInterval(tick); btn.disabled = false; btn.textContent = 'Resend code'; }
  }, 1000);
}

async function sendCode() {
  const btn = $('button[type=submit]', pf);
  btn.disabled = true;
  try {
    const res = await api('/api/auth/otp', { method: 'POST', body: { [FIELD]: pf[FIELD].value, name: pf.name.value, mode } });
    target = res.target;
    $('#sentTo').textContent = FIELD === 'email' ? target : '+94 ' + target.slice(1).replace(/^(\d{2})(\d{3})(\d{4})$/, '$1 $2 $3');
    $('#codeHint').textContent = FIELD === 'email' ? "Check your inbox. If it is not there, look in Spam or Promotions." : '';
    pf.hidden = true; cf.hidden = false;
    boxes.forEach(b => { b.value = ''; });
    boxes[0].focus();
    startTimer(res.resend_in || 30);
  } catch (err) {
    // a new address needs a name: switch to "Register"
    if (err.errors?.name && mode === 'login') {
      $('#authTabs [data-mode="register"]').click();
      pf.name.focus();
      toast("We don't have an account with that address yet. Add your name to register.");
    } else if (mode === 'register' && /already registered/.test(err.errors?.[FIELD]?.[0] || '')) {
      // this address already has an account: go to "Log in" with it filled in
      $('#authTabs [data-mode="login"]').click();
      $$('.f-msg', pf).forEach(x => x.remove());
      (pf[FIELD].closest('.f-block, .f') || pf[FIELD]).insertAdjacentHTML('afterend', `<p class="f-msg">${esc(err.errors[FIELD][0])} Tap "Send code" to log in.</p>`);
      toast(err.errors[FIELD][0]);
      $('button[type=submit]', pf).focus();
    } else {
      showErrors(pf, err);
    }
  } finally {
    btn.disabled = false;
  }
}

pf.addEventListener('submit', e => {
  e.preventDefault();
  const bad = $$('.input', pf).find(x => !x.closest('[hidden]') && !x.checkValidity());
  if (bad) { bad.reportValidity(); return; }
  sendCode();
});
$('#resend').addEventListener('click', () => { pf.hidden = false; cf.hidden = true; sendCode(); });
$('#changeNumber').addEventListener('click', () => { cf.hidden = true; pf.hidden = false; });

/* OTP boxes: auto-advance, backspace, paste, auto-submit */
const boxes = $$('#otp input');
boxes.forEach((b, i) => {
  b.addEventListener('input', () => {
    b.value = b.value.replace(/\D/g, '').slice(-1);
    if (b.value && boxes[i + 1]) boxes[i + 1].focus();
    if (boxes.every(x => x.value)) cf.requestSubmit();
  });
  b.addEventListener('keydown', e => { if (e.key === 'Backspace' && !b.value && boxes[i - 1]) boxes[i - 1].focus(); });
  b.addEventListener('paste', e => {
    const d = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6);
    if (!d) return;
    e.preventDefault();
    d.split('').forEach((c, j) => { if (boxes[j]) boxes[j].value = c; });
    boxes[Math.min(d.length, 5)].focus();
    if (d.length === 6) cf.requestSubmit();
  });
});

cf.addEventListener('submit', async e => {
  e.preventDefault();
  const code = boxes.map(b => b.value).join('');
  if (code.length !== 6) { toast('Enter all 6 digits'); return; }
  const btn = $('button[type=submit]', cf);
  btn.disabled = true;
  try {
    const res = await api('/api/auth/verify', { method: 'POST', body: { [FIELD]: target, code, saved: Wish.ids() } });
    toast('Logged in');
    location.href = res.user?.agent && !qs.get('next') ? '/agent' : NEXT; // agents land on their dashboard
  } catch (err) {
    toast(err.errors?.code?.[0] || err.message);
    boxes.forEach(b => { b.value = ''; });
    boxes[0].focus();
  } finally {
    btn.disabled = false;
  }
});
