/* ===== PaTealawa Milk Tea — Shared helpers (all pages) ===== */
(() => {
  'use strict';

  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* ---------- tiny storage helpers (demo only: no real backend) ---------- */
  const store = {
    get(k, d) { try { const v = JSON.parse(localStorage.getItem(k)); return v ?? d; } catch { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} }
  };
  const flash = {
    set(msg, type = '') { try { sessionStorage.setItem('pt_flash', JSON.stringify({ msg, type })); } catch {} },
    take() { try { const v = JSON.parse(sessionStorage.getItem('pt_flash')); sessionStorage.removeItem('pt_flash'); return v; } catch { return null; } }
  };
  const session = {
    get(k) { try { return sessionStorage.getItem(k); } catch { return null; } },
    set(k, v) { try { sessionStorage.setItem(k, v); } catch {} }
  };

  const USERS_KEY = 'pt_users';
  const users = () => {
    let list = store.get(USERS_KEY, null);
    if (!list) {
      list = [{ username: 'demo', contact: 'demo@patealawa.com', password: 'Milktea123' }];
      store.set(USERS_KEY, list);
    }
    return list;
  };
  const normalize = (v) => {
    v = v.trim();
    return v.includes('@') ? v.toLowerCase() : v.replace(/[\s\-()]/g, '');
  };

  /* ---------- validators ---------- */
  const isEmail = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);
  const isPhone = (v) => /^(\+?63|0)?9\d{9}$/.test(v.replace(/[\s\-()]/g, ''));
  const isContact = (v) => isEmail(v.trim()) || isPhone(v);
  const passwordIssue = (v) => {
    if (v.length < 8) return 'Use at least 8 characters.';
    if (!/[A-Za-z]/.test(v) || !/\d/.test(v)) return 'Include both letters and numbers.';
    return '';
  };

  /* ---------- icons ---------- */
  const ICONS = {
    back: '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M28 16H5M13 8L5 16l8 8"/></svg>',
    fb: '<svg viewBox="0 0 48 48"><defs><linearGradient id="fbg" x1="50%" y1="0" x2="50%" y2="100%"><stop offset="0" stop-color="#18acfe"/><stop offset="1" stop-color="#0163e0"/></linearGradient></defs><circle cx="24" cy="24" r="24" fill="url(#fbg)"/><path fill="#fff" d="M26.6 48V30.6h5.8l.9-6.8h-6.7v-4.3c0-2 .6-3.3 3.4-3.3h3.5v-6.1c-.6-.1-2.7-.3-5.1-.3-5.1 0-8.6 3.1-8.6 8.800v5h-5.8v6.800h5.800V48z"/></svg>',
    google: '<svg viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.100 3.600l6.800-6.800C35.800 2.400 30.300 0 24 0 14.600 0 6.500 5.400 2.600 13.200l7.900 6.200C12.400 13.700 17.700 9.500 24 9.500z"/><path fill="#4285F4" d="M46.500 24.500c0-1.600-.1-3.100-.4-4.500H24v9h12.700c-.6 3-2.300 5.500-4.800 7.200l7.600 5.900c4.400-4.100 7-10.100 7-17.600z"/><path fill="#FBBC05" d="M10.500 28.600A14.500 14.500 0 0 1 9.500 24c0-1.600.3-3.200.8-4.600l-7.900-6.200A24 24 0 0 0 0 24c0 3.900.9 7.500 2.600 10.800l7.900-6.200z"/><path fill="#34A853" d="M24 48c6.500 0 11.900-2.100 15.900-5.800l-7.600-5.900c-2.100 1.400-4.900 2.300-8.300 2.300-6.300 0-11.600-4.200-13.500-9.900l-7.900 6.200C6.500 42.600 14.600 48 24 48z"/></svg>',
    eyeOff: '<svg class="eye-off" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 16s5-9 14-9 14 9 14 9-5 9-14 9S2 16 2 16z"/><circle cx="16" cy="16" r="4.2"/><path d="M5 27L27 5"/></svg>',
    eyeOpen: '<svg class="eye-open" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 16s5-9 14-9 14 9 14 9-5 9-14 9S2 16 2 16z"/><circle cx="16" cy="16" r="4.2"/></svg>',
    tick: '<svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12.500l5 5L20 6.500"/></svg>'
  };

  function mountIcons() {
    $$('[data-icon]').forEach(el => { el.innerHTML = ICONS[el.dataset.icon] || ''; });
    $$('.pw-toggle').forEach(btn => {
      btn.innerHTML = ICONS.eyeOff + ICONS.eyeOpen;
      btn.setAttribute('aria-label', 'Show password');
      btn.addEventListener('click', () => {
        const input = btn.closest('.input-wrap').querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.classList.toggle('showing', show);
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
    });
  }

  /* ---------- toast ---------- */
  function toast(msg, type = '') {
    let area = $('.toast-area');
    if (!area) { area = document.createElement('div'); area.className = 'toast-area'; area.setAttribute('role', 'status'); document.body.appendChild(area); }
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.textContent = msg;
    area.appendChild(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 320); }, 3200);
  }

  /* ---------- background bubbles ---------- */
  function bubbles() {
    const wrap = document.createElement('div');
    wrap.className = 'bubbles';
    for (let i = 0; i < 16; i++) {
      const b = document.createElement('span');
      const size = 10 + Math.random() * 34;
      b.className = 'bubble';
      b.style.cssText = `width:${size}px;height:${size}px;left:${Math.random() * 100}%;` +
        `animation-duration:${9 + Math.random() * 12}s;animation-delay:${-Math.random() * 18}s;` +
        `--drift:${(Math.random() * 80 - 40).toFixed(0)}px`;
      wrap.appendChild(b);
    }
    document.body.prepend(wrap);
  }

  /* ---------- page transitions ---------- */
  function go(url) {
    const card = $('.card');
    if (card) card.classList.add('leaving');
    setTimeout(() => { window.location.href = url; }, 280);
  }
  function wireNav() {
    document.addEventListener('click', (e) => {
      const a = e.target.closest('a[data-nav]');
      if (!a || e.metaKey || e.ctrlKey) return;
      e.preventDefault();
      go(a.getAttribute('href'));
    });
  }

  /* ---------- button ripple + loading ---------- */
  function wireRipple() {
    document.addEventListener('pointerdown', (e) => {
      const btn = e.target.closest('.btn');
      if (!btn) return;
      const r = btn.getBoundingClientRect();
      const size = Math.max(r.width, r.height);
      const s = document.createElement('span');
      s.className = 'ripple';
      s.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX - r.left - size / 2}px;top:${e.clientY - r.top - size / 2}px`;
      btn.appendChild(s);
      setTimeout(() => s.remove(), 650);
    });
  }
  function withLoading(btn, ms, done) {
    const label = btn.dataset.label || btn.textContent.trim();
    btn.dataset.label = label;
    btn.disabled = true;
    btn.classList.add('loading');
    btn.firstChild.textContent = 'PLEASE WAIT';
    setTimeout(() => {
      btn.disabled = false;
      btn.classList.remove('loading');
      btn.firstChild.textContent = label;
      done();
    }, ms);
  }

  /* ---------- field helpers ---------- */
  function setError(input, msg) {
    const field = input.closest('.field');
    field.classList.add('invalid');
    field.classList.remove('valid');
    const err = $('.error', field);
    if (err) err.textContent = msg;
    field.classList.remove('shake'); void field.offsetWidth; field.classList.add('shake');
    return false;
  }
  function setOk(input) {
    const field = input.closest('.field');
    field.classList.remove('invalid');
    field.classList.add('valid');
    return true;
  }
  function clearState(input) {
    const field = input.closest('.field');
    field.classList.remove('invalid', 'valid', 'shake');
  }
  function liveClear(form) {
    $$('input', form).forEach(i => i.addEventListener('input', () => clearState(i)));
  }

  /* ---------- strength meter ---------- */
  function strengthMeter(input) {
    const bar = $('.strength span', input.closest('.field'));
    const label = $('.strength-label', input.closest('.field'));
    if (!bar) return;
    const levels = [
      { w: 8,   c: '#c0392b', t: 'Too weak' },
      { w: 30,  c: '#e67e22', t: 'Weak' },
      { w: 55,  c: '#f1c40f', t: 'Okay' },
      { w: 80,  c: '#7bb83d', t: 'Good' },
      { w: 100, c: '#17a300', t: 'Strong' }
    ];
    input.addEventListener('input', () => {
      const v = input.value;
      if (!v) { bar.style.width = '0'; label.textContent = ''; return; }
      let score = 0;
      if (v.length >= 8) score++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      const lvl = levels[v.length < 6 ? Math.min(score, 1) : score];
      bar.style.width = lvl.w + '%';
      bar.style.background = lvl.c;
      label.textContent = lvl.t;
    });
  }

  /* ---------- shared boot + public API ---------- */
  window.PT = { $, $$, store, flash, session, users, USERS_KEY, normalize, isEmail, isPhone, isContact, passwordIssue, toast, go, withLoading, setError, setOk, clearState, liveClear, strengthMeter };
  document.addEventListener('DOMContentLoaded', () => {
    bubbles();
    mountIcons();
    wireNav();
    wireRipple();
  });
})();
