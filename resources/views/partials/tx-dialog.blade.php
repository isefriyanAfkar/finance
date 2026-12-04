<dialog id="tx-dialog" class="sheet">
    <form method="POST" action="{{ route('transactions.store') }}" data-default-action="{{ route('transactions.store') }}" data-tx-form class="space-y-4 p-5 sm:p-6">
        @csrf
        <input type="hidden" name="_method" value="POST">

        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold" data-title="Catat transaksi">Catat transaksi</h2>
            <button type="button" data-close class="btn-ghost -mr-2 px-2" aria-label="Tutup">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div class="seg">
            <label><input type="radio" name="type" value="expense" class="sr-only" checked> Pengeluaran</label>
            <label><input type="radio" name="type" value="income" class="sr-only"> Pemasukan</label>
        </div>

        <div>
            <label class="label" for="tx-amount">Nominal</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-lg font-semibold text-slate-400">Rp</span>
                <input id="tx-amount" name="amount" inputmode="decimal" autocomplete="off" required autofocus
                       placeholder="25.000" class="input num pl-12 text-2xl font-bold">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 sm:gap-3">
            <div>
                <label class="label" for="tx-cat">Kategori</label>
                <select id="tx-cat" name="category_id" class="input">
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" data-type="{{ $c->type }}">{{ $c->icon }} {{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="tx-date">Waktu</label>
                <input id="tx-date" type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="input">
            </div>
        </div>

        <div>
            <label class="label" for="tx-note">Catatan</label>
            <input id="tx-note" name="note" maxlength="250" placeholder="opsional" class="input">
        </div>

        <button class="btn-primary w-full py-3 text-base">Simpan</button>
    </form>
</dialog>
