@props(['title' => null, 'categories' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#059669">
    <title>{{ $title ?? 'Ringkasan' }} · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen pb-24 md:pb-10">
    @php
        $nav = [
            ['route' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z'],
            ['route' => 'transactions.index', 'label' => 'Transaksi', 'icon' => 'M4 6h16M4 12h16M4 18h10'],
            ['route' => 'categories.index', 'label' => 'Anggaran', 'icon' => 'M12 2a10 10 0 1 0 10 10H12V2zm2 0v8h8a10 10 0 0 0-8-8z'],
        ];
    @endphp

    {{-- Header --}}
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/80 backdrop-blur dark:border-slate-800 dark:bg-slate-950/80">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <span class="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-sm">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg>
                </span>
                <span class="text-lg font-bold tracking-tight">{{ config('app.name') }}</span>
            </a>
            <nav class="hidden items-center gap-1 md:flex">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}"
                       @class([
                           'rounded-lg px-3.5 py-2 text-sm font-medium transition',
                           'bg-brand-50 text-brand-700 dark:bg-brand-900/40 dark:text-brand-100' => request()->routeIs($item['route']),
                           'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' => ! request()->routeIs($item['route']),
                       ])>{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <button type="button" data-open="tx-dialog" class="btn-primary hidden md:inline-flex">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                Catat
            </button>
        </div>
    </header>

    @if (session('ok'))
        <div id="toast" class="fixed inset-x-0 top-20 z-50 mx-auto w-fit rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white shadow-lg dark:bg-white dark:text-slate-900">
            {{ session('ok') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mx-auto mt-4 max-w-6xl px-4">
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300">
                {{ $errors->first() }}
            </div>
        </div>
    @endif

    <main class="mx-auto max-w-6xl px-4 py-6">
        {{ $slot }}
    </main>

    {{-- Navigasi bawah (ponsel) --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden dark:border-slate-800 dark:bg-slate-950/95">
        <div class="mx-auto grid max-w-md grid-cols-4 items-center">
            @foreach ($nav as $i => $item)
                @if ($i === 2)
                    <div class="flex justify-center">
                        <button type="button" data-open="tx-dialog" aria-label="Catat transaksi"
                                class="-mt-6 grid size-14 place-items-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/30 active:scale-95">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                        </button>
                    </div>
                @endif
                <a href="{{ route($item['route']) }}"
                   @class([
                       'flex flex-col items-center gap-1 py-2.5 text-[11px] font-medium',
                       'text-brand-600 dark:text-brand-500' => request()->routeIs($item['route']),
                       'text-slate-500' => ! request()->routeIs($item['route']),
                   ])>
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="{{ $item['icon'] }}"/></svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </nav>

    @include('partials.tx-dialog', ['categories' => $categories ?? \App\Models\Category::orderBy('type')->orderBy('name')->get()])
</body>
</html>
