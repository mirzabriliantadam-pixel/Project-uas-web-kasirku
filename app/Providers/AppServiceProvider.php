<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Tampilan pagination kustom (tanpa Tailwind/Bootstrap)
        Paginator::defaultView('vendor.pagination.kasirku');
        Paginator::defaultSimpleView('vendor.pagination.kasirku');
    }
}
