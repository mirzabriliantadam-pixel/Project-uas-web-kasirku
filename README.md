# Kopi Senja — POS & Self-Order QR Meja (Laravel 12)

Aplikasi kasir (POS) Laravel 12 yang dirombak menjadi sistem **cafe self-order QR meja** bergaya Mie Gacoan: pelanggan scan QR di meja, memilih menu tanpa login, checkout, lalu memantau status pesanan secara real-time. Panel admin/kasir tetap mendukung POS, stok, laporan, dan pengguna.

## Fitur utama

| Modul | Isi |
|---|---|
| **Pelanggan (tanpa login)** | Landing input nomor meja, `/meja/{nomor}` mengunci meja di sesi, menu per kategori + pencarian, status stok/sold-out, keranjang (localStorage per meja), catatan, nama pelanggan, metode **Bayar di Kasir / QRIS / E-Wallet**, halaman struk & status live (`Menunggu Pembayaran → Sedang Diproses → Selesai`), lacak pesanan via invoice |
| **Chatbot Mina (AI)** | Barista virtual bergaya visual novel di halaman menu: sprite 3 ekspresi, efek mengetik, pilihan cepat, jawaban AI Gemini, kartu rekomendasi asli dari database (hanya stok > 0), tombol **Tambah ke Keranjang**, serta fallback rekomendasi lokal bila API key kosong/gagal |
| **Antrean pesanan** | `/pesanan`: tab status (aktif, menunggu, dikonfirmasi, diproses, selesai, dibatalkan, semua), pencarian nomor meja/nama/invoice, auto-refresh, tombol **Konfirmasi Bayar → Dimasak/Dibuat → Selesai**, pembatalan dengan alasan & pengembalian stok otomatis |
| **Menu & stok** | CRUD menu dengan foto, deskripsi, harga, kategori, unggulan, stok minimum; update cepat stok inline; riwayat pergerakan stok |
| **Dashboard** | Pesanan aktif (aksi cepat), omzet, laba (admin), grafik 7 hari, menu terlaris, stok kritis |
| **Kasir (POS)** | Grid produk, filter kategori, cari/scan SKU, keranjang, diskon, Tunai/QRIS/E-Wallet/Transfer, kembalian, struk cetak |
| **QR meja** | Generator QR SVG per meja (`/qr-meja?tables=20`) siap cetak, tanpa ekstensi GD |
| **Laporan** | Filter tanggal/metode/status/meja/pelanggan, ringkasan, detail nota, void transaksi (stok kembali), ekspor CSV |
| **Lain-lain** | Manajemen pengguna & kategori, log aktivitas, profil, tema terang/gelap, responsif mobile-first |

Keamanan: password bcrypt, CSRF, validasi server, harga & stok dihitung ulang di server dalam transaksi database atomik. Kasir tidak bisa melihat laba atau mengubah menu.

## Menjalankan aplikasi

Kebutuhan: **PHP 8.2+** (`pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`), **Composer**. Tanpa Node/npm.

```bash
composer install
php artisan serve
```

Buka http://localhost:8000.

- Database default SQLite `database/database.sqlite` (sudah berisi data lama).
- Untuk database yang sudah berjalan, cukup jalankan migrasi aditif: **`php artisan migrate --force`** (jangan `migrate:fresh` bila ingin mempertahankan data).
- Pastikan tautan penyimpanan foto sudah dibuat: `php artisan storage:link` (sudah dijalankan di proyek ini).
- Bila `.env` hilang: `copy .env.example .env` lalu `php artisan key:generate`.

### Akun demo

| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | `admin12345` |
| Kasir | `kasir` | `kasir12345` |

Ganti password sebelum dipakai sungguhan. Admin baru lewat terminal: `php artisan kasirku:create-admin budi "Budi Santoso"`.

## Cara menguji self-order QR meja

1. Buka http://localhost:8000 → masukkan nomor meja (mis. `1`) atau langsung ke `/meja/1` (setara `/order?meja=1`).
2. Pilih menu, atur jumlah, klik **Lihat Keranjang / Pesan Sekarang**, isi catatan & nama (opsional), pilih metode bayar, lalu **Pesan Sekarang**.
3. Halaman status pesanan terbuka dengan invoice dan status **Menunggu Pembayaran**. Stok produk langsung berkurang otomatis.
4. Di jendela lain, login sebagai `admin`/`admin12345` atau `kasir`/`kasir12345`, buka **Pesanan Masuk** (`/pesanan`).
5. Klik **Konfirmasi Bayar** (status jadi *Dikonfirmasi*/*Sudah Dibayar*) → **Dimasak/Dibuat** (*Sedang Diproses*) → **Selesai**. Halaman status pelanggan memperbarui otomatis.
6. Uji pembatalan: buat pesanan baru, lalu batalkan dari antrean dengan alasan; stok kembali otomatis dan status pelanggan menjadi *Dibatalkan*.
7. Cetak QR meja di menu **QR Meja** (`/qr-meja`) untuk ditempel di tiap meja.
8. Di halaman menu pelanggan, klik tombol mengambang **Mina** di kanan bawah. Coba pilihan cepat (mis. *Rekomendasi kopi best seller*), lalu klik **+ Tambah ke Keranjang** pada kartu menu. Item langsung masuk ke keranjang meja dan FAB bergeser di atas bilah keranjang.

> Chatbot dapat dipakai tanpa API key karena memakai rekomendasi lokal. Untuk jawaban AI penuh, isi `GEMINI_API_KEY` seperti di bawah.

## Konfigurasi toko

Di `.env`:

```
STORE_NAME="Kopi Senja"
STORE_TAGLINE="Coffee & Eatery"
STORE_ADDRESS="Jl. Merdeka No. 10, Jakarta"
STORE_PHONE="0812-3456-7890"
CAFE_MAX_TABLES=20
GEMINI_API_KEY=
```

Metode pembayaran pelanggan diatur di `config/kasirku.php` (`cash` = Bayar di Kasir, `qris`, `ewallet`).

### Chatbot Mina (Google Gemini)

1. Buat API key di [Google AI Studio](https://aistudio.google.com/apikey), lalu isi `.env`:
   ```
   GEMINI_API_KEY=AIza...
   ```
   Model default `gemini-2.5-flash` (bisa diganti lewat `GEMINI_MODEL`). Jalankan `php artisan config:clear` bila konfigurasi pernah di-cache.
2. Simpan tiga gambar ekspresi di **`public/images/barista/`** dengan nama persis:
   - `normal.png` — ekspresi ramah/standar
   - `happy.png` — senyum lebar/riang
   - `thinking.png` — sedang berpikir
   Gunakan PNG transparan berukuran portrait (disarankan ±840×1080 px atau 420×540 px). File SVG dengan nama sama disediakan sebagai fallback; bila `normal.png` ada, ketiganya otomatis dipakai.
3. Chatbot memakai `POST /chatbot/send` (tanpa login, rate-limit 30/menit). Data menu diambil ulang dari tabel `products` (aktif & stok > 0); AI hanya boleh memilih ID menu yang ada, sehingga kartu rekomendasi tidak bisa mengarang menu/harga.
4. Tanpa API key, API error, atau respons tidak valid, sistem otomatis memakai rekomendasi lokal dari database agar chat tetap berjalan.

## Struktur penting

```
app/Http/Controllers/    CustomerController, ChatbotController, OrderController, QrController, Dashboard, Pos, Product, Report, ...
app/Models/              Product, Category, Transaction, TransactionItem, StockMovement, ActivityLog, User
database/migrations/      skema awal + upgrade_to_cafe_self_order (aditif)
database/seeders/         akun & data demo
resources/views/         customer/, components/vn-chatbot, orders/, qr/, dashboard/, products/, reports/, pos/, layouts/, ...
public/css/app.css       design system cafe (terang/gelap) + UI chatbot VN
public/js/               app.js (global), order.js (keranjang pelanggan), vn-chatbot.js (Mina), pos.js (kasir), products.js (menu admin)
public/images/barista/   normal.png, happy.png, thinking.png (+ fallback SVG)
routes/web.php           rute pelanggan + staf + admin
```
