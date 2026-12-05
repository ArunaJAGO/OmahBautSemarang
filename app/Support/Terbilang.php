<?php

namespace App\Support;

class Terbilang
{
    private const WORDS = [
        '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
        'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas',
    ];

    public static function rupiah(float|int|string $amount): string
    {
        $value = (int) round((float) $amount);

        if ($value === 0) {
            return 'Nol Rupiah';
        }

        if ($value < 0) {
            return 'Minus '.trim(self::convert(abs($value))).' Rupiah';
        }

        return trim(preg_replace('/\s+/', ' ', self::convert($value))).' Rupiah';
    }

    private static function convert(int $n): string
    {
        if ($n < 12) {
            return self::WORDS[$n];
        }
        if ($n < 20) {
            return self::convert($n - 10).' Belas';
        }
        if ($n < 100) {
            return self::convert(intdiv($n, 10)).' Puluh '.self::convert($n % 10);
        }
        if ($n < 200) {
            return 'Seratus '.self::convert($n - 100);
        }
        if ($n < 1000) {
            return self::convert(intdiv($n, 100)).' Ratus '.self::convert($n % 100);
        }
        if ($n < 2000) {
            return 'Seribu '.self::convert($n - 1000);
        }
        if ($n < 1000000) {
            return self::convert(intdiv($n, 1000)).' Ribu '.self::convert($n % 1000);
        }
        if ($n < 1000000000) {
            return self::convert(intdiv($n, 1000000)).' Juta '.self::convert($n % 1000000);
        }
        if ($n < 1000000000000) {
            return self::convert(intdiv($n, 1000000000)).' Miliar '.self::convert($n % 1000000000);
        }

        return self::convert(intdiv($n, 1000000000000)).' Triliun '.self::convert($n % 1000000000000);
    }
}
