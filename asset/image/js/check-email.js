/* ===== check-email page script (needs js/common.js loaded first) ===== */
(() => {
  'use strict';
  const { $, $$, store, flash, session, users, USERS_KEY, normalize, isEmail, isPhone, isContact, passwordIssue, toast, go, withLoading, setError, setOk, clearState, liveClear, strengthMeter } = window.PT;
  function checkEmailPage() {
    const target = session.get('pt_reset_target');
    const out = $('#target');
    if (target && out) {
      if (target.includes('@')) {
        const [n, d] = target.split('@');
        out.textContent = n.slice(0, 2) + '***@' + d;
      } else {
        out.textContent = '*** *** ' + target.slice(-3);
      }
    }
    const resend = $('#resend');
    let timer = null;
    const cooldown = (s) => {
      resend.disabled = true;
      clearInterval(timer);
      timer = setInterval(() => {
        s--;
        if (s <= 0) { clearInterval(timer); resend.disabled = false; resend.textContent = 'Resend link'; }
        else resend.textContent = `Resend in ${s}s`;
      }, 1000);
      resend.textContent = `Resend in ${s}s`;
    };
    cooldown(30);
    resend.addEventListener('click', () => { toast('A new reset link was sent.', 'ok'); cooldown(30); });
  }

  document.addEventListener('DOMContentLoaded', checkEmailPage);
})();
