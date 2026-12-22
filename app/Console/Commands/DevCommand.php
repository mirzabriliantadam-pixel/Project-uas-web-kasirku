<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand;

/**
 * Alias praktis: `php artisan dev` = `php artisan serve`.
 *
 * Perintah `dev` tidak disediakan bawaan Laravel; kelas ini mewarisi seluruh
 * opsi ServeCommand (--host, --port, --tries, --no-reload).
 */
class DevCommand extends ServeCommand
{
    protected $name = 'dev';

    protected $description = 'Jalankan server pengembangan lokal (alias dari php artisan serve)';
}
