@php
    $rp = fn ($n) => \App\Services\AmountParser::format($n);
    $in = (int) ($totals['income'] ?? 0);
    $out = (int) ($totals['expense'] ?? 0);
    $grouped = $transactions->getCollection()->groupBy(fn ($t) => $t->occurred_at->toDateString());
@endphp

<x-layouts.app title="Transaksi" :categories="$categories">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-2">
            <a href="{{ route('transactions.index', array_merge(request()->query(), ['m' => $month->copy()->subMonth()->format('Y-m'), 'page' => null])) }}" class="btn-ghost size-9 p-0" aria-label="Bulan sebelumnya">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <h1 class="text-xl font-bold tracking-tight sm:text-2xl">{{ $month->translatedFormat('F Y') }}</h1>
            @if ($month->lt(now()->startOfMonth()))
                <a href="{{ route('transactions.index', array_merge(request()->query(), ['m' => $month->copy()->addMonth()->format('Y-m'), 'page' => null])) }}" class="btn-ghost size-9 p-0" aria-label="Bulan berikutnya">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                </a>
            @endif
        </div>
        <a href="{{ route('transactions.export', ['m' => $month->format('Y-m')]) }}" class="btn-ghost border border-slate-200 dark:border-slate-700">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>
            Unduh CSV
        </a>
    </div>

    <div class="mb-4 grid grid-cols-3 gap-3">
        <div class="card p-4">
            <p class="text-xs text-slate-500">Pemasukan</p>
            <p class="num mt-1 text-sm font-bold text-brand-600 sm:text-lg">{{ $rp($in) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500">Pengeluaran</p>
            <p class="num mt-1 text-sm font-bold sm:text-lg">{{ $rp($out) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-slate-500">Selisih</p>
            <p @class(['num mt-1 text-sm font-bold sm:text-lg', 'text-rose-600' => $in - $out < 0])>{{ $in - $out < 0 ? '−' : '' }}{{ $rp(abs($in - $out)) }}</p>
        </div>
    </div>

    <form method="GET" class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto_auto]">
        <input type="hidden" name="m" value="{{ $month->format('Y-m') }}">
        <input name="q" value="{{ request('q') }}" placeholder="Cari catatan…" class="input">
        <select name="type" class="input sm:w-40">
            <option value="">Semua tipe</option>
            <option value="expense" @selected(request('type') === 'expense')>Pengeluaran</option>
            <option value="income" @selected(request('type') === 'income')>Pemasukan</option>
        </select>
        <select name="c" class="input sm:w-44">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected((string) request('c') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <button class="btn-primary">Saring</button>
    </form>

    <div class="card px-4 sm:px-6">
        @forelse ($grouped as $day => $items)
            @php
                $d = \Illuminate\Support\Carbon::parse($day);
                $dayOut = $items->where('type', 'expense')->sum('amount');
            @endphp
            <div class="flex items-center justify-between border-b border-slate-100 pt-5 pb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase dark:border-slate-800">
                <span>{{ $d->isToday() ? 'Hari ini' : ($d->isYesterday() ? 'Kemarin' : $d->translatedFormat('l, j F')) }}</span>
                @if ($dayOut > 0)<span class="num normal-case">−{{ $rp($dayOut) }}</span>@endif
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($items as $t)
                    @include('partials.tx-row', ['t' => $t, 'actions' => true])
                @endforeach
            </ul>
        @empty
            <div class="py-16 text-center text-sm text-slate-400">
                Tidak ada transaksi.<br>
                <button type="button" data-open="tx-dialog" class="mt-3 font-medium text-brand-600 hover:underline">Catat transaksi</button>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $transactions->links() }}</div>
</x-layouts.app>
