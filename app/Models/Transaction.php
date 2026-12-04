<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = ['category_id', 'type', 'amount', 'note', 'occurred_at', 'source', 'raw_text'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeBetween(Builder $q, $from, $to): Builder
    {
        return $q->whereBetween('occurred_at', [$from, $to]);
    }

    public function scopeExpense(Builder $q): Builder
    {
        return $q->where('type', 'expense');
    }

    public function scopeIncome(Builder $q): Builder
    {
        return $q->where('type', 'income');
    }
}
