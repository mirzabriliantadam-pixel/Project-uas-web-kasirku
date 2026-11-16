<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Menerjemahkan pilihan periode (today/week/month/all/custom) menjadi rentang tanggal. */
class DateRange
{
    public const LABELS = [
        'today' => 'Hari ini',
        'week' => '7 hari terakhir',
        'month' => '30 hari terakhir',
        'all' => 'Semua waktu',
    ];

    /** @return array{0: ?string, 1: ?string} [from, to] format Y-m-d */
    public static function resolve(?string $period, ?string $from = null, ?string $to = null): array
    {
        if ($from || $to) {
            return [self::clean($from), self::clean($to)];
        }

        $today = Carbon::today();

        return match ($period) {
            'week' => [$today->copy()->subDays(6)->toDateString(), $today->toDateString()],
            'month' => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
            'all' => [null, null],
            default => [$today->toDateString(), $today->toDateString()],
        };
    }

    private static function clean(?string $date): ?string
    {
        if (! $date) {
            return null;
        }

        try {
            return Carbon::parse($date)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
