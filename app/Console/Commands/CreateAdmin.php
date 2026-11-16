<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'kasirku:create-admin {username} {name : Nama lengkap (pakai tanda kutip)}';

    protected $description = 'Membuat akun admin lewat terminal (setara create-admin.js di versi lama)';

    public function handle(): int
    {
        $username = $this->argument('username');

        if (! preg_match('/^[A-Za-z0-9_.-]{3,32}$/', $username)) {
            $this->error('Username 3–32 karakter: huruf, angka, _ . -');

            return self::FAILURE;
        }

        if (User::where('username', $username)->exists()) {
            $this->error('Username sudah dipakai.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (min 8 karakter)');

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $this->argument('name'),
            'username' => $username,
            'password' => $password, // di-hash otomatis oleh cast "hashed"
            'role' => 'admin',
        ]);

        ActivityLog::record('ADMIN_BOOTSTRAP', $username, $user->id);
        $this->info("Admin \"{$username}\" dibuat (id {$user->id}).");

        return self::SUCCESS;
    }
}
