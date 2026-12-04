<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Services\AmountParser;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->query('m', now()->format('Y-m'));
        try {
            $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        } catch (\Throwable) {
            $start = now()->startOfMonth();
        }

        $query = Transaction::with('category')
            ->between($start, $start->copy()->endOfMonth())
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('c'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('note', 'like', "%{$s}%")->orWhere('raw_text', 'like', "%{$s}%")));

        $totals = (clone $query)->reorder()->selectRaw('type, SUM(amount) as total')->groupBy('type')->pluck('total', 'type');

        return view('transactions.index', [
            'transactions' => $query->latest('occurred_at')->latest('id')->paginate(30)->withQueryString(),
            'categories' => Category::orderBy('type')->orderBy('name')->get(),
            'month' => $start,
            'totals' => $totals,
        ]);
    }

    public function store(Request $request)
    {
        Transaction::create($this->validated($request) + ['source' => 'web']);

        return back()->with('ok', 'Transaksi tersimpan.');
    }

    public function update(Request $request, Transaction $transaction)
    {
        $transaction->update($this->validated($request));

        return back()->with('ok', 'Transaksi diperbarui.');
    }

    public function destroy(Transaction $transaction)
    {
        $transaction->delete();

        return back()->with('ok', 'Transaksi dihapus.');
    }

    public function export(Request $request)
    {
        $month = $request->query('m', now()->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $rows = Transaction::with('category')->between($start, $start->copy()->endOfMonth())->orderBy('occurred_at')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Tipe', 'Kategori', 'Nominal', 'Catatan', 'Sumber']);
            foreach ($rows as $t) {
                fputcsv($out, [
                    $t->occurred_at->format('Y-m-d H:i'),
                    $t->type === 'income' ? 'Masuk' : 'Keluar',
                    $t->category?->name,
                    $t->amount,
                    $t->note,
                    $t->source,
                ]);
            }
            fclose($out);
        }, "keuangan-{$month}.csv", ['Content-Type' => 'text/csv']);
    }

    private function validated(Request $request): array
    {
        $request->merge(['amount' => AmountParser::parse((string) $request->input('amount'))]);

        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'amount' => ['required', 'integer', 'min:1'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'note' => ['nullable', 'string', 'max:250'],
            'occurred_at' => ['required', 'date'],
        ], [
            'amount.required' => 'Nominal tidak terbaca. Contoh: 25000, 25rb, 1.5jt',
        ]);

        // Pastikan tipe transaksi sama dengan tipe kategorinya.
        if (! empty($data['category_id'])) {
            $data['type'] = Category::find($data['category_id'])->type;
        }

        return $data;
    }
}
