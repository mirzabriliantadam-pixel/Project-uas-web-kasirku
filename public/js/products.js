/* Titik Jemput Space — dialog tambah/edit menu (dengan foto) & atur stok */
(function () {
  'use strict';
  const KK = window.KK;
  const $ = (s, r = document) => r.querySelector(s);
  const stateEl = $('#page-state');
  if (!stateEl) return;
  const state = JSON.parse(stateEl.textContent);

  /* ---------- Menu ---------- */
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

  function setPreview(url) {
    const box = $('#f-image-preview');
    if (!box) return;
    box.innerHTML = url ? '<img src="' + url + '" alt="Pratinjau foto">' : '<svg class="icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m21 16-5-5-9 9"/></svg>';
    const rm = $('#f-remove-image');
    if (rm) rm.hidden = !url;
  }

  function setMode(editId, updateUrl) {
    const editing = !!editId;
    $('#productTitle').textContent = editing ? 'Edit Menu' : 'Tambah Menu';
    form.action = editing ? updateUrl : state.storeUrl;
    $('#productMethod').disabled = !editing;
    $('#productMethod').value = 'PUT';
    $('#productEditId').value = editId || '';
    $('#stockField').hidden = editing;
    f('stock').disabled = editing;
  }

  function openCreate() {
    form.reset();
    f('name').value = '';
    f('description').value = '';
    f('sku').value = '';
    f('category_id').value = '';
    f('cost_price').value = 0;
    f('price').value = 0;
    f('stock').value = 0;
    f('min_stock').value = 5;
    f('unit').value = 'pcs';
    f('is_active').checked = true;
    f('is_featured').checked = false;
    if (f('remove_image')) f('remove_image').checked = false;
    setPreview(null);
    dlg.querySelector('.alert-danger')?.remove();
    setMode(null);
    marginHint();
    KK.open(dlg);
    f('name').focus();
  }

  function openEdit(btn) {
    const d = JSON.parse(btn.dataset.product);
    dlg.querySelector('.alert-danger')?.remove();
    f('name').value = d.name || '';
    f('description').value = d.description || '';
    f('sku').value = d.sku || '';
    f('category_id').value = d.category_id ?? '';
    f('cost_price').value = d.cost_price;
    f('price').value = d.price;
    f('min_stock').value = d.min_stock;
    f('unit').value = d.unit;
    f('is_active').checked = !!d.is_active;
    f('is_featured').checked = !!d.is_featured;
    f('image').value = '';
    if (f('remove_image')) f('remove_image').checked = false;
    setPreview(d.image_url || null);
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

  f('image').addEventListener('change', () => {
    const file = f('image').files && f('image').files[0];
    if (!file) { setPreview(null); return; }
    try { setPreview(URL.createObjectURL(file)); } catch (e) { /* abaikan */ }
    if (f('remove_image')) f('remove_image').checked = false;
  });

  form.addEventListener('submit', async (e) => {
    const cost = parseInt(f('cost_price').value, 10) || 0;
    const price = parseInt(f('price').value, 10) || 0;
    if (price < cost && !form.dataset.ok) {
      e.preventDefault();
      if (await KK.confirm('Harga jual lebih rendah dari modal, menu ini akan rugi. Tetap simpan?', { title: 'Harga di bawah modal', ok: 'Tetap simpan' })) {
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
    if (p) {
      p.style.color = next < 0 ? 'var(--danger)' : '';
      p.textContent = 'Stok sekarang ' + current + ' ' + unit + ' → menjadi ' + next + ' ' + unit;
    }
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
    if (btn && state.editId) {
      setMode(state.editId, JSON.parse(btn.dataset.product).update_url);
    } else {
      setMode(null);
    }
    setPreview(f('image').files && f('image').files[0] ? null : null);
    marginHint();
    KK.open(dlg);
  }
  if (state.openStock) {
    const btn = document.querySelector('[data-stock][data-id="' + state.stockId + '"]');
    if (btn) openStock(btn, true);
  }
  marginHint();
})();
