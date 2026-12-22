<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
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

        // Batasi pembuatan pesanan anonim: per sesi (perangkat) dan per IP.
        RateLimiter::for('checkout', function (Request $request) {
            $response = fn (Request $request, array $headers) => response()->json([
                'message' => 'Terlalu banyak percobaan pesanan. Tunggu sebentar lalu coba lagi.',
            ], 429, $headers);

            return [
                Limit::perMinute(8)->by('checkout-session:'.$request->session()->getId())->response($response),
                Limit::perMinute(30)->by('checkout-ip:'.$request->ip())->response($response),
            ];
        });
    }
}
