<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
        config(['finance.access_key' => null]); // lingkungan testing: tanpa kunci
    }

    public function test_pages_render_empty(): void
    {
        foreach (['/', '/?p=hari', '/?p=minggu', '/transaksi', '/kategori'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_dashboard_shows_totals(): void
    {
        $makan = Category::where('name', 'Makan')->first();
        $makan->update(['monthly_budget' => 1000000]);
        Transaction::create(['type' => 'expense', 'amount' => 250000, 'category_id' => $makan->id, 'occurred_at' => now(), 'source' => 'web']);
        Transaction::create(['type' => 'income', 'amount' => 5000000, 'category_id' => Category::where('name', 'Gaji')->value('id'), 'occurred_at' => now(), 'source' => 'web']);

        foreach (['hari', 'minggu', 'bulan'] as $p) {
            $this->get("/?p={$p}")->assertOk()->assertSee('Rp4.750.000')->assertSee('Rp250.000');
        }
        $this->get('/?d=2020-01-15')->assertOk()->assertSee('Januari 2020');
        $this->get('/?d=sampah')->assertOk();
    }

    public function test_transaction_crud_and_export(): void
    {
        $makan = Category::where('name', 'Makan')->first();
        $this->post('/transaksi', ['type' => 'expense', 'amount' => '25rb', 'category_id' => $makan->id, 'occurred_at' => now()->format('Y-m-d\TH:i'), 'note' => 'nasi padang'])
            ->assertRedirect();
        $tx = Transaction::sole();
        $this->assertSame(25000, $tx->amount);

        // Tipe dipaksa mengikuti kategori.
        $this->put("/transaksi/{$tx->id}", ['type' => 'income', 'amount' => '30.000', 'category_id' => $makan->id, 'occurred_at' => now()->format('Y-m-d\TH:i')]);
        $this->assertSame([30000, 'expense'], [$tx->fresh()->amount, $tx->fresh()->type]);

        $this->get('/transaksi?q=padang')->assertOk();
        $csv = $this->get('/transaksi/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Makan,30000', $csv);

        $this->post('/transaksi', ['type' => 'expense', 'amount' => 'abc', 'occurred_at' => now()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('amount');

        $this->delete("/transaksi/{$tx->id}")->assertRedirect();
        $this->assertSame(0, Transaction::count());
    }

    public function test_category_crud(): void
    {
        $this->post('/kategori', ['name' => 'Kopi', 'type' => 'expense', 'monthly_budget' => '300rb', 'keywords' => 'kopi,starbucks', 'color' => '#aabbcc', 'icon' => '☕'])->assertRedirect();
        $c = Category::where('name', 'Kopi')->sole();
        $this->assertSame(300000, $c->monthly_budget);

        $this->post('/kategori', ['name' => 'Kopi', 'type' => 'expense'])->assertSessionHasErrors('name');

        $tx = Transaction::create(['type' => 'expense', 'amount' => 1, 'category_id' => $c->id, 'occurred_at' => now(), 'source' => 'web']);
        $this->delete("/kategori/{$c->id}")->assertRedirect();
        $this->assertNull($tx->fresh()->category_id);
    }
}
