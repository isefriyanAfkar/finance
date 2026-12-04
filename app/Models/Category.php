<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    public const PALETTE = ['#0ea5e9', '#f59e0b', '#8b5cf6', '#ec4899', '#14b8a6', '#ef4444', '#84cc16', '#6366f1', '#f97316', '#06b6d4'];

    protected $fillable =['name', 'type', 'monthly_budget', 'keywords', 'color', 'icon', 'is_fallback'];

    protected function casts(): array
    {
        return [
            'monthly_budget' => 'integer',
            'is_fallback' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function isExpense(): bool
    {
        return $this->type === 'expense';
    }

    /** Nama kategori + kata kunci, huruf kecil. */
    public function matchWords(): array
    {
        $words = [Str::lower($this->name)];
        foreach (explode(',', (string) $this->keywords) as $k) {
            $k = Str::lower(trim($k));
            if ($k !== '') {
                $words[] = $k;
            }
        }

        return array_values(array_unique($words));
    }

    /** Total pengeluaran kategori ini pada bulan berjalan (atau bulan dari $date). */
    public function spentThisMonth(?\DateTimeInterface $date = null): int
    {
        $date = $date ? \Illuminate\Support\Carbon::instance($date) : now();

        return (int) $this->transactions()
            ->whereBetween('occurred_at', [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()])
            ->sum('amount');
    }
}
