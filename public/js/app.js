/* KasirKu — skrip global: tema, navigasi mobile, dialog, konfirmasi, toast */
(function () {
  'use strict';

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const KK = (window.KK = window.KK || {});

  KK.rupiah = (n) => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
  KK.esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- Tema terang / gelap ---------- */
  const root = document.documentElement;
  const storedTheme = () => { try { return localStorage.getItem('kk.theme'); } catch (e) { return null; } };
  KK.setTheme = (t) => {
    root.dataset.theme = t;
    try { localStorage.setItem('kk.theme', t); } catch (e) { /* abaikan */ }
  };
  $$('[data-theme-toggle]').forEach((btn) =>
    btn.addEventListener('click', () => KK.setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'))
  );
  if (!storedTheme() && window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener?.('change', (e) => {
      if (!storedTheme()) root.dataset.theme = e.matches ? 'dark' : 'light';
    });
  }

  /* ---------- Sidebar mobile ---------- */
  const closeNav = () => document.body.classList.remove('nav-open');
  $$('[data-nav-toggle]').forEach((b) => b.addEventListener('click', () => document.body.classList.toggle('nav-open')));
  $$('.sidebar a').forEach((a) => a.addEventListener('click', closeNav));
  $('.scrim')?.addEventListener('click', () => { closeNav(); document.body.classList.remove('cart-open'); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { closeNav(); document.body.classList.remove('cart-open'); }
  });

  /* ---------- Toast ---------- */
  const ICONS = {
    success: '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>',
    error: '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4 2.5 20h19z"/><path d="M12 10v4M12 17.5v.01"/></svg>',
  };
  KK.toast = (message, type = 'success') => {
    let box = $('#toasts');
    if (!box) {
      box = document.createElement('div');
      box.id = 'toasts';
      box.className = 'toasts';
      box.setAttribute('role', 'status');
      box.setAttribute('aria-live', 'polite');
      document.body.appendChild(box);
    }
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.innerHTML = (ICONS[type] || '') + '<span>' + KK.esc(message) + '</span>';
    box.appendChild(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, type === 'error' ? 5200 : 3200);
  };

  /* ---------- Dialog ---------- */
  KK.open = (id) => { const d = typeof id === 'string' ? document.getElementById(id) : id; if (d && !d.open) d.showModal(); return d; };
  KK.close = (id) => { const d = typeof id === 'string' ? document.getElementById(id) : id; if (d && d.open) d.close(); };

  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open]');
    if (opener) { e.preventDefault(); KK.open(opener.dataset.open); return; }
    const closer = e.target.closest('[data-close]');
    if (closer) { e.preventDefault(); KK.close(closer.closest('dialog')); return; }
    if (e.target instanceof HTMLDialogElement && e.target.open) {
      // klik di area backdrop
      const r = e.target.getBoundingClientRect();
      const inside = e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
      if (!inside) e.target.close();
    }
  });

  /* ---------- Konfirmasi (pengganti confirm() bawaan browser) ---------- */
  let confirmDlg;
  KK.confirm = (message, opts = {}) => new Promise((resolve) => {
    if (!confirmDlg) {
      confirmDlg = document.createElement('dialog');
      confirmDlg.className = 'sm';
      confirmDlg.innerHTML =
        '<div class="dlg-head"><h3 data-t></h3></div>' +
        '<div class="dlg-body"><p data-m class="muted"></p><div data-x></div></div>' +
        '<div class="dlg-foot"><button type="button" class="btn btn-ghost" data-no>Batal</button>' +
        '<button type="button" class="btn" data-yes></button></div>';
      document.body.appendChild(confirmDlg);
    }
    const d = confirmDlg;
    $('[data-t]', d).textContent = opts.title || 'Konfirmasi';
    $('[data-m]', d).textContent = message;
    const yes = $('[data-yes]', d);
    yes.textContent = opts.ok || 'Ya, lanjutkan';
    yes.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
    const done = (v) => { d.removeEventListener('close', onClose); d.close(); resolve(v); };
    const onClose = () => resolve(false);
    $('[data-no]', d).onclick = () => done(false);
    yes.onclick = () => done(true);
    d.addEventListener('close', onClose, { once: true });
    d.showModal();
    yes.focus();
  });

  document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;

    const msg = form.dataset.confirm;
    if (msg && !form.dataset.confirmed) {
      e.preventDefault();
      const ok = await KK.confirm(msg, {
        title: form.dataset.confirmTitle || 'Konfirmasi',
        ok: form.dataset.confirmOk || 'Ya, lanjutkan',
        danger: form.dataset.confirmDanger !== undefined,
      });
      if (ok) { form.dataset.confirmed = '1'; form.requestSubmit(); }
      return;
    }

    // Cegah klik ganda pada tombol kirim
    if (form.method.toLowerCase() === 'post' && !form.hasAttribute('data-no-lock')) {
      setTimeout(() => {
        if (e.defaultPrevented) return;
        $$('button[type=submit]', form).forEach((b) => { b.disabled = true; });
      }, 0);
    }
  });
  window.addEventListener('pageshow', () => {
    $$('form button[type=submit]:disabled').forEach((b) => { b.disabled = false; });
    $$('form[data-confirmed]').forEach((f) => delete f.dataset.confirmed);
  });

  /* ---------- Tampil/sembunyikan password ---------- */
  $$('[data-pw-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement.querySelector('input');
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      btn.classList.toggle('on', show);
    });
  });

  /* ---------- Pesan flash dari server ---------- */
  const flash = $('#flash-data');
  if (flash) {
    try {
      const f = JSON.parse(flash.textContent);
      if (f.success) KK.toast(f.success, 'success');
      if (f.error) KK.toast(f.error, 'error');
    } catch (e) { /* abaikan */ }
  }
})();
