@php
    $income = $t->type === 'income';
    $fill = ['type' => $t->type, 'amount' => (string) $t->amount, 'category_id' => $t->category_id, 'note' => $t->note, 'occurred_at' => $t->occurred_at->format('Y-m-d\TH:i')];
@endphp
<li class="group flex items-center gap-3 py-3">
    <span class="grid size-10 shrink-0 place-items-center rounded-xl text-lg" style="background: {{ ($t->category?->color ?? '#64748b') }}1f">
        {{ $t->category?->icon ?? ($income ? '💰' : '📦') }}
    </span>
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium">{{ $t->note ?: ($t->category?->name ?? 'Tanpa kategori') }}</p>
        <p class="truncate text-xs text-slate-500">
            {{ $t->category?->name ?? 'Tanpa kategori' }} · {{ $t->occurred_at->translatedFormat('j M, H:i') }}
            @if ($t->source === 'telegram') · <span title="Dicatat via Telegram">✈︎</span> @endif
        </p>
    </div>
    <p @class(['num shrink-0 text-sm font-semibold', 'text-brand-600 dark:text-brand-500' => $income, 'text-slate-900 dark:text-slate-100' => ! $income])>
        {{ $income ? '+' : '−' }}{{ \App\Services\AmountParser::format($t->amount) }}
    </p>
    @isset($actions)
        <div class="flex shrink-0 items-center">
            <button type="button" class="btn-ghost size-8 p-0" aria-label="Ubah"
                    data-open="tx-dialog" data-title="Ubah transaksi" data-method="PUT"
                    data-action="{{ route('transactions.update', $t) }}"
                    data-fill="{{ json_encode($fill) }}">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
            </button>
            <form method="POST" action="{{ route('transactions.destroy', $t) }}" data-confirm="Hapus transaksi ini?">
                @csrf @method('DELETE')
                <button class="btn-danger size-8 p-0" aria-label="Hapus">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
                </button>
            </form>
        </div>
    @endisset
</li>
