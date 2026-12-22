/* Titik Jemput Space — Mina, chatbot barista virtual bergaya visual novel */
(function () {
  'use strict';

  const root = document.querySelector('[data-vn-chat]');
  if (!root) return;

  const KK = window.KK || {};
  const $ = (s, r = root) => r.querySelector(s);
  const $$ = (s, r = root) => Array.from(r.querySelectorAll(s));
  const money = (n) => (KK.rupiah ? KK.rupiah(n) : 'Rp ' + (Math.round(Number(n)) || 0).toLocaleString('id-ID'));
  const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const els = {
    fab: $('#vnFab'),
    panel: $('#vnPanel'),
    sprite: $('#vnSprite'),
    dialog: $('#vnDialog'),
    text: $('#vnText'),
    typing: $('#vnTyping'),
    recs: $('#vnRecs'),
    thread: $('#vnThread'),
    quick: $('#vnQuick'),
    form: $('#vnForm'),
    input: $('#vnInput'),
    send: $('#vnSend'),
    close: $('[data-vn-close]'),
  };
  if (!els.fab || !els.panel || !els.sprite || !els.form) return;

  const sendUrl = root.dataset.sendUrl || '/chatbot/send';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const spriteExt = root.dataset.spriteExt || 'svg';
  const spriteBase = root.dataset.spriteBase || '/images/barista/';
  const greeting = (els.text?.textContent || '').trim();
  const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;

  let history = [];
  let busy = false;
  let opened = false;
  let greeted = false;
  let typeTimer = null;
  let fullText = '';
  let closeTimer = null;
  let currentExpression = 'normal';

  /* ---------- Ekspresi karakter ---------- */
  function spriteSrc(expression) {
    return spriteBase + expression + '.' + spriteExt;
  }

  function setExpression(expression) {
    if (!['normal', 'happy', 'thinking'].includes(expression)) expression = 'normal';
    currentExpression = expression;

    const img = els.sprite;
    const next = spriteSrc(expression);
    if (img.dataset.expression === expression && img.getAttribute('src') === next) return;

    img.dataset.expression = expression;
    img.onerror = () => {
      img.onerror = null;
      img.src = spriteBase + expression + '.svg';
    };
    img.src = next;

    if (!reduceMotion) {
      img.classList.remove('is-pop');
      void img.offsetWidth;
      img.classList.add('is-pop');
    }
    root.dataset.expression = expression;
  }

  /* ---------- Efek mengetik ---------- */
  function stopTyping() {
    if (typeTimer) {
      clearTimeout(typeTimer);
      typeTimer = null;
    }
    els.text?.classList.remove('is-typing');
  }

  function finishTyping() {
    if (typeTimer) {
      clearTimeout(typeTimer);
      typeTimer = null;
      if (els.text) els.text.textContent = fullText;
    }
    els.text?.classList.remove('is-typing');
  }

  function typeText(text) {
    const value = String(text ?? '').trim();
    if (!els.text) return;
    stopTyping();
    fullText = value;

    if (!value) {
      els.text.textContent = '';
      return;
    }

    if (reduceMotion) {
      els.text.textContent = value;
      return;
    }

    els.text.textContent = '';
    els.text.classList.add('is-typing');
    els.typing && (els.typing.hidden = true);

    const chars = Array.from(value);
    let i = 0;

    const tick = () => {
      if (i >= chars.length) {
        typeTimer = null;
        els.text.classList.remove('is-typing');
        return;
      }
      const ch = chars[i++];
      els.text.textContent += ch;
      const pause = ch === '.' || ch === '!' || ch === '?' ? 110 : (ch === ',' ? 55 : 15);
      typeTimer = setTimeout(tick, pause);
    };

    tick();
  }

  /* ---------- Status menunggu jawaban ---------- */
  function setBusy(value) {
    busy = value;
    if (els.send) els.send.disabled = value;
    if (els.input) els.input.disabled = value;
    $$('button', els.quick).forEach((b) => { b.disabled = value; });
    els.dialog?.classList.toggle('is-waiting', value);

    if (els.typing) els.typing.hidden = !value;
    if (value) {
      stopTyping();
      if (els.text) els.text.textContent = 'Mina sedang memilih menu buat kamu…';
      if (els.recs) els.recs.hidden = true;
    }
  }

  /* ---------- Riwayat percakapan ---------- */
  function pushHistory(role, text) {
    const value = String(text || '').trim();
    if (!value) return;
    history.push({ role, text: value });
    if (history.length > 10) history = history.slice(-10);
    renderThread();
  }

  function renderThread() {
    if (!els.thread) return;
    const past = history.slice(0, -1).slice(-6);
    if (!past.length) {
      els.thread.hidden = true;
      els.thread.innerHTML = '';
      return;
    }

    els.thread.hidden = false;
    els.thread.innerHTML = past.map((item) => (
      '<div class="vn-thread-row ' + (item.role === 'user' ? 'is-user' : 'is-mira') + '">' +
        '<span>' + (item.role === 'user' ? 'Kamu' : 'Mina') + '</span>' +
        '<p>' + esc(item.text) + '</p>' +
      '</div>'
    )).join('');
    els.thread.scrollTop = els.thread.scrollHeight;
  }

  /* ---------- Kartu rekomendasi menu ---------- */
  function productImage(product) {
    if (product.image_url) {
      return '<img src="' + esc(product.image_url) + '" alt="' + esc(product.name) + '" loading="lazy">';
    }
    return '<span class="vn-menu-emoji" aria-hidden="true">' + esc(product.emoji || '🍽️') + '</span>';
  }

  function renderRecommendations(items) {
    if (!els.recs) return;
    const list = Array.isArray(items) ? items.filter((p) => p && Number(p.id) > 0) : [];

    if (!list.length) {
      els.recs.hidden = true;
      els.recs.innerHTML = '';
      return;
    }

    els.recs.hidden = false;
    els.recs.innerHTML = list.slice(0, 3).map((p) => {
      const stock = Number(p.stock) || 0;
      const price = p.price_formatted || money(p.price);
      return '<article class="vn-menu" data-vn-rec="' + Number(p.id) + '">' +
        '<div class="vn-menu-thumb">' + productImage(p) + '</div>' +
        '<div class="vn-menu-body">' +
          '<span class="vn-menu-cat">' + esc(p.category || 'Menu') + ' · stok ' + stock + '</span>' +
          '<b>' + esc(p.name) + '</b>' +
          '<span class="vn-menu-price">' + esc(price) + '</span>' +
          (p.description ? '<small class="vn-menu-desc">' + esc(p.description) + '</small>' : '') +
        '</div>' +
        '<button type="button" class="vn-menu-add" data-vn-add="' + Number(p.id) + '" data-stock="' + stock + '">' +
          '<span aria-hidden="true">+</span> Tambah ke Keranjang' +
        '</button>' +
      '</article>';
    }).join('');

    els.recs.scrollLeft = 0;
  }

  function addRecommended(productId, button) {
    const id = Number(productId);
    if (!id) return;

    const api = window.KSOrder;
    let added = false;

    if (api && typeof api.add === 'function') {
      added = api.add(id, 1) === true;
    } else {
      const fallback = document.querySelector('.menu-card[data-id="' + id + '"] [data-add], .menu-card[data-id="' + id + '"] [data-inc]');
      if (fallback) {
        fallback.click();
        added = true;
      }
    }

    if (!added) {
      button?.classList.add('is-shake');
      setTimeout(() => button?.classList.remove('is-shake'), 450);
      return;
    }

    button.classList.add('is-added');
    button.innerHTML = '✓ Masuk keranjang';
    if (KK.toast) KK.toast('Masuk ke keranjang meja! 🛒', 'success');
    setTimeout(() => {
      if (!button.isConnected) return;
      button.classList.remove('is-added');
      button.innerHTML = '<span aria-hidden="true">+</span> Tambah ke Keranjang';
    }, 1800);
  }

  /* ---------- Kirim pesan ke AI ---------- */
  async function ask(message) {
    const text = String(message || '').trim();
    if (!text || busy) return;

    if (els.input) els.input.value = '';
    setExpression('thinking');
    setBusy(true);
    renderRecommendations([]);

    const priorHistory = history.slice(-8);

    try {
      const response = await fetch(sendUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify({ message: text, history: priorHistory }),
      });

      if (response.status === 419) {
        throw new Error('Sesi kamu kedaluwarsa. Muat ulang halaman lalu ajak Mina ngobrol lagi, ya.');
      }

      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        const first = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        throw new Error(first || data.message || 'Mina belum bisa menjawab. Coba lagi sebentar, ya.');
      }

      const reply = String(data.reply || '').trim() || 'Hai! Ada yang bisa Mina bantu soal menu? ☕';
      pushHistory('user', text);
      pushHistory('assistant', reply);
      setBusy(false);
      setExpression(data.expression || 'happy');
      typeText(reply);
      renderRecommendations(data.recommendations || []);
    } catch (error) {
      setBusy(false);
      setExpression('thinking');
      typeText(error?.message || 'Koneksi Mina sedang tersendat. Coba tanya lagi, ya!');
    } finally {
      if (els.send) els.send.disabled = false;
      if (els.input) els.input.disabled = false;
      $$('button', els.quick).forEach((b) => { b.disabled = false; });
    }
  }

  /* ---------- Buka / tutup panel ---------- */
  function openPanel() {
    if (opened) return;
    opened = true;
    root.classList.add('is-open');
    if (closeTimer) {
      clearTimeout(closeTimer);
      closeTimer = null;
    }

    els.panel.hidden = false;
    els.panel.classList.remove('is-closing');
    void els.panel.offsetWidth;
    els.panel.classList.add('is-open');
    els.fab.setAttribute('aria-expanded', 'true');
    document.body.classList.add('vn-open');

    if (!greeted) {
      greeted = true;
      setExpression('happy');
      setTimeout(() => typeText(greeting), 120);
    } else {
      setExpression(currentExpression);
    }

    if (window.matchMedia?.('(min-width: 720px)')?.matches) {
      setTimeout(() => els.input?.focus(), 280);
    }
  }

  function closePanel() {
    if (!opened) return;
    opened = false;
    root.classList.remove('is-open');
    els.fab.setAttribute('aria-expanded', 'false');
    els.panel.classList.remove('is-open');
    els.panel.classList.add('is-closing');
    document.body.classList.remove('vn-open');
    finishTyping();

    closeTimer = setTimeout(() => {
      if (opened) return;
      els.panel.hidden = true;
      els.panel.classList.remove('is-closing');
      closeTimer = null;
    }, 200);
  }

  /* ---------- Event listener ---------- */
  els.fab.addEventListener('click', () => (opened ? closePanel() : openPanel()));
  els.close?.addEventListener('click', closePanel);

  els.dialog?.addEventListener('click', finishTyping);
  els.dialog?.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      finishTyping();
    }
  });

  els.form.addEventListener('submit', (event) => {
    event.preventDefault();
    ask(els.input?.value);
  });

  els.quick.addEventListener('click', (event) => {
    const button = event.target.closest('[data-vn-quick]');
    if (!button || busy) return;
    ask(button.dataset.vnQuick);
  });

  els.recs.addEventListener('click', (event) => {
    const button = event.target.closest('[data-vn-add]');
    if (!button) return;
    addRecommended(button.dataset.vnAdd, button);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && opened) closePanel();
  });

  setExpression('normal');
})();
