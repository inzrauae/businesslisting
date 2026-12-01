/* Contact page — POST /api/contact */

$('#waCard').href = WA('Hi Trilink, I have a question.');

const cf = $('#contactForm');
const syncTopic = () => { $('#adIdField').hidden = cf.topic.value !== 'report'; };
if (qs.get('topic') && [...cf.topic.options].some(o => o.value === qs.get('topic'))) cf.topic.value = qs.get('topic');
if (qs.get('ad')) cf.adId.value = qs.get('ad');
if (USER) { cf.name.value = USER.name || ''; cf.phone.value = USER.phone || ''; }
syncTopic();
cf.topic.addEventListener('change', syncTopic);

cf.addEventListener('submit', async e => {
  e.preventDefault();
  const bad = $$('.input', cf).find(x => !x.closest('[hidden]') && !x.checkValidity());
  if (bad) { bad.reportValidity(); return; }
  const btn = $('button[type=submit]', cf);
  btn.disabled = true;
  btn.textContent = 'Sending…';
  try {
    const res = await api('/api/contact', {
      method: 'POST',
      body: {
        name: cf.name.value, phone: cf.phone.value, topic: cf.topic.value,
        adId: $('#adIdField').hidden ? '' : cf.adId.value, msg: cf.msg.value, website: cf.website.value,
      },
    });
    cf.innerHTML = `<div class="success"><span class="success-ico">${icon('check')}</span><h2>Message sent</h2><p class="muted">${esc(res.message)}</p>
      <div class="success-actions"><a class="btn btn-wa" href="${WA('Hi Trilink, I just sent a message on your website.')}" target="_blank" rel="noopener">Need it faster? WhatsApp us</a></div></div>`;
  } catch (err) {
    showErrors(cf, err);
    btn.disabled = false;
    btn.textContent = 'Send message';
  }
});
