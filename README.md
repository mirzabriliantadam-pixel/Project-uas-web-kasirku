# KasirKu — Aplikasi Kasir (Cashier / POS) dengan Laravel 12

Versi Laravel dari proyek **StokCerdas** (Node.js + LocalStorage). Tema diganti menjadi **kasir**, UI/UX dirombak, dan data kini tersimpan di database.

## Fitur

| Modul | Isi |
|---|---|
| **Login & peran** | Admin & Kasir, batas percobaan login, akun bisa dinonaktifkan, log aktivitas (setara `audit_log` lama) |
| **Dashboard** | Omzet, laba (admin), jumlah transaksi, rata-rata nota, grafik 7 hari, produk terlaris, stok kritis, metode bayar |
| **Kasir (POS)** | Grid produk + filter kategori, cari nama / scan SKU, keranjang, diskon (Rp / %), Tunai·QRIS·Transfer, uang cepat, kembalian, nota cetak, pintasan `/` `F2` `F9` |
| **Produk & Stok** | CRUD produk, SKU otomatis, stok masuk/keluar/opname, peringatan stok menipis, riwayat pergerakan stok |
| **Laporan** | Filter tanggal/metode/status, ringkasan, lihat nota, **batalkan transaksi (stok kembali)**, ekspor CSV |
| **Admin** | Kelola pengguna, kategori, log aktivitas. Pengaman: minimal 1 admin aktif |
| **UI** | Responsif (HP/tablet/desktop), mode gelap, toast, dialog konfirmasi, tanpa Node/npm |

Keamanan: password di-hash (bcrypt), CSRF, validasi server, harga & stok dihitung ulang di server saat checkout (transaksi database atomik), kasir tidak bisa melihat laba / mengubah produk.

## Cara menjalankan

Kebutuhan: **PHP 8.2+** (ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`) dan **Composer**.

```bash
composer install
php artisan migrate:fresh --seed
php artisan serve
```

Buka http://localhost:8000

> File `.env` sudah disertakan (lengkap dengan `APP_KEY`). Bila hilang: `copy .env.example .env` lalu `php artisan key:generate`.
> Database default adalah SQLite (`database/database.sqlite`, sudah ada filenya) — tidak perlu install MySQL.

### Akun demo (dari seeder)

| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | `admin12345` |
| Kasir | `kasir` | `kasir12345` |

**Ganti password sebelum dipakai sungguhan.** Admin baru lewat terminal: `php artisan kasirku:create-admin budi "Budi Santoso"`.

### Memakai MySQL (XAMPP)

Buat database `kasirku`, lalu di `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kasirku
DB_USERNAME=root
DB_PASSWORD=
```

lalu `php artisan migrate:fresh --seed`.

## Struktur penting

```
app/Http/Controllers/    Auth, Dashboard, Pos, Product, Category, Report, User, ActivityLog, Profile
app/Http/Middleware/     EnsureRole (admin/kasir), EnsureUserIsActive
app/Models/              User, Category, Product, StockMovement, Transaction, TransactionItem, ActivityLog
database/migrations/     skema tabel
database/seeders/        akun, produk, 14 hari transaksi demo
resources/views/         Blade (layouts, pos, products, reports, users, ...)
public/css/app.css       design system (terang/gelap)
public/js/               app.js (global), pos.js (kasir), products.js
routes/web.php           seluruh rute + pembatasan peran
```

## Pemetaan dari StokCerdas (Node.js)

| Lama | Baru |
|---|---|
| `server.js` (Express + JWT) | Laravel + sesi (guard `web`) |
| `schema.sql` / `db.js` (SQLite) | `database/migrations` (Eloquent) |
| `create-admin.js` | `php artisan kasirku:create-admin` |
| `audit_log` | tabel `activity_logs` |
| Data di LocalStorage (`app.js`) | tabel `products`, `transactions`, `transaction_items`, `stock_movements` |
| Halaman Dashboard / Kelola Stok / Kasir / Laporan | sama, dengan UI baru + fitur tambahan |
