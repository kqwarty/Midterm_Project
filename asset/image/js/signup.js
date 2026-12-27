/* ===== signup page script (needs js/common.js loaded first) ===== */
(() => {
  'use strict';
  const { $, $$, store, flash, session, users, USERS_KEY, normalize, isEmail, isPhone, isContact, passwordIssue, toast, go, withLoading, setError, setOk, clearState, liveClear, strengthMeter } = window.PT;
  function signupPage() {
    const form = $('#signupForm');
    liveClear(form);
    strengthMeter($('#password'));
    const terms = $('#terms');
    terms.addEventListener('change', () => $('.check', form).classList.remove('invalid'));

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const u = $('#username'), c = $('#contact'), p = $('#password'), p2 = $('#confirm');
      let ok = true;

      if (u.value.trim().length < 3) ok = setError(u, 'Username must be at least 3 characters.');
      else setOk(u);

      if (!isContact(c.value)) ok = setError(c, 'Enter a valid phone number or email address.') && ok;
      else if (users().some(x => normalize(x.contact) === normalize(c.value))) ok = setError(c, 'An account with this email/phone already exists.') && ok;
      else setOk(c);

      const issue = passwordIssue(p.value);
      if (issue) ok = setError(p, issue) && ok; else setOk(p);

      if (p2.value !== p.value || !p2.value) ok = setError(p2, 'Passwords do not match.') && ok;
      else setOk(p2);

      if (!terms.checked) { const chk = $('.check', form); chk.classList.remove('invalid'); void chk.offsetWidth; chk.classList.add('invalid'); ok = false; toast('Please accept the terms and Privacy Policy.', 'error'); }

      if (!ok) return;
      withLoading($('#signupBtn'), 1000, () => {
        const list = users();
        list.push({ username: u.value.trim(), contact: normalize(c.value), password: p.value });
        store.set(USERS_KEY, list);
        flash.set('Account created! You can log in now.', 'ok');
        go('index.php');
      });
    });
    $$('[data-social]').forEach(b => b.addEventListener('click', () => toast(`${b.dataset.social} sign-up is a demo button.`)));
  }

  document.addEventListener('DOMContentLoaded', signupPage);
})();
