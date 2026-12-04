<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\AmountParser;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('type')->orderBy('name')->get()
            ->each(fn (Category $c) => $c->spent = $c->isExpense() ? $c->spentThisMonth() : 0);

        return view('categories.index', ['categories' => $categories]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return back()->with('ok', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request, $category));

        return back()->with('ok', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return back()->with('ok', 'Kategori dihapus. Transaksi lamanya tetap tersimpan tanpa kategori.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['monthly_budget' => AmountParser::parse((string) $request->input('monthly_budget', '0')) ?? 0]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:30', 'not_regex:/^\d/', Rule::unique('categories', 'name')->ignore($category?->id)],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'monthly_budget' => ['integer', 'min:0'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'icon' => ['nullable', 'string', 'max:16'],
        ]);

        if ($data['type'] === 'income') {
            $data['monthly_budget'] = 0;
        }

        return $data;
    }
}
