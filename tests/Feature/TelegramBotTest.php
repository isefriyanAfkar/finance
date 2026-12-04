<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramBotTest extends TestCase
{
    use RefreshDatabase;

    private int $updateId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
        config([
            'services.telegram.token' => 'TEST',
            'services.telegram.owner_id' => '777',
            'services.telegram.webhook_secret' => 'rahasia',
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
    }

    private function send(string $text, int $chat = 777, string $secret = 'rahasia')
    {
        return $this->postJson('/telegram/webhook', [
            'update_id' => $this->updateId++,
            'message' => ['message_id' => 1, 'chat' => ['id' => $chat], 'text' => $text],
        ], ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
    }

    private function tap(string $data, int $chat = 777)
    {
        return $this->postJson('/telegram/webhook', [
            'update_id' => $this->updateId++,
            'callback_query' => ['id' => 'cb', 'data' => $data, 'message' => ['message_id' => 9, 'chat' => ['id' => $chat]]],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'rahasia']);
    }

    /** Teks pesan terakhir yang dikirim bot. */
    private function lastReply(): string
    {
        $sent = collect(Http::recorded())->map(fn ($p) => $p[0])
            ->filter(fn (Request $r) => str_ends_with($r->url(), '/sendMessage') || str_ends_with($r->url(), '/editMessageText'));

        return (string) ($sent->last()?->data()['text'] ?? '');
    }

    public function test_wrong_secret_rejected(): void
    {
        $this->send('makan 25rb', secret: 'salah')->assertNotFound();
        $this->assertSame(0, Transaction::count());
    }

    public function test_records_expense_and_replies_with_budget(): void
    {
        Category::where('name', 'Makan')->update(['monthly_budget' => 1000000]);

        $this->send('makan siang 25rb')->assertOk();

        $tx = Transaction::sole();
        $this->assertSame([25000, 'expense', 'Makan', 'telegram'], [$tx->amount, $tx->type, $tx->category->name, $tx->source]);
        $this->assertStringContainsString('Sisa anggaran Makan: Rp975.000', $this->lastReply());
    }

    public function test_stranger_is_ignored(): void
    {
        $this->send('makan 25rb', chat: 123)->assertOk();
        $this->assertSame(0, Transaction::count());
        Http::assertNothingSent();
    }

    public function test_duplicate_update_processed_once(): void
    {
        $payload = ['update_id' => 999, 'message' => ['message_id' => 1, 'chat' => ['id' => 777], 'text' => 'kopi 18rb']];
        $h = ['X-Telegram-Bot-Api-Secret-Token' => 'rahasia'];
        $this->postJson('/telegram/webhook', $payload, $h)->assertOk();
        $this->postJson('/telegram/webhook', $payload, $h)->assertOk();
        $this->assertSame(1, Transaction::count());
    }

    public function test_undo_button_deletes_transaction(): void
    {
        $this->send('bensin 50rb');
        $tx = Transaction::sole();
        $this->tap("undo:{$tx->id}");
        $this->assertSame(0, Transaction::count());
        $this->assertStringContainsString('Dibatalkan', $this->lastReply());
    }

    public function test_change_category_button(): void
    {
        $this->send('beli payung 45rb');
        $tx = Transaction::sole();
        $this->assertSame('Lainnya', $tx->category->name);

        $belanja = Category::where('name', 'Belanja')->first();
        $this->tap("set:{$tx->id}:{$belanja->id}");
        $this->assertSame('Belanja', $tx->fresh()->category->name);
    }

    public function test_add_category_via_menu_flow(): void
    {
        $this->tap('addcat');
        $this->send('Kopi Susu 300rb');
        $c = Category::where('name', 'Kopi Susu')->sole();
        $this->assertSame([300000, 'expense'], [$c->monthly_budget, $c->type]);
    }

    public function test_add_income_category_by_command(): void
    {
        $this->send('/tambah Bonus masuk');
        $this->assertSame('income', Category::where('name', 'Bonus')->sole()->type);
    }

    public function test_set_budget_via_buttons(): void
    {
        $makan = Category::where('name', 'Makan')->first();
        $this->tap("bud:{$makan->id}");
        $this->send('blabla');
        $this->assertStringContainsString('tidak terbaca', $this->lastReply());
        $this->send('1.5jt');
        $this->assertSame(1500000, $makan->fresh()->monthly_budget);
    }

    public function test_budget_command_and_delete(): void
    {
        $this->send('/anggaran transport 400rb');
        $this->assertSame(400000, Category::where('name', 'Transport')->first()->monthly_budget);

        $this->send('/hapus Transport');
        $this->assertNull(Category::where('name', 'Transport')->first());
    }

    public function test_reports(): void
    {
        $this->send('gaji 5jt');
        $this->send('makan 50rb');
        $this->send('/bulan');
        $reply = $this->lastReply();
        $this->assertStringContainsString('Pemasukan:   Rp5.000.000', $reply);
        $this->assertStringContainsString('Pengeluaran: Rp50.000', $reply);
    }

    public function test_message_without_amount_gets_help(): void
    {
        $this->send('halo');
        $this->assertStringContainsString('Nominal tidak ditemukan', $this->lastReply());
    }

    public function test_owner_not_configured_tells_chat_id(): void
    {
        config(['services.telegram.owner_id' => null]);
        $this->send('/start', chat: 4242);
        $this->assertStringContainsString('4242', $this->lastReply());
        $this->assertSame(0, Transaction::count());
    }
}
