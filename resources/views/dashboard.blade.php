@php
    $rp = fn ($n) => \App\Services\AmountParser::format($n);
    $withBudget = $s['categories']->where('budget', '>', 0)->sortByDesc('percent');
    $composition = $s['categories']->where('spent_period', '>', 0)->sortByDesc('spent_period')->values();
    $compositionData = $composition->map(fn ($c) => ['name' => $c['name'], 'value' => $c['spent_period'], 'color' => $c['color']]);
    $budgetPct = $s['total_budget'] > 0 ? min(100, round($s['total_spent_month'] / $s['total_budget'] * 100)) : 0;
@endphp

<x-layouts.app title="Ringkasan" :categories="$categories">
    {{-- Periode --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ \App\Services\ReportService::PERIODS[$period] }}</p>
            <div class="mt-1 flex items-center gap-2">
                <a href="{{ route('dashboard', ['p' => $period, 'd' => $prev]) }}" class="btn-ghost size-9 p-0" aria-label="Sebelumnya">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
                </a>
                <h1 class="text-xl font-bold tracking-tight sm:text-2xl">{{ $s['label'] }}</h1>
                @unless ($isCurrent)
                    <a href="{{ route('dashboard', ['p' => $period, 'd' => $next]) }}" class="btn-ghost size-9 p-0" aria-label="Berikutnya">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
                    </a>
                @endunless
            </div>
        </div>
        <div class="seg w-full sm:w-72">
            @foreach (['hari' => 'Harian', 'minggu' => 'Mingguan', 'bulan' => 'Bulanan'] as $key => $label)
                <a href="{{ route('dashboard', ['p' => $key]) }}" aria-current="{{ $period === $key ? 'true' : 'false' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    {{-- Kartu utama --}}
    <section class="grid gap-4 lg:grid-cols-3">
        <div class="card relative overflow-hidden bg-gradient-to-br from-brand-600 to-brand-900 p-6 text-white lg:col-span-1 dark:from-brand-700 dark:to-brand-900">
            <div class="absolute -top-10 -right-10 size-40 rounded-full bg-white/10"></div>
            <p class="text-sm font-medium text-brand-100">Arus kas bersih</p>
            <p class="num mt-2 text-3xl font-bold tracking-tight">{{ $s['net'] < 0 ? '−' : '' }}{{ $rp(abs($s['net'])) }}</p>
            <div class="mt-6 grid grid-cols-2 gap-4 border-t border-white/15 pt-4 text-sm">
                <div>
                    <p class="text-brand-100">Pemasukan</p>
                    <p class="num mt-0.5 font-semibold">{{ $rp($s['income']) }}</p>
                </div>
                <div>
                    <p class="text-brand-100">Pengeluaran</p>
                    <p class="num mt-0.5 font-semibold">{{ $rp($s['expense']) }}</p>
                </div>
            </div>
            @if ($s['expense_change'] !== null)
                <p class="mt-4 inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-xs font-medium">
                    {{ $s['expense_change'] > 0 ? '▲' : '▼' }} {{ abs($s['expense_change']) }}% pengeluaran vs periode lalu
                </p>
            @endif
        </div>

        <div class="card p-6">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Anggaran bulan ini</p>
                    <p class="num mt-2 text-2xl font-bold tracking-tight">{{ $rp($s['total_spent_month']) }}</p>
                    <p class="num text-sm text-slate-500">dari {{ $rp($s['total_budget']) }}</p>
                </div>
                <span @class([
                    'chip',
                    'bg-brand-50 text-brand-700 dark:bg-brand-900/40 dark:text-brand-100' => $budgetPct < 80,
                    'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' => $budgetPct >= 80 && $budgetPct < 100,
                    'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300' => $budgetPct >= 100,
                ])>{{ $budgetPct }}%</span>
            </div>
            <div class="mt-5 h-2.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                <div @class([
                    'h-full rounded-full transition-all',
                    'bg-brand-500' => $budgetPct < 80,
                    'bg-amber-500' => $budgetPct >= 80 && $budgetPct < 100,
                    'bg-rose-500' => $budgetPct >= 100,
                ]) style="width: {{ $budgetPct }}%"></div>
            </div>
            <p class="mt-3 text-sm text-slate-500">
                @if ($s['total_budget'] === 0)
                    Belum ada anggaran. <a href="{{ route('categories.index') }}" class="font-medium text-brand-600 hover:underline">Atur sekarang</a>
                @elseif ($s['budget_left'] >= 0)
                    Sisa <span class="num font-semibold text-slate-900 dark:text-white">{{ $rp($s['budget_left']) }}</span>
                @else
                    Lewat <span class="num font-semibold text-rose-600">{{ $rp(-$s['budget_left']) }}</span>
                @endif
            </p>
        </div>

        <div class="card p-6">
            <p class="text-sm font-medium text-slate-500">Jatah aman per hari</p>
            @if ($s['daily_allowance'] !== null)
                <p class="num mt-2 text-2xl font-bold tracking-tight">{{ $rp($s['daily_allowance']) }}</p>
                <p class="text-sm text-slate-500">sampai akhir bulan agar tidak lewat anggaran</p>
            @else
                <p class="mt-2 text-2xl font-bold tracking-tight text-slate-300 dark:text-slate-700">—</p>
                <p class="text-sm text-slate-500">Muncul untuk bulan berjalan yang punya anggaran.</p>
            @endif
            <div class="mt-4 rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs text-slate-500 dark:bg-slate-800/60">
                Catat cepat dari Telegram: <span class="font-mono text-slate-700 dark:text-slate-300">makan 25rb</span>
            </div>
        </div>
    </section>

    {{-- Grafik --}}
    <section class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <div class="flex items-baseline justify-between gap-2">
                <h2 class="font-semibold">Pengeluaran {{ $period === 'hari' ? 'per jam' : 'per hari' }}</h2>
                @if ($period !== 'hari' && $s['expense'] > 0)
                    <p class="num text-sm text-slate-500">rata-rata {{ $rp($s['expense'] / max(1, collect($s['series'])->filter(fn ($r) => $r['expense'] > 0)->count())) }} / hari aktif</p>
                @endif
            </div>
            <div class="mt-4 h-72"><canvas id="chart-flow"></canvas></div>
            <script type="application/json" id="chart-flow-data">@json($s['series'])</script>
        </div>

        <div class="card p-6">
            <h2 class="font-semibold">Ke mana uangnya?</h2>
            @if ($composition->isEmpty())
                <div class="grid h-64 place-items-center text-center text-sm text-slate-400">Belum ada pengeluaran<br>di periode ini.</div>
            @else
                <div class="relative mt-4 h-44">
                    <canvas id="chart-cat"></canvas>
                    <div class="pointer-events-none absolute inset-0 grid place-items-center text-center">
                        <div>
                            <p class="text-xs text-slate-500">Total</p>
                            <p class="num text-sm font-bold">{{ $rp($s['expense']) }}</p>
                        </div>
                    </div>
                </div>
                <script type="application/json" id="chart-cat-data">@json($compositionData)</script>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($composition->take(5) as $c)
                        <li class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2 truncate"><span class="size-2.5 shrink-0 rounded-full" style="background: {{ $c['color'] }}"></span>{{ $c['name'] }}</span>
                            <span class="num shrink-0 text-slate-500">{{ $s['expense'] > 0 ? round($c['spent_period'] / $s['expense'] * 100) : 0 }}%</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section class="mt-4 grid gap-4 lg:grid-cols-5">
        {{-- Anggaran per kategori --}}
        <div class="card p-6 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Anggaran per kategori</h2>
                <a href="{{ route('categories.index') }}" class="text-sm font-medium text-brand-600 hover:underline">Atur</a>
            </div>
            @if ($withBudget->isEmpty())
                <p class="mt-6 text-sm text-slate-400">Belum ada kategori dengan anggaran.</p>
            @else
                <ul class="mt-5 space-y-4">
                    @foreach ($withBudget as $c)
                        @php $p = min(100, $c['percent']); @endphp
                        <li>
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium">{{ $c['icon'] }} {{ $c['name'] }}</span>
                                <span class="num text-slate-500">{{ $rp($c['spent_month']) }} / {{ $rp($c['budget']) }}</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full" style="width: {{ $p }}%; background: {{ $c['percent'] >= 100 ? '#f43f5e' : ($c['percent'] >= 80 ? '#f59e0b' : $c['color']) }}"></div>
                            </div>
                            @if ($c['remaining'] < 0)
                                <p class="mt-1 text-xs font-medium text-rose-600">Lewat {{ $rp(-$c['remaining']) }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Transaksi terbaru --}}
        <div class="card p-6 lg:col-span-3">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Transaksi terbaru</h2>
                <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-brand-600 hover:underline">Lihat semua</a>
            </div>
            @if ($s['recent']->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-400 dark:border-slate-700">
                    Belum ada transaksi di periode ini.<br>
                    <button type="button" data-open="tx-dialog" class="mt-3 font-medium text-brand-600 hover:underline">Catat yang pertama</button>
                </div>
            @else
                <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($s['recent'] as $t)
                        @include('partials.tx-row', ['t' => $t])
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
</x-layouts.app>
