<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Services\TransactionParser;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionParserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    private function parse(string $text): ?array
    {
        return TransactionParser::parse($text, Category::all());
    }

    public function test_expense_by_category_name(): void
    {
        $r = $this->parse('makan 25rb');
        $this->assertSame(['expense', 25000, 'Makan'], [$r['type'], $r['amount'], $r['category']->name]);
    }

    public function test_expense_by_keyword(): void
    {
        $this->assertSame('Transport', $this->parse('bensin pertalite 50000')['category']->name);
        $this->assertSame('Tagihan', $this->parse('bayar listrik 300rb')['category']->name);
    }

    public function test_longest_keyword_wins(): void
    {
        $this->assertSame('Makan', $this->parse('makan siang 30rb')['category']->name);
    }

    public function test_income_category_sets_income_type(): void
    {
        $r = $this->parse('gaji 5jt');
        $this->assertSame(['income', 5000000, 'Gaji'], [$r['type'], $r['amount'], $r['category']->name]);
    }

    public function test_plus_forces_income_with_fallback(): void
    {
        $r = $this->parse('+ dari ibu 500rb');
        $this->assertSame(['income', 'Pemasukan Lain'], [$r['type'], $r['category']->name]);
    }

    public function test_unknown_goes_to_fallback(): void
    {
        $r = $this->parse('beli payung 45rb');
        $this->assertSame(['expense', 'Lainnya', 'beli payung'], [$r['type'], $r['category']->name, $r['note']]);
    }

    public function test_no_amount_returns_null(): void
    {
        $this->assertNull($this->parse('halo bot'));
    }
}
