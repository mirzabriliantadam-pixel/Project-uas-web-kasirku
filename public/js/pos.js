/* KasirKu — logika halaman Kasir (POS). Harga & stok final selalu divalidasi ulang di server. */
(function () {
  'use strict';

  const KK = window.KK;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  const data = JSON.parse($('#pos-data').textContent);
  const products = data.products;
  const byId = new Map(products.map((p) => [p.id, p]));
  const CART_KEY = 'kk.cart.v1';

  const state = {
    cart: new Map(),   // id => qty
    cat: 'all',
    q: '',
    method: 'cash',
    discType: 'nominal',
    discValue: 0,
    cash: 0,
    busy: false,
  };

  const el = {
    grid: $('#posGrid'), search: $('#posSearch'), cats: $('#posCats'),
    items: $('#cartItems'), count: $('#cartCount'), clear: $('#btnClear'),
    discValue: $('#discValue'), discType: $('#discType'), discPrefix: $('#discPrefix'),
    sub: $('#sumSub'), disc: $('#sumDisc'), rowDisc: $('#rowDisc'), total: $('#sumTotal'),
    cashBox: $('#cashBox'), cash: $('#cashInput'), quick: $('#quickCash'),
    changeBox: $('#changeBox'), changeLabel: $('#changeLabel'), changeVal: $('#changeVal'),
    nonCash: $('#nonCashNote'), msg: $('#payMsg'), pay: $('#btnPay'),
    fab: $('#cartFab'), fabCount: $('#fabCount'), fabTotal: $('#fabTotal'),
    dlg: $('#receiptDlg'), receipt: $('#receiptBody'), receiptSub: $('#receiptSub'),
  };

  const rp = KK.rupiah;
  const digits = (s) => parseInt(String(s).replace(/\D/g, ''), 10) || 0;
  const fmtNum = (n) => (n ? Math.round(n).toLocaleString('id-ID') : '');

  /* ---------- Penyimpanan keranjang (bertahan saat refresh) ---------- */
  function saveCart() {
    try { localStorage.setItem(CART_KEY, JSON.stringify([...state.cart])); } catch (e) { /* abaikan */ }
  }
  function loadCart() {
    try {
      const raw = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
      raw.forEach(([id, qty]) => {
        const p = byId.get(id);
        if (p && p.stock > 0 && qty > 0) state.cart.set(id, Math.min(qty, p.stock));
      });
    } catch (e) { /* abaikan */ }
  }

  /* ---------- Katalog ---------- */
  function stockBadge(p) {
    if (p.stock <= 0) return '<span class="stk out">Habis</span>';
    if (p.stock <= p.min) return '<span class="stk low">Sisa ' + p.stock + '</span>';
    return '<span class="stk">Stok ' + p.stock + '</span>';
  }

  function cardHTML(p) {
    const qty = state.cart.get(p.id) || 0;
    return '<button type="button" class="pcard' + (qty ? ' in-cart' : '') + '" data-id="' + p.id + '"' + (p.stock <= 0 ? ' disabled' : '') + '>' +
      (qty ? '<span class="qty-badge">' + qty + '</span>' : '') +
      '<span class="cat">' + KK.esc(p.category) + '</span>' +
      '<span class="nm">' + KK.esc(p.name) + '</span>' +
      '<span class="bottom"><span class="pr">' + rp(p.price) + '</span>' + stockBadge(p) + '</span>' +
      '</button>';
  }

  function visibleProducts() {
    const q = state.q.trim().toLowerCase();
    return products.filter((p) =>
      (state.cat === 'all' || String(p.category_id) === state.cat) &&
      (!q || p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q))
    );
  }

  function renderGrid() {
    const list = visibleProducts();
    el.grid.innerHTML = list.length
      ? list.map(cardHTML).join('')
      : '<div class="empty card" style="grid-column:1/-1"><b>Produk tidak ditemukan</b>Coba kata kunci atau kategori lain.</div>';
  }

  function patchCard(id) {
    const node = el.grid.querySelector('[data-id="' + id + '"]');
    const p = byId.get(id);
    if (node && p) node.outerHTML = cardHTML(p);
  }

  /* ---------- Keranjang ---------- */
  function add(id, n = 1) {
    const p = byId.get(id);
    if (!p || p.stock <= 0) return;
    const cur = state.cart.get(id) || 0;
    if (cur + n > p.stock) { KK.toast('Stok "' + p.name + '" hanya ' + p.stock, 'error'); return; }
    state.cart.set(id, cur + n);
    afterChange(id);
  }

  function setQty(id, qty) {
    const p = byId.get(id);
    if (!p) return;
    if (qty <= 0) { state.cart.delete(id); }
    else if (qty > p.stock) { state.cart.set(id, p.stock); KK.toast('Stok "' + p.name + '" hanya ' + p.stock, 'error'); }
    else { state.cart.set(id, qty); }
    afterChange(id);
  }

  function afterChange(id) {
    saveCart();
    if (id !== undefined) patchCard(id);
    renderCart();
  }

  function totals() {
    let subtotal = 0, qty = 0;
    state.cart.forEach((q, id) => { subtotal += byId.get(id).price * q; qty += q; });
    let discount = 0;
    if (state.discType === 'percent') discount = Math.round(subtotal * Math.min(100, state.discValue) / 100);
    else discount = Math.min(subtotal, state.discValue);
    return { subtotal, discount, total: subtotal - discount, qty, lines: state.cart.size };
  }

  function renderCart() {
    const t = totals();
    el.msg.textContent = '';

    if (!state.cart.size) {
      el.items.innerHTML =
        '<div class="cart-empty"><svg class="icon" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 11.5a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 7H6"/></svg>' +
        '<b>Keranjang kosong</b><span>Pilih produk di sebelah kiri untuk mulai.</span></div>';
    } else {
      el.items.innerHTML = [...state.cart].map(([id, qty]) => {
        const p = byId.get(id);
        return '<div class="citem" data-id="' + id + '">' +
          '<div><div class="nm">' + KK.esc(p.name) + '</div><div class="unit">' + rp(p.price) + ' / ' + KK.esc(p.unit) + '</div></div>' +
          '<div class="sum">' + rp(p.price * qty) + '</div>' +
          '<div class="ctl">' +
          '<div class="stepper"><button type="button" data-act="dec" aria-label="Kurangi">−</button>' +
          '<input type="number" inputmode="numeric" min="0" max="' + p.stock + '" value="' + qty + '" data-act="qty" aria-label="Jumlah ' + KK.esc(p.name) + '">' +
          '<button type="button" data-act="inc" aria-label="Tambah">+</button></div>' +
          '<button type="button" class="link-del" data-act="del"><svg class="icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Hapus</button>' +
          '</div></div>';
      }).join('');
    }

    el.count.textContent = t.qty;
    el.clear.disabled = !state.cart.size;
    el.sub.textContent = rp(t.subtotal);
    el.rowDisc.hidden = t.discount <= 0;
    el.disc.textContent = '− ' + rp(t.discount);
    el.total.textContent = rp(t.total);
    el.fabCount.textContent = t.qty + ' item';
    el.fabTotal.textContent = rp(t.total);
    el.fab.hidden = false;
    renderPayment(t);
  }

  function renderPayment(t = totals()) {
    const cash = state.method === 'cash';
    el.cashBox.hidden = !cash;
    el.nonCash.hidden = cash;

    if (cash) {
      // tombol uang cepat
      const opts = new Set();
      if (t.total > 0) {
        opts.add(t.total);
        [5000, 10000, 50000, 100000].forEach((s) => opts.add(Math.ceil(t.total / s) * s));
      }
      el.quick.innerHTML = [...opts].filter((v) => v >= t.total && v > 0).sort((a, b) => a - b).slice(0, 4)
        .map((v, i) => '<button type="button" data-cash="' + v + '">' + (v === t.total && i === 0 ? 'Uang pas' : rp(v)) + '</button>').join('');

      const diff = state.cash - t.total;
      el.changeBox.classList.toggle('ok', state.cash > 0 && diff >= 0 && t.total > 0);
      el.changeBox.classList.toggle('short', state.cash > 0 && diff < 0);
      el.changeLabel.textContent = state.cash > 0 && diff < 0 ? 'Kurang' : 'Kembalian';
      el.changeVal.textContent = rp(state.cash > 0 && diff < 0 ? -diff : Math.max(0, diff));
    }

    const ready = state.cart.size > 0 && t.total >= 0 && (!cash || state.cash >= t.total) && !state.busy;
    el.pay.disabled = !ready;
  }

  /* ---------- Event: katalog ---------- */
  el.grid.addEventListener('click', (e) => {
    const card = e.target.closest('.pcard');
    if (card) add(Number(card.dataset.id));
  });

  el.cats.addEventListener('click', (e) => {
    const b = e.target.closest('[data-cat]');
    if (!b) return;
    state.cat = b.dataset.cat;
    $$('.chip', el.cats).forEach((c) => c.classList.toggle('active', c === b));
    renderGrid();
  });

  el.search.addEventListener('input', () => { state.q = el.search.value; renderGrid(); });
  el.search.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { el.search.value = ''; state.q = ''; renderGrid(); return; }
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const q = el.search.value.trim().toLowerCase();
    if (!q) return;
    const exact = products.find((p) => p.sku.toLowerCase() === q);
    const list = visibleProducts();
    const pick = exact || (list.length === 1 ? list[0] : null);
    if (pick) {
      add(pick.id);
      el.search.value = ''; state.q = ''; renderGrid();
    } else {
      KK.toast(list.length ? 'Pilih salah satu produk dari daftar' : 'Produk tidak ditemukan', 'error');
    }
  });

  /* ---------- Event: keranjang ---------- */
  el.items.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-act]');
    if (!btn || btn.tagName === 'INPUT') return;
    const id = Number(btn.closest('.citem').dataset.id);
    const cur = state.cart.get(id) || 0;
    if (btn.dataset.act === 'inc') add(id);
    if (btn.dataset.act === 'dec') setQty(id, cur - 1);
    if (btn.dataset.act === 'del') setQty(id, 0);
  });
  el.items.addEventListener('change', (e) => {
    if (e.target.dataset.act !== 'qty') return;
    setQty(Number(e.target.closest('.citem').dataset.id), parseInt(e.target.value, 10) || 0);
  });

  el.clear.addEventListener('click', async () => {
    if (!state.cart.size) return;
    if (await KK.confirm('Kosongkan semua item di keranjang?', { title: 'Kosongkan keranjang', ok: 'Ya, kosongkan', danger: true })) resetCart();
  });

  function resetCart() {
    state.cart.clear();
    state.discValue = 0; el.discValue.value = '';
    state.cash = 0; el.cash.value = '';
    saveCart();
    renderGrid();
    renderCart();
  }

  /* ---------- Event: diskon & pembayaran ---------- */
  el.discValue.addEventListener('input', () => {
    state.discValue = digits(el.discValue.value);
    if (state.discType === 'percent' && state.discValue > 100) state.discValue = 100;
    el.discValue.value = fmtNum(state.discValue);
    renderCart();
  });
  el.discType.addEventListener('change', () => {
    state.discType = el.discType.value;
    el.discPrefix.textContent = state.discType === 'percent' ? '%' : 'Rp';
    state.discValue = 0; el.discValue.value = '';
    renderCart();
  });

  $$('input[name=method]').forEach((r) => r.addEventListener('change', () => {
    state.method = r.value;
    renderPayment();
  }));

  el.cash.addEventListener('input', () => {
    state.cash = digits(el.cash.value);
    el.cash.value = fmtNum(state.cash);
    renderPayment();
  });
  el.quick.addEventListener('click', (e) => {
    const b = e.target.closest('[data-cash]');
    if (!b) return;
    state.cash = Number(b.dataset.cash);
    el.cash.value = fmtNum(state.cash);
    renderPayment();
  });

  /* ---------- Bayar ---------- */
  function applyStocks(stocks) {
    products.forEach((p) => {
      if (stocks[p.id] !== undefined) p.stock = stocks[p.id];
    });
    [...state.cart].forEach(([id, qty]) => {
      const p = byId.get(id);
      if (p.stock <= 0) state.cart.delete(id);
      else if (qty > p.stock) state.cart.set(id, p.stock);
    });
    saveCart();
    renderGrid();
    renderCart();
  }

  async function pay() {
    if (state.busy || el.pay.disabled) return;
    const t = totals();
    state.busy = true;
    el.pay.disabled = true;
    el.pay.querySelector('span:not(.kbd)').textContent = 'Memproses…';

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
          items: [...state.cart].map(([id, qty]) => ({ id, qty })),
          discount_type: state.discType,
          discount_value: state.discValue,
          payment_method: state.method,
          paid: state.method === 'cash' ? state.cash : t.total,
        }),
      });

      if (res.status === 401) { window.location.href = data.loginUrl; return; }
      if (res.status === 419) throw new Error('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');

      const json = await res.json().catch(() => ({}));

      if (!res.ok) {
        if (json.stocks) applyStocks(json.stocks);
        const first = json.errors ? Object.values(json.errors)[0][0] : null;
        throw new Error(first || json.message || 'Transaksi gagal diproses.');
      }

      applyStocks(json.stocks || {});
      el.receipt.innerHTML = json.receipt_html;
      el.receiptSub.textContent = json.invoice;
      document.body.classList.remove('cart-open');
      resetCart();
      KK.open(el.dlg);
    } catch (err) {
      el.msg.textContent = err.message;
      KK.toast(err.message, 'error');
    } finally {
      state.busy = false;
      el.pay.querySelector('span:not(.kbd)').textContent = 'Bayar';
      renderPayment();
    }
  }
  el.pay.addEventListener('click', pay);

  /* ---------- Dialog nota ---------- */
  $('#btnPrint').addEventListener('click', () => window.print());
  $('#btnNew').addEventListener('click', () => KK.close(el.dlg));
  el.dlg.addEventListener('close', () => el.search.focus());

  /* ---------- Keranjang mobile ---------- */
  el.fab.addEventListener('click', () => document.body.classList.add('cart-open'));
  $('#cartClose').addEventListener('click', () => document.body.classList.remove('cart-open'));

  /* ---------- Pintasan keyboard ---------- */
  document.addEventListener('keydown', (e) => {
    const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName);
    if ((e.key === '/' && !typing) || e.key === 'F2') { e.preventDefault(); el.search.focus(); el.search.select(); }
    if (e.key === 'F9') { e.preventDefault(); pay(); }
  });

  /* ---------- Mulai ---------- */
  loadCart();
  renderGrid();
  renderCart();
  if (window.matchMedia('(min-width: 961px)').matches) el.search.focus();
})();
