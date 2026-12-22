<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Onboarding pengembangan lokal: siapkan .env, APP_KEY, SQLite, migrasi,
 * data demo (hanya untuk database baru), dan tautan public/storage.
 *
 * Sengaja memakai `migrate` (aditif), bukan `migrate:fresh`, agar data lama
 * yang sudah ada di database/database.sqlite tidak terhapus.
 */
class SetupCommand extends Command
{
    protected $signature = 'kasirku:setup
        {--force : Jalankan meskipun APP_ENV di .env bukan local/testing}';

    protected $description = 'Siapkan proyek untuk pengembangan lokal (.env, APP_KEY, database, migrasi, data demo, storage link)';

    public function handle(): int
    {
        $envPath = base_path('.env');
        $examplePath = base_path('.env.example');

        if (! file_exists($envPath)) {
            if (! file_exists($examplePath)) {
                $this->error('File .env.example tidak ditemukan.');

                return self::FAILURE;
            }

            if (! copy($examplePath, $envPath)) {
                $this->error('Gagal menyalin .env.example menjadi .env. Periksa izin folder proyek.');

                return self::FAILURE;
            }

            $this->info('Membuat .env dari .env.example.');
        }

        $envContents = (string) file_get_contents($envPath);
        $isLocal = (bool) preg_match('/^APP_ENV\s*=\s*["\']?(local|testing)["\']?\s*$/m', $envContents);

        if (! $isLocal && ! $this->option('force')) {
            $this->error('Setup lokal dibatalkan: APP_ENV di .env bukan local/testing.');
            $this->line('Untuk produksi gunakan .env.production.example dan langkah manual di README.');

            return self::FAILURE;
        }

        if (empty(config('app.key'))) {
            $this->call('key:generate', ['--force' => true]);
        }

        if (empty(config('app.key'))) {
            $this->error('APP_KEY masih kosong. Pastikan baris APP_KEY= ada di .env.');

            return self::FAILURE;
        }

        $freshDatabase = false;
        $defaultConnection = (string) config('database.default');

        if ($defaultConnection === 'sqlite') {
            $dbPath = (string) config('database.connections.sqlite.database');

            if ($dbPath !== '' && $dbPath !== ':memory:') {
                $dir = dirname($dbPath);
                if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
                    $this->error("Folder database tidak dapat dibuat: {$dir}");

                    return self::FAILURE;
                }

                $freshDatabase = ! file_exists($dbPath) || filesize($dbPath) === 0;

                if (! file_exists($dbPath) && ! @touch($dbPath)) {
                    $this->error("File database SQLite tidak dapat dibuat: {$dbPath}");

                    return self::FAILURE;
                }
            }
        } else {
            try {
                $freshDatabase = ! Schema::hasTable('users');
            } catch (Throwable) {
                // Biarkan `migrate` yang menampilkan error koneksi yang jelas.
                $freshDatabase = false;
            }
        }

        $this->info('Menjalankan migrasi database (aditif, tanpa menghapus data)...');
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            $this->error('Migrasi gagal. Periksa konfigurasi database di .env.');

            return self::FAILURE;
        }

        if ($freshDatabase) {
            $this->info('Database baru terdeteksi — mengisi data demo...');
            if ($this->call('db:seed', ['--force' => true]) !== self::SUCCESS) {
                $this->error('Seeder gagal.');

                return self::FAILURE;
            }
        } else {
            $this->line('Database sudah berisi data — seeder dilewati agar data lama tidak tersentuh.');
        }

        if (! file_exists(public_path('storage'))) {
            if ($this->call('storage:link') !== self::SUCCESS) {
                $this->warn('Tautan public/storage gagal dibuat. Jalankan manual: php artisan storage:link');
            }
        } else {
            $this->line('Tautan public/storage sudah tersedia.');
        }

        $this->newLine();
        $this->info('Setup selesai. Jalankan server dengan: php artisan dev');
        $this->line('Lalu buka http://localhost:8000');

        if ($freshDatabase) {
            $this->warn('Akun demo dibuat: admin / admin12345 dan kasir / kasir12345. Ganti password sebelum produksi.');
        }

        return self::SUCCESS;
    }
}
