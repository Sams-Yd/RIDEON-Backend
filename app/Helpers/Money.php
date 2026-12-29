<?php

namespace App\Helpers;

class Money
{
    // Mengonversi nominal desimal ke satuan sen
    public static function cents(string $amount): int
    {
        [$whole, $fraction] = explode('.', $amount);

        return ((int) $whole * 100) + (int) $fraction;
    }

    // Menjumlahkan nominal tanpa floating point
    public static function add(string $first, string $second): string
    {
        return self::format(self::cents($first) + self::cents($second));
    }

    // Mengubah satuan sen menjadi string desimal
    public static function format(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absolute = abs($amount);

        return $sign.sprintf(
            '%d.%02d',
            intdiv($absolute, 100),
            $absolute % 100
        );
    }
}
