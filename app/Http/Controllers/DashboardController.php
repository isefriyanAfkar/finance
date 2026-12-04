<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports)
    {
        $period = in_array($request->query('p'), ['hari', 'minggu', 'bulan'], true) ? $request->query('p') : 'bulan';

        try {
            $date = $request->filled('d') ? Carbon::createFromFormat('Y-m-d', $request->query('d'))->startOfDay() : now();
        } catch (\Throwable) {
            $date = now();
        }

        $s = $reports->summary($period, $date);

        return view('dashboard', [
            's' => $s,
            'period' => $period,
            'prev' => ReportService::previousDate($period, $date)->toDateString(),
            'next' => ReportService::nextDate($period, $date)->toDateString(),
            'isCurrent' => $s['from']->lte(now()) && $s['to']->gte(now()),
            'categories' => Category::orderBy('type')->orderBy('name')->get(),
        ]);
    }
}
