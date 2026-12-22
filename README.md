# Titik Jemput Space — POS & Self-Order QR Meja (Laravel 12)

Aplikasi kasir (POS) Laravel 12 yang dirombak menjadi sistem **cafe self-order QR meja** bergaya Mie Gacoan: pelanggan scan QR di meja, memilih menu tanpa login, checkout, lalu memantau status pesanan secara real-time. Panel admin/kasir tetap mendukung POS, stok, laporan, dan pengguna.

## Fitur utama

| Modul | Isi |
|---|---|
| **Pelanggan (tanpa login)** | Halaman pilih meja (`/pilih-meja`, dipakai untuk ganti meja) & QR `/meja/{nomor}` mengunci meja di sesi, menu per kategori + pencarian, status stok/sold-out, keranjang (localStorage per meja), catatan, nama pelanggan, metode **Bayar di Kasir / QRIS / E-Wallet**, halaman struk & status live (`Menunggu Pembayaran → Sedang Diproses → Selesai`), lacak pesanan via invoice |
| **Chatbot Mina (AI)** | Barista virtual bergaya visual novel di halaman menu: sprite 3 ekspresi, efek mengetik, pilihan cepat, jawaban AI Gemini, kartu rekomendasi asli dari database (hanya stok > 0), tombol **Tambah ke Keranjang**, serta fallback rekomendasi lokal bila API key kosong/gagal |
| **Antrean pesanan** | `/pesanan`: tab status (aktif, menunggu, dikonfirmasi, diproses, selesai, dibatalkan, semua), pencarian nomor meja/nama/invoice, auto-refresh, tombol **Konfirmasi Bayar → Dimasak/Dibuat → Selesai**, pembatalan dengan alasan & pengembalian stok otomatis |
| **Menu & stok** | CRUD menu dengan foto, deskripsi, harga, kategori, unggulan, stok minimum; update cepat stok inline; riwayat pergerakan stok |
| **Dashboard** | Pesanan aktif (aksi cepat), omzet, laba (admin), grafik 7 hari, menu terlaris, stok kritis |
| **Kasir (POS)** | Grid produk, filter kategori, cari/scan SKU, keranjang, diskon, Tunai/QRIS/E-Wallet/Transfer, kembalian, struk cetak |
| **QR meja** | Generator QR SVG per meja (`/qr-meja?tables=20`) siap cetak, tanpa ekstensi GD |
| **Laporan** | Filter tanggal/metode/status/meja/pelanggan, ringkasan, detail nota, void transaksi (stok kembali), ekspor CSV |
| **Lain-lain** | Manajemen pengguna & kategori, log aktivitas, profil, tema terang/gelap, responsif mobile-first |

Keamanan: password bcrypt, CSRF, validasi server, harga & stok dihitung ulang di server dalam transaksi database atomik. Kasir tidak bisa melihat laba atau mengubah menu. Ringkasan hardening produksi ada di bagian **Deploy ke hosting + domain**.

## Menjalankan aplikasi (lokal / kolaborator)

Kebutuhan: **PHP 8.2+** (`pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`), **Composer**. Tanpa Node/npm.

Setelah clone atau pull terbaru, jalankan dari root proyek:

```bash
composer install
composer run setup
php artisan dev
```

Lalu buka http://localhost:8000 (atau http://127.0.0.1:8000) — halaman utama langsung menuju login admin/kasir.

- **`php artisan dev` adalah alias dari `php artisan serve`** dan disediakan oleh `app/Console/Commands/DevCommand.php`; `composer run dev` juga tersedia. Tanpa alias ini, perintah bawaannya memang `php artisan serve` (Laravel tidak punya `artisan dev`).
- **`composer run setup`** (setara `php artisan kasirku:setup`) otomatis membuat `.env` dari `.env.example`, membuat APP_KEY, membuat `database/database.sqlite`, menjalankan **migrasi aditif**, mengisi data demo **hanya jika database masih baru**, dan membuat tautan `public/storage`. Perintah ini menolak berjalan jika `APP_ENV` bukan `local`/`testing`.
- Database lama di `database/database.sqlite` **tidak dihapus/di-reset**. Backup dulu file database sebelum pull/migrasi. Jangan pernah memakai `migrate:fresh` bila ingin mempertahankan data.
- `.env`, `database/database.sqlite`, `public/storage`, dan `vendor/` memang tidak ikut Git; itulah sebabnya langkah setup di atas wajib dijalankan sekali setelah clone/pull.

Langkah manual bila tidak memakai `composer run setup`:

```bash
copy .env.example .env          # Linux/macOS: cp .env.example .env
php artisan key:generate
# buat file kosong database/database.sqlite
php artisan migrate --seed --force   # --seed HANYA untuk database baru
php artisan storage:link
php artisan serve
```

Jangan jalankan `--seed` berulang di database yang sudah berisi karena `DatabaseSeeder` tidak idempoten.

### Akun demo (hanya untuk pengembangan lokal)

| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | `admin12345` |
| Kasir | `kasir` | `kasir12345` |

**WAJIB ganti kedua password di atas sebelum hosting/domain dipublikasikan.** Admin baru lewat terminal: `php artisan kasirku:create-admin budi "Budi Santoso"`.

## Cara menguji self-order QR meja

1. Halaman utama (`/`) langsung membuka login staf. Untuk pelanggan, buka `/pilih-meja` lalu masukkan nomor meja, atau scan QR `/meja/1` (setara `/order?meja=1`).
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
STORE_NAME="Titik Jemput Space"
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

## Deploy ke hosting + domain (wajib dibaca)

### 1. Document root & HTTPS
- Arahkan **document root** domain/subdomain ke folder **`public/`** (di cPanel: Document Root domain → `/home/user/kasirku/public`). Jangan mengarahkan document root ke root proyek.
- `.env`, `database/database.sqlite`, `storage/logs`, `.git`, dan `vendor.zip` tidak boleh bisa diakses lewat web. Root `.htaccess` hanya pengaman tambahan bila document root tidak bisa diubah; tetap utamakan document root `public/`.
- Aktifkan **HTTPS/SSL** (Let's Encrypt di panel hosting) lalu aktifkan redirect HTTP → HTTPS. HSTS otomatis dikirim aplikasi saat request HTTPS.

### 2. Konfigurasi server produksi
1. Upload/clone proyek (di luar `public_html`), lalu jalankan:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
2. Salin `.env.production.example` menjadi `.env`, lalu:
   ```bash
   php artisan key:generate --force
   ```
   Isi `APP_URL=https://domainanda.com`, identitas toko, koneksi database, dan `GEMINI_API_KEY` (opsional).
3. Pastikan `.env` berisi `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`.
4. Pastikan folder `storage/` dan `bootstrap/cache/` dapat ditulis, lalu:
   ```bash
   php artisan storage:link
   php artisan migrate --force
   php artisan optimize
   ```
   - `migrate --force` hanya menjalankan migrasi aditif; **jangan pernah `migrate:fresh`** di data produksi.
   - Backup file `database/database.sqlite` (atau database MySQL) sebelum migrasi dan secara rutin. Jangan letakkan file backup di dalam `public/`.
   - Setelah mengubah `.env` di server, jalankan `php artisan optimize:clear` lalu `php artisan optimize` lagi.
5. Jika hosting tidak menyediakan SSH/Composer, jalankan `composer install --no-dev --optimize-autoloader` di komputer lalu upload folder `vendor/` bersama proyek; jangan pakai `vendor.zip` mentah di dalam `public/`.

### 3. Wajib sebelum domain go-live
- **Ganti password default `admin` dan `kasir`** melalui menu `/profil` atau `/pengguna`; buat akun staf baru dan nonaktifkan akun demo. Password contoh (`admin12345`, `kasir12345`) sudah diketahui publik karena ada di repo.
- Uji `APP_DEBUG=false`: halaman/URL error harus menampilkan 404 biasa, bukan stack trace.
- Cek halaman login: cookie sesi harus `Secure`, `HttpOnly`, dan `SameSite=Lax` (butuh HTTPS).
- Batasi `GEMINI_API_KEY` di Google AI Studio / Google Cloud (hanya izinkan Generative Language API, pasang kuota & peringatan biaya), karena endpoint chatbot publik bisa dipakai orang luar.
- Disarankan memasang Cloudflare/WAF atau rate limit tambahan di hosting untuk menahan bot/banjir request.

### 4. Hardening yang sudah terpasang di aplikasi
- **Rate limit**: login (5 percobaan gagal/username+IP per menit di aplikasi + 30 request/menit/IP di route), chatbot 30/menit/IP, checkout publik 8/menit/sesi + 30/menit/IP. Jumlah per item self-order maksimal 99.
- **Anti-enumerasi pesanan**: nomor invoice baru acak `INV-YYYYMMDD-XXXXXXXX` (8 karakter), sehingga halaman status/lacak publik tidak bisa ditebak berurutan. Halaman status memakai `X-Robots-Tag: noindex, nofollow` dan `Cache-Control: no-store, private`.
- **Header keamanan**: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, CSP terbatas (`frame-ancestors`, `base-uri`, `form-action`), `X-Permitted-Cross-Domain-Policies: none`, dan HSTS saat HTTPS.
- **Ekspor CSV** dinetralkan dari formula/CSV injection.
- **Dependensi**: `composer audit` bersih (Laravel 12.77). Jalankan `composer audit` dan `composer update` secara berkala.
- Password di-hash bcrypt, CSRF aktif di semua form, output Blade di-escape, upload foto menu dibatasi tipe gambar & 2 MB dengan nama acak, perubahan harga/stok divalidasi di server, serta otorisasi admin/kasir diterapkan di route.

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
