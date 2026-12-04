@php
    $rp = fn ($n) => \App\Services\AmountParser::format($n);
    $expense = $categories->where('type', 'expense');
    $income = $categories->where('type', 'income');
    $totalBudget = $expense->sum('monthly_budget');
    $totalSpent = $expense->sum('spent');
@endphp

<x-layouts.app title="Anggaran" :categories="$categories">
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Kategori & anggaran</h1>
            <p class="text-sm text-slate-500">{{ now()->translatedFormat('F Y') }} · terpakai <span class="num font-medium text-slate-700 dark:text-slate-300">{{ $rp($totalSpent) }}</span> dari <span class="num font-medium text-slate-700 dark:text-slate-300">{{ $rp($totalBudget) }}</span></p>
        </div>
        <button type="button" class="btn-primary" data-open="cat-dialog">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
            <span class="hidden sm:inline">Kategori</span>
        </button>
    </div>

    @foreach (['Pengeluaran' => $expense, 'Pemasukan' => $income] as $heading => $list)
        <h2 class="mt-6 mb-3 text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $heading }}</h2>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($list as $c)
                @php
                    $pct = $c->monthly_budget > 0 ? round($c->spent / $c->monthly_budget * 100) : null;
                    $bar = $pct === null ? 0 : min(100, $pct);
                    $fill = ['name' => $c->name, 'type' => $c->type, 'monthly_budget' => (string) $c->monthly_budget, 'keywords' => $c->keywords, 'color' => $c->color ?? '#64748b', 'icon' => $c->icon];
                @endphp
                <div class="card p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 place-items-center rounded-xl text-lg" style="background: {{ $c->color ?? '#64748b' }}1f">{{ $c->icon ?? '🏷' }}</span>
                            <div>
                                <p class="font-semibold">{{ $c->name }}</p>
                                @if ($c->isExpense())
                                    <p class="num text-xs text-slate-500">{{ $c->monthly_budget ? $rp($c->monthly_budget).' / bulan' : 'Tanpa anggaran' }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="flex">
                            <button type="button" class="btn-ghost size-8 p-0" aria-label="Ubah"
                                    data-open="cat-dialog" data-title="Ubah kategori" data-method="PUT"
                                    data-action="{{ route('categories.update', $c) }}"
                                    data-fill="{{ json_encode($fill) }}">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                            </button>
                            <form method="POST" action="{{ route('categories.destroy', $c) }}" data-confirm="Hapus kategori {{ $c->name }}? Transaksinya tetap tersimpan tanpa kategori.">
                                @csrf @method('DELETE')
                                <button class="btn-danger size-8 p-0" aria-label="Hapus">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                    @if ($c->isExpense())
                        <div class="mt-4 flex items-center justify-between text-xs">
                            <span class="num text-slate-500">Terpakai {{ $rp($c->spent) }}</span>
                            @if ($pct !== null)
                                <span @class(['num font-semibold', 'text-rose-600' => $pct >= 100, 'text-amber-600' => $pct >= 80 && $pct < 100, 'text-slate-500' => $pct < 80])>{{ $pct }}%</span>
                            @endif
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full" style="width: {{ $bar }}%; background: {{ $pct >= 100 ? '#f43f5e' : ($pct >= 80 ? '#f59e0b' : ($c->color ?? '#10b981')) }}"></div>
                        </div>
                    @endif
                    @if ($c->keywords)
                        <p class="mt-3 truncate text-xs text-slate-400" title="{{ $c->keywords }}">Kata kunci bot: {{ $c->keywords }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-400">Belum ada.</p>
            @endforelse
        </div>
    @endforeach

    <dialog id="cat-dialog" class="sheet">
        <form method="POST" action="{{ route('categories.store') }}" data-default-action="{{ route('categories.store') }}" class="space-y-4 p-5 sm:p-6">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold" data-title="Kategori baru">Kategori baru</h2>
                <button type="button" data-close class="btn-ghost -mr-2 px-2" aria-label="Tutup">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div class="seg">
                <label><input type="radio" name="type" value="expense" class="sr-only" checked> Pengeluaran</label>
                <label><input type="radio" name="type" value="income" class="sr-only"> Pemasukan</label>
            </div>
            <div class="grid grid-cols-[4.5rem_1fr] gap-3">
                <div>
                    <label class="label" for="cat-icon">Ikon</label>
                    <input id="cat-icon" name="icon" maxlength="4" placeholder="☕" class="input text-center text-lg">
                </div>
                <div>
                    <label class="label" for="cat-name">Nama</label>
                    <input id="cat-name" name="name" maxlength="30" required autofocus placeholder="Kopi" class="input">
                </div>
            </div>
            <div class="grid grid-cols-[1fr_4.5rem] gap-3">
                <div>
                    <label class="label" for="cat-budget">Anggaran / bulan</label>
                    <input id="cat-budget" name="monthly_budget" inputmode="decimal" placeholder="300.000" class="input num">
                </div>
                <div>
                    <label class="label" for="cat-color">Warna</label>
                    <input id="cat-color" type="color" name="color" value="#10b981" class="input h-[42px] p-1">
                </div>
            </div>
            <div>
                <label class="label" for="cat-kw">Kata kunci bot</label>
                <input id="cat-kw" name="keywords" placeholder="kopi, starbucks, janji jiwa" class="input">
                <p class="mt-1 text-xs text-slate-400">Pesan Telegram yang mengandung kata ini otomatis masuk kategori ini.</p>
            </div>
            <button class="btn-primary w-full py-3 text-base">Simpan</button>
        </form>
    </dialog>
</x-layouts.app>
