<?php

if (! function_exists('rupiah')) {
    /** Format angka menjadi "Rp 12.500". */
    function rupiah(int|float|string|null $amount): string
    {
        return 'Rp '.number_format((float) ($amount ?? 0), 0, ',', '.');
    }
}

if (! function_exists('rupiah_short')) {
    /** Format ringkas untuk label grafik: 1,2 jt / 850 rb. */
    function rupiah_short(int|float $amount): string
    {
        if ($amount >= 1_000_000) {
            return rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',').' jt';
        }

        if ($amount >= 1_000) {
            return round($amount / 1_000).' rb';
        }

        return (string) (int) $amount;
    }
}
