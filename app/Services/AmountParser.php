<?php

namespace App\Services;

/**
 * Membaca nominal rupiah gaya Indonesia.
 * "25rb" -> 25000, "1.5jt" -> 1500000, "1.500.000" -> 1500000, "Rp 50.000" -> 50000.
 */
class AmountParser
{
    public static function parse(?string $raw): ?int
    {
        if ($raw === null) {
            return null;
        }

        $s = strtolower(preg_replace('/\s+/', '', $raw));
        $s = preg_replace('/^rp\.?/', '', $s);

        if (preg_match('/^(\d+(?:[.,]\d+)?)(rb|ribu|k|jt|juta)$/', $s, $m)) {
            $n = (float) str_replace(',', '.', $m[1]);
            $mult = in_array($m[2], ['jt', 'juta'], true) ? 1_000_000 : 1_000;

            return (int) round($n * $mult);
        }

        if (preg_match('/^\d+$/', $s)) {
            return (int) $s;
        }

        if (preg_match('/^\d{1,3}([.,]\d{3})+$/', $s)) {
            return (int) preg_replace('/[.,]/', '', $s);
        }

        return null;
    }

    /**
     * Cari nominal di dalam kalimat. Mendukung "2 juta" / "35 ribu" (angka dan satuan terpisah).
     *
     * @return array{0:int,1:string}|null [nominal, sisa teks]
     */
    public static function extract(string $text): ?array
    {
        $tokens = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        for ($i = count($tokens) - 1; $i >= 0; $i--) {
            $next = strtolower($tokens[$i + 1] ?? '');
            if (isset($tokens[$i + 1]) && in_array($next, ['rb', 'ribu', 'k', 'jt', 'juta'], true)) {
                $amount = self::parse($tokens[$i].$next);
                if ($amount !== null) {
                    array_splice($tokens, $i, 2);

                    return [$amount, implode(' ', $tokens)];
                }
            }

            $amount = self::parse($tokens[$i]);
            if ($amount !== null) {
                array_splice($tokens, $i, 1);

                return [$amount, implode(' ', $tokens)];
            }
        }

        return null;
    }

    public static function format(int|float $n): string
    {
        return 'Rp'.number_format((float) $n, 0, ',', '.');
    }
}
