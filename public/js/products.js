/* KasirKu — dialog tambah/edit produk & atur stok */
(function () {
  'use strict';
  const KK = window.KK;
  const $ = (s, r = document) => r.querySelector(s);
  const state = JSON.parse($('#page-state').textContent);

  /* ---------- Produk ---------- */
  const dlg = $('#productDlg');
  const form = $('#productForm');
  const f = (n) => form.elements[n];

  function marginHint() {
    const cost = parseInt(f('cost_price').value, 10) || 0;
    const price = parseInt(f('price').value, 10) || 0;
    const m = price - cost;
    const pct = price > 0 ? Math.round((m / price) * 100) : 0;
    const box = $('#marginHint');
    box.className = 'alert ' + (m < 0 ? 'alert-danger' : 'alert-info');
    box.querySelector('span').textContent = m < 0
      ? 'Harga jual di bawah modal (rugi ' + KK.rupiah(-m) + ' per unit).'
      : 'Margin: ' + KK.rupiah(m) + ' per unit (' + pct + '%)';
  }
  ['cost_price', 'price'].forEach((n) => f(n).addEventListener('input', marginHint));

  function setMode(editId, updateUrl) {
    const editing = !!editId;
    $('#productTitle').textContent = editing ? 'Edit produk' : 'Tambah produk';
    form.action = editing ? updateUrl : state.storeUrl;
    $('#productMethod').disabled = !editing;
    $('#productMethod').value = 'PUT';
    $('#productEditId').value = editId || '';
    $('#stockField').hidden = editing;
    f('stock').disabled = editing;
  }

  function openCreate() {
    form.reset();
    ['name', 'sku'].forEach((n) => { f(n).value = ''; });
    f('category_id').value = '';
    f('cost_price').value = 0; f('price').value = 0; f('stock').value = 0;
    f('min_stock').value = 5; f('unit').value = 'pcs';
    $('#f-active').checked = true;
    dlg.querySelector('.alert-danger')?.remove();
    setMode(null);
    marginHint();
    KK.open(dlg);
    f('name').focus();
  }

  function openEdit(btn) {
    const d = JSON.parse(btn.dataset.product);
    dlg.querySelector('.alert-danger')?.remove();
    f('name').value = d.name; f('sku').value = d.sku;
    f('category_id').value = d.category_id ?? '';
    f('cost_price').value = d.cost_price; f('price').value = d.price;
    f('min_stock').value = d.min_stock; f('unit').value = d.unit;
    $('#f-active').checked = !!d.is_active;
    setMode(btn.dataset.id, d.update_url);
    marginHint();
    KK.open(dlg);
    f('name').focus();
  }

  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-product-new]')) openCreate();
    const edit = e.target.closest('[data-product-edit]');
    if (edit) openEdit(edit);
  });

  form.addEventListener('submit', async (e) => {
    const cost = parseInt(f('cost_price').value, 10) || 0;
    const price = parseInt(f('price').value, 10) || 0;
    if (price < cost && !form.dataset.ok) {
      e.preventDefault();
      if (await KK.confirm('Harga jual lebih rendah dari modal, produk ini akan rugi. Tetap simpan?', { title: 'Harga di bawah modal', ok: 'Tetap simpan' })) {
        form.dataset.ok = '1';
        form.requestSubmit();
      }
    }
  });

  /* ---------- Stok ---------- */
  const sDlg = $('#stockDlg');
  const sForm = $('#stockForm');
  let current = 0;
  let unit = 'pcs';

  function stockPreview() {
    const type = sForm.elements.type.value;
    const qty = parseInt(sForm.elements.qty.value, 10) || 0;
    const next = type === 'in' ? current + qty : type === 'out' ? current - qty : qty;
    $('#stockQtyLabel').textContent = { in: 'Jumlah masuk', out: 'Jumlah keluar (rusak/terbuang)', adjust: 'Jumlah stok sebenarnya (hasil hitung)' }[type];
    const p = $('#stockPreview');
    p.style.color = next < 0 ? 'var(--danger)' : '';
    p.textContent = 'Stok sekarang ' + current + ' ' + unit + ' → menjadi ' + next + ' ' + unit;
  }
  sForm.addEventListener('input', stockPreview);
  sForm.addEventListener('change', stockPreview);

  function openStock(btn, keepValues) {
    current = parseInt(btn.dataset.current, 10) || 0;
    unit = btn.dataset.unit;
    sForm.action = btn.dataset.url;
    $('#stockId').value = btn.dataset.id;
    $('#stockTitle').textContent = 'Atur stok';
    $('#stockSub').textContent = btn.dataset.name;
    if (!keepValues) {
      sForm.elements.type.value = 'in';
      sForm.elements.qty.value = 1;
      sForm.elements.note.value = '';
      sDlg.querySelector('.alert-danger')?.remove();
    }
    stockPreview();
    KK.open(sDlg);
    sForm.elements.qty.focus();
    sForm.elements.qty.select();
  }
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-stock]');
    if (b) openStock(b, false);
  });

  /* ---------- Buka ulang dialog bila validasi server gagal ---------- */
  if (state.openProduct) {
    const btn = state.editId ? document.querySelector('[data-product-edit][data-id="' + state.editId + '"]') : null;
    setMode(state.editId, btn ? JSON.parse(btn.dataset.product).update_url : null);
    marginHint();
    KK.open(dlg);
  }
  if (state.openStock) {
    const btn = document.querySelector('[data-stock][data-id="' + state.stockId + '"]');
    if (btn) openStock(btn, true);
  }
  marginHint();
})();
