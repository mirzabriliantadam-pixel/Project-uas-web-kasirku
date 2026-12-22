/* Titik Jemput Space — logika pemesanan pelanggan (keranjang, filter menu, checkout self-order) */
(function () {
  'use strict';

  const KK = window.KK;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const rp = (n) => KK.rupiah(n);
  const digits = (s) => parseInt(String(s).replace(/\D/g, ''), 10) || 0;

  const dataEl = $('#order-data');
  const grid = $('#menuGrid');
  if (!dataEl || !grid) return;

  const data = JSON.parse(dataEl.textContent);
  const CART_KEY = data.cartKey;

  /** @type {Map<number, {id:number,name:string,price:number,stock:number,card:Element}>} */
  const products = new Map();
  $$('.menu-card', grid).forEach((card) => {
    const id = Number(card.dataset.id);
    products.set(id, {
      id,
      name: $('h3', card)?.textContent.trim() || 'Menu',
      price: Number(card.dataset.price) || 0,
      stock: Number(card.dataset.stock) || 0,
      card,
    });
  });

  const state = {
    cart: {}, // id => qty
    cat: 'all',
    q: '',
    busy: false,
  };

  const el = {
    search: $('#menuSearch'),
    cats: $('.c-cats'),
    empty: $('#menuEmpty'),
    openCart: $('#openCart'),
    cartCount: $('#cartCount'),
    cartItemLabel: $('#cartItemLabel'),
    cartTotal: $('#cartTotal'),
    dlg: $('#cartDlg'),
    emptyBox: $('#cartEmpty'),
    lines: $('#cartLines'),
    fields: $('#checkoutFields'),
    sumSub: $('#sumSub'),
    sumTotal: $('#sumTotal'),
    sheetTotal: $('#sheetTotal'),
    name: $('#customerName'),
    notes: $('#orderNotes'),
    msg: $('#orderMsg'),
    btn: $('#btnCheckout'),
  };

  /* ---------- Penyimpanan keranjang (per meja) ---------- */
  function saveCart() {
    try { localStorage.setItem(CART_KEY, JSON.stringify(state.cart)); } catch (e) { /* abaikan */ }
  }

  function loadCart() {
    try {
      const raw = JSON.parse(localStorage.getItem(CART_KEY) || '{}');
      Object.keys(raw).forEach((key) => {
        const id = Number(key);
        const p = products.get(id);
        const qty = parseInt(raw[key], 10) || 0;
        if (p && p.stock > 0 && qty > 0) state.cart[id] = Math.min(qty, p.stock);
      });
    } catch (e) { /* abaikan */ }
  }

  /* ---------- Filter kategori & pencarian ---------- */
  function applyFilter() {
    const q = state.q.trim().toLowerCase();
    let visible = 0;
    products.forEach((p) => {
      const card = p.card;
      const c = card.dataset.cat;
      const matchCat = state.cat === 'all' || c === state.cat;
      const matchQ = !q || card.dataset.name.includes(q);
      const show = matchCat && matchQ;
      card.hidden = !show;
      if (show) visible++;
    });
    if (el.empty) el.empty.hidden = visible > 0;
  }

  /* ---------- Kartu menu ---------- */
  function updateCard(p) {
    const card = p.card;
    const qty = state.cart[p.id] || 0;
    card.dataset.stock = String(p.stock);

    let flag = $('.menu-flag', card);
    if (p.stock <= 0) {
      card.classList.add('sold-out');
      if (!flag) {
        flag = document.createElement('span');
        flag.className = 'menu-flag out';
        $('.menu-thumb', card)?.appendChild(flag);
      }
      flag.className = 'menu-flag out';
      flag.textContent = 'Habis';
      const ctl = $('.menu-ctl', card);
      if (ctl) {
        const out = document.createElement('span');
        out.className = 'menu-out';
        out.textContent = 'Tidak tersedia';
        ctl.replaceWith(out);
      }
      return;
    }

    const addBtn = $('[data-add]', card);
    const stepper = $('.menu-stepper', card);
    if (!addBtn || !stepper) return;
    addBtn.hidden = qty > 0;
    stepper.hidden = qty <= 0;
    const qtyEl = $('[data-qty]', stepper);
    if (qtyEl) qtyEl.textContent = String(qty);
    card.classList.toggle('in-cart', qty > 0);
  }

  function renderCards() {
    products.forEach(updateCard);
  }

  /* ---------- Keranjang ---------- */
  function entries() {
    return Object.keys(state.cart)
      .map((id) => ({ p: products.get(Number(id)), qty: state.cart[id] }))
      .filter((e) => e.p && e.qty > 0);
  }

  function totals() {
    let total = 0, qty = 0;
    entries().forEach((e) => { total += e.p.price * e.qty; qty += e.qty; });
    return { total, qty };
  }

  function add(id, n = 1) {
    const p = products.get(id);
    if (!p || p.stock <= 0) { KK.toast('Menu ini sedang habis.', 'error'); return false; }
    const cur = state.cart[id] || 0;
    if (cur + n > p.stock) {
      KK.toast('Stok "' + p.name + '" hanya ' + p.stock, 'error');
      return false;
    }
    state.cart[id] = cur + n;
    saveCart();
    updateCard(p);
    renderCart();
    return true;
  }

  function setQty(id, qty) {
    const p = products.get(id);
    if (!p) return;
    if (qty <= 0) {
      delete state.cart[id];
    } else if (qty > p.stock) {
      state.cart[id] = p.stock;
      KK.toast('Stok "' + p.name + '" hanya ' + p.stock, 'error');
    } else {
      state.cart[id] = qty;
    }
    saveCart();
    updateCard(p);
    renderCart();
  }

  function renderCart() {
    const list = entries();
    const t = totals();
    document.body.classList.toggle('has-cartbar', list.length > 0);
    if (el.msg && !state.busy) { /* biarkan pesan error terakhir tetap terlihat */ }

    if (!list.length) {
      el.emptyBox.hidden = false;
      el.lines.innerHTML = '';
      el.fields.hidden = true;
      el.openCart.hidden = true;
      el.btn.disabled = true;
      el.sheetTotal.textContent = rp(0);
      el.sumSub.textContent = rp(0);
      el.sumTotal.textContent = rp(0);
      el.cartCount.textContent = '0';
      el.cartItemLabel.textContent = '0 item';
      el.cartTotal.textContent = rp(0);
      return;
    }

    el.emptyBox.hidden = true;
    el.fields.hidden = false;
    el.openCart.hidden = false;
    el.cartCount.textContent = String(t.qty);
    el.cartItemLabel.textContent = t.qty + ' item';
    el.cartTotal.textContent = rp(t.total);
    el.sumSub.textContent = rp(t.total);
    el.sumTotal.textContent = rp(t.total);
    el.sheetTotal.textContent = rp(t.total);

    el.lines.innerHTML = list.map(({ p, qty }) => (
      '<div class="c-cart-line" data-id="' + p.id + '">' +
        '<div class="c-cart-line-main">' +
          '<b>' + KK.esc(p.name) + '</b>' +
          '<small>' + rp(p.price) + ' × ' + qty + '</small>' +
        '</div>' +
        '<div class="c-line-ctl">' +
          '<button type="button" data-cart-dec aria-label="Kurangi ' + KK.esc(p.name) + '">−</button>' +
          '<span>' + qty + '</span>' +
          '<button type="button" data-cart-inc aria-label="Tambah ' + KK.esc(p.name) + '">+</button>' +
        '</div>' +
        '<b class="c-cart-line-sum tnum">' + rp(p.price * qty) + '</b>' +
      '</div>'
    )).join('');

    el.btn.disabled = state.busy;
  }

  /* ---------- Terapkan stok terbaru dari server ---------- */
  function applyStocks(stocks) {
    let changed = false;
    Object.keys(stocks || {}).forEach((key) => {
      const p = products.get(Number(key));
      if (!p) return;
      p.stock = Number(stocks[key]) || 0;
      if (state.cart[p.id] > p.stock) {
        if (p.stock <= 0) delete state.cart[p.id];
        else state.cart[p.id] = p.stock;
      }
      changed = true;
    });
    if (changed) {
      saveCart();
      renderCards();
      renderCart();
    }
  }

  /* ---------- Event: katalog ---------- */
  grid.addEventListener('click', (e) => {
    const card = e.target.closest('.menu-card');
    if (!card) return;
    const id = Number(card.dataset.id);
    if (e.target.closest('[data-add], [data-inc]')) add(id);
    else if (e.target.closest('[data-dec]')) setQty(id, (state.cart[id] || 0) - 1);
  });

  if (el.cats) {
    el.cats.addEventListener('click', (e) => {
      const b = e.target.closest('[data-cat]');
      if (!b) return;
      state.cat = b.dataset.cat;
      $$('.c-cat', el.cats).forEach((c) => c.classList.toggle('active', c === b));
      applyFilter();
    });
  }

  if (el.search) {
    el.search.addEventListener('input', () => {
      state.q = el.search.value;
      applyFilter();
    });
  }

  /* ---------- Event: sheet keranjang ---------- */
  if (el.openCart) {
    el.openCart.addEventListener('click', () => {
      el.msg.textContent = '';
      KK.open(el.dlg);
    });
  }

  el.lines.addEventListener('click', (e) => {
    const line = e.target.closest('.c-cart-line');
    if (!line) return;
    const id = Number(line.dataset.id);
    if (e.target.closest('[data-cart-inc]')) add(id);
    else if (e.target.closest('[data-cart-dec]')) setQty(id, (state.cart[id] || 0) - 1);
  });

  /* ---------- Checkout ---------- */
  async function checkout() {
    if (state.busy) return;
    const list = entries();
    if (!list.length) return;

    const method = ($('input[name="payment_method"]:checked')?.value) || 'cash';
    state.busy = true;
    el.msg.textContent = '';
    el.btn.disabled = true;
    const label = $('span', el.btn);
    if (label) label.textContent = 'Memproses…';

    try {
      const res = await fetch(data.checkoutUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
        },
        body: JSON.stringify({
          items: list.map(({ p, qty }) => ({ id: p.id, qty })),
          payment_method: method,
          customer_name: el.name ? el.name.value.trim() : '',
          notes: el.notes ? el.notes.value.trim() : '',
        }),
      });

      if (res.status === 419) throw new Error('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
      const json = await res.json().catch(() => ({}));

      if (!res.ok) {
        if (json.stocks) applyStocks(json.stocks);
        const first = json.errors ? Object.values(json.errors)[0][0] : null;
        throw new Error(first || json.message || 'Pesanan gagal dibuat.');
      }

      try { localStorage.removeItem(CART_KEY); } catch (e) { /* abaikan */ }
      state.cart = {};
      el.msg.textContent = '';
      window.location.href = json.redirect_url;
      return;
    } catch (err) {
      el.msg.textContent = err.message;
      KK.toast(err.message, 'error');
    } finally {
      state.busy = false;
      if (label) label.textContent = 'Pesan Sekarang';
      renderCart();
    }
  }

  if (el.btn) el.btn.addEventListener('click', checkout);

  /* ---------- API kecil untuk komponen lain (mis. chatbot VN) ---------- */
  window.KSOrder = window.KSOrder || {};
  window.KSOrder.add = (id, n = 1) => add(Number(id), Math.max(1, parseInt(n, 10) || 1));
  window.KSOrder.getStock = (id) => products.get(Number(id))?.stock ?? 0;
  window.KSOrder.getQty = (id) => state.cart[Number(id)] || 0;
  window.KSOrder.totals = () => totals();
  document.addEventListener('ks:cart-add', (event) => {
    const id = Number(event.detail?.id);
    if (id) window.KSOrder.add(id, event.detail?.qty || 1);
  });

  /* ---------- Mulai ---------- */
  loadCart();
  renderCards();
  renderCart();
})();
