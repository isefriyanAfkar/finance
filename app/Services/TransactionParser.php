<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Mengubah pesan bebas menjadi transaksi.
 *
 * Contoh:
 *   "makan 25rb"                 -> keluar, Makan, 25.000
 *   "kopi susu 18k"              -> keluar, kategori dengan kata kunci "kopi"
 *   "+ bonus proyek 2 juta"      -> masuk (tanda + memaksa pemasukan)
 *   "gaji 5jt"                   -> masuk, karena Gaji adalah kategori pemasukan
 */
class TransactionParser
{
    /**
     * @param  Collection<int, Category>  $categories
     * @return array{type:string, amount:int, category:?Category, note:string}|null
     */
    public static function parse(string $text, Collection $categories): ?array
    {
        $text = trim($text);
        $forceIncome = false;
        $forceExpense = false;

        if (Str::startsWith($text, '+')) {
            $forceIncome = true;
            $text = ltrim(substr($text, 1));
        } elseif (Str::startsWith($text, '-')) {
            $forceExpense = true;
            $text = ltrim(substr($text, 1));
        }

        $extracted = AmountParser::extract($text);
        if ($extracted === null) {
            return null;
        }
        [$amount, $rest] = $extracted;
        if ($amount <= 0) {
            return null;
        }

        $note = trim($rest);
        $category = self::matchCategory($note, $categories, $forceIncome ? 'income' : ($forceExpense ? 'expense' : null));

        $type = $forceIncome ? 'income' : ($forceExpense ? 'expense' : ($category?->type ?? 'expense'));

        if ($category === null || $category->type !== $type) {
            $category = $categories->first(fn (Category $c) => $c->type === $type && $c->is_fallback)
                ?? $categories->first(fn (Category $c) => $c->type === $type);
        }

        return [
            'type' => $type,
            'amount' => $amount,
            'category' => $category,
            'note' => $note,
        ];
    }

    /**
     * Cocokkan nama kategori atau kata kuncinya dengan teks. Kata kunci terpanjang menang.
     */
    public static function matchCategory(string $note, Collection $categories, ?string $type = null): ?Category
    {
        $haystack = ' '.Str::lower($note).' ';
        $best = null;
        $bestLen = 0;

        foreach ($categories as $category) {
            if ($type !== null && $category->type !== $type) {
                continue;
            }
            foreach ($category->matchWords() as $word) {
                $len = mb_strlen($word);
                if ($len > $bestLen && str_contains($haystack, ' '.$word.' ')) {
                    $best = $category;
                    $bestLen = $len;
                }
            }
        }

        return $best;
    }
}
