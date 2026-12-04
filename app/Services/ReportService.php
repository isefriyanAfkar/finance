<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

class ReportService
{
    public const PERIODS = ['hari' => 'Hari ini', 'minggu' => 'Minggu ini', 'bulan' => 'Bulan ini'];

    /** @return array{0:Carbon,1:Carbon,2:string} */
    public static function range(string $period, ?Carbon $date = null): array
    {
        $d = ($date ?? now())->copy();

        return match ($period) {
            'hari' => [$d->copy()->startOfDay(), $d->copy()->endOfDay(), $d->translatedFormat('l, j F Y')],
            'minggu' => [
                $d->copy()->startOfWeek(Carbon::MONDAY),
                $d->copy()->endOfWeek(Carbon::SUNDAY),
                $d->copy()->startOfWeek(Carbon::MONDAY)->translatedFormat('j M').' – '.$d->copy()->endOfWeek(Carbon::SUNDAY)->translatedFormat('j M Y'),
            ],
            default => [$d->copy()->startOfMonth(), $d->copy()->endOfMonth(), $d->translatedFormat('F Y')],
        };
    }

    public static function previousDate(string $period, Carbon $date): Carbon
    {
        return match ($period) {
            'hari' => $date->copy()->subDay(),
            'minggu' => $date->copy()->subWeek(),
            default => $date->copy()->startOfMonth()->subMonth(),
        };
    }

    public static function nextDate(string $period, Carbon $date): Carbon
    {
        return match ($period) {
            'hari' => $date->copy()->addDay(),
            'minggu' => $date->copy()->addWeek(),
            default => $date->copy()->startOfMonth()->addMonth(),
        };
    }

    public function summary(string $period, ?Carbon $date = null): array
    {
        $date = ($date ?? now())->copy();
        [$from, $to, $label] = self::range($period, $date);

        $income = (int) Transaction::income()->between($from, $to)->sum('amount');
        $expense = (int) Transaction::expense()->between($from, $to)->sum('amount');

        [$pFrom, $pTo] = self::range($period, self::previousDate($period, $date));
        $prevExpense = (int) Transaction::expense()->between($pFrom, $pTo)->sum('amount');

        // Anggaran selalu dihitung per bulan dari bulan tempat periode ini berada.
        $mFrom = $date->copy()->startOfMonth();
        $mTo = $date->copy()->endOfMonth();
        $spentMonth = Transaction::expense()->between($mFrom, $mTo)
            ->selectRaw('category_id, SUM(amount) as total')->groupBy('category_id')
            ->pluck('total', 'category_id');
        $spentPeriod = Transaction::expense()->between($from, $to)
            ->selectRaw('category_id, SUM(amount) as total')->groupBy('category_id')
            ->pluck('total', 'category_id');

        $categories = Category::where('type', 'expense')->orderBy('name')->get()->map(function (Category $c) use ($spentMonth, $spentPeriod) {
            $spent = (int) ($spentMonth[$c->id] ?? 0);
            $budget = (int) $c->monthly_budget;

            return [
                'id' => $c->id,
                'name' => $c->name,
                'color' => $c->color ?: '#64748b',
                'icon' => $c->icon,
                'budget' => $budget,
                'spent_month' => $spent,
                'spent_period' => (int) ($spentPeriod[$c->id] ?? 0),
                'remaining' => $budget - $spent,
                'percent' => $budget > 0 ? round($spent / $budget * 100) : null,
            ];
        });

        $totalBudget = (int) $categories->sum('budget');
        $totalSpentMonth = (int) $categories->sum('spent_month');

        // Deret harian untuk grafik (hari: per jam).
        $series = [];
        if ($period === 'hari') {
            $rows = Transaction::between($from, $to)->get();
            for ($h = 0; $h < 24; $h++) {
                $series[] = [
                    'label' => sprintf('%02d', $h),
                    'income' => (int) $rows->where('type', 'income')->filter(fn ($t) => $t->occurred_at->hour === $h)->sum('amount'),
                    'expense' => (int) $rows->where('type', 'expense')->filter(fn ($t) => $t->occurred_at->hour === $h)->sum('amount'),
                ];
            }
        } else {
            $rows = Transaction::between($from, $to)->get()->groupBy(fn ($t) => $t->occurred_at->toDateString());
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $day = $rows->get($d->toDateString(), collect());
                $series[] = [
                    'label' => $period === 'minggu' ? $d->translatedFormat('D') : $d->format('j'),
                    'income' => (int) $day->where('type', 'income')->sum('amount'),
                    'expense' => (int) $day->where('type', 'expense')->sum('amount'),
                ];
            }
        }

        $daysInMonth = $date->daysInMonth;
        $daysLeft = max(1, $daysInMonth - $date->day + 1);
        $isCurrentMonth = $date->isSameMonth(now());

        return [
            'period' => $period,
            'label' => $label,
            'from' => $from,
            'to' => $to,
            'date' => $date,
            'income' => $income,
            'expense' => $expense,
            'net' => $income - $expense,
            'prev_expense' => $prevExpense,
            'expense_change' => $prevExpense > 0 ? round(($expense - $prevExpense) / $prevExpense * 100) : null,
            'categories' => $categories,
            'total_budget' => $totalBudget,
            'total_spent_month' => $totalSpentMonth,
            'budget_left' => $totalBudget - $totalSpentMonth,
            'daily_allowance' => $isCurrentMonth && $totalBudget > 0 ? (int) floor(max(0, $totalBudget - $totalSpentMonth) / $daysLeft) : null,
            'series' => $series,
            'recent' => Transaction::with('category')->between($from, $to)->latest('occurred_at')->latest('id')->limit(8)->get(),
        ];
    }

    /** Ringkasan teks untuk Telegram. */
    public function text(string $period, ?Carbon $date = null): string
    {
        $s = $this->summary($period, $date);
        $f = fn ($n) => AmountParser::format($n);

        $lines = [
            '📊 '.strtoupper(self::PERIODS[$period] ?? $period).' ('.$s['label'].')',
            '',
            '⬆️ Pemasukan:   '.$f($s['income']),
            '⬇️ Pengeluaran: '.$f($s['expense']),
            '💼 Selisih:     '.$f($s['net']),
        ];

        if ($s['expense_change'] !== null) {
            $arrow = $s['expense_change'] > 0 ? '▲' : '▼';
            $lines[] = "   {$arrow} ".abs($s['expense_change']).'% vs periode sebelumnya';
        }

        $top = $s['categories']->where('spent_period', '>', 0)->sortByDesc('spent_period')->take(5);
        if ($top->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'Pengeluaran terbesar:';
            foreach ($top as $c) {
                $lines[] = '• '.$c['name'].': '.$f($c['spent_period']);
            }
        }

        if ($s['total_budget'] > 0) {
            $lines[] = '';
            $lines[] = 'Anggaran bulan ini: '.$f($s['total_spent_month']).' / '.$f($s['total_budget']);
            foreach ($s['categories']->where('budget', '>', 0)->where('percent', '>=', 80) as $c) {
                $lines[] = ($c['percent'] >= 100 ? '🔴 ' : '🟠 ').$c['name'].' '.$c['percent'].'% terpakai';
            }
            if ($s['daily_allowance'] !== null) {
                $lines[] = 'Jatah aman per hari sampai akhir bulan: '.$f($s['daily_allowance']);
            }
        }

        return implode("\n", $lines);
    }
}
