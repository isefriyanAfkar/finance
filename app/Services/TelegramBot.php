<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Logika percakapan bot Telegram.
 */
class TelegramBot
{
    private const STATE_TTL = 600;

    public function __construct(private Telegram $tg, private ReportService $reports) {}

    public function handle(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->handleCallback($update['callback_query']);

            return;
        }

        $msg = $update['message'] ?? null;
        if (! $msg || ! isset($msg['text'])) {
            return;
        }

        $chatId = $msg['chat']['id'];
        if (! $this->authorized($chatId)) {
            return;
        }

        $this->handleText($chatId, trim($msg['text']));
    }

    private function authorized(int|string $chatId): bool
    {
        $owner = (string) config('services.telegram.owner_id');
        if ($owner === '') {
            $this->tg->send($chatId, "Bot belum dikunci ke pemilik.\nID Telegram Anda: {$chatId}\n\nIsi TELEGRAM_OWNER_ID={$chatId} di file .env lalu jalankan: php artisan config:clear");

            return false;
        }

        return (string) $chatId === $owner;
    }

    // ---------------------------------------------------------------- teks

    private function handleText(int|string $chatId, string $text): void
    {
        if (Str::startsWith($text, '/')) {
            $this->clearState($chatId);
            [$cmd, $args] = array_pad(preg_split('/\s+/', $text, 2), 2, '');
            $cmd = strtolower(preg_replace('/@.*$/', '', $cmd));
            $this->command($chatId, $cmd, trim($args));

            return;
        }

        $state = $this->getState($chatId);
        if ($state === 'add_category') {
            $this->clearState($chatId);
            $this->tg->send($chatId, $this->addCategory($text));

            return;
        }
        if ($state && Str::startsWith($state, 'budget:')) {
            $amount = AmountParser::parse($text);
            if ($amount === null) {
                $this->tg->send($chatId, 'Nominal tidak terbaca. Contoh: 1.5jt, 750rb, atau 1500000.');

                return;
            }
            $this->clearState($chatId);
            $this->tg->send($chatId, $this->setBudget((int) Str::after($state, 'budget:'), $amount));

            return;
        }

        $this->record($chatId, $text);
    }

    private function command(int|string $chatId, string $cmd, string $args): void
    {
        switch ($cmd) {
            case '/start':
            case '/menu':
                $this->tg->send($chatId, $this->helpText(), $this->menuKeyboard());
                break;
            case '/hari':
            case '/minggu':
            case '/bulan':
                $this->tg->send($chatId, $this->reports->text(ltrim($cmd, '/')));
                break;
            case '/kategori':
                $this->tg->send($chatId, $this->categoryList());
                break;
            case '/tambah':
                if ($args === '') {
                    $this->setState($chatId, 'add_category');
                    $this->tg->send($chatId, $this->addCategoryPrompt());
                } else {
                    $this->tg->send($chatId, $this->addCategory($args));
                }
                break;
            case '/anggaran':
                $this->budgetCommand($chatId, $args);
                break;
            case '/hapus':
                if ($args === '') {
                    $this->tg->send($chatId, 'Pilih kategori yang mau dihapus:', $this->categoryButtons('del'));
                } else {
                    $c = $this->findCategory($args);
                    $this->tg->send($chatId, $c ? $this->deleteCategory($c) : "Kategori \"{$args}\" tidak ditemukan.");
                }
                break;
            case '/batal':
                $last = Transaction::where('source', 'telegram')->latest('id')->first();
                $this->tg->send($chatId, $last ? $this->undo($last) : 'Belum ada transaksi untuk dibatalkan.');
                break;
            default:
                $this->tg->send($chatId, 'Perintah tidak dikenal. Ketik /menu.');
        }
    }

    // ---------------------------------------------------------------- transaksi

    private function record(int|string $chatId, string $text): void
    {
        $parsed = TransactionParser::parse($text, Category::all());

        if (! $parsed) {
            $this->tg->send($chatId, "Nominal tidak ditemukan. Contoh:\n  makan siang 25rb\n  bensin 50000\n  + gaji 5jt\n\nKetik /menu untuk pilihan lain.");

            return;
        }

        $tx = Transaction::create([
            'type' => $parsed['type'],
            'amount' => $parsed['amount'],
            'category_id' => $parsed['category']?->id,
            'note' => $parsed['note'] !== '' ? Str::limit($parsed['note'], 250, '') : null,
            'occurred_at' => now(),
            'source' => 'telegram',
            'raw_text' => Str::limit($text, 500, ''),
        ]);

        $this->tg->send($chatId, $this->receipt($tx), $this->receiptKeyboard($tx));
    }

    private function receipt(Transaction $tx): string
    {
        $tx->loadMissing('category');
        $icon = $tx->type === 'income' ? '⬆️ Pemasukan' : '⬇️ Pengeluaran';
        $lines = [
            "✅ {$icon} tercatat",
            AmountParser::format($tx->amount).' · '.($tx->category?->name ?? 'Tanpa kategori'),
        ];
        if ($tx->note) {
            $lines[] = '📝 '.$tx->note;
        }

        if ($tx->type === 'expense' && $tx->category && $tx->category->monthly_budget > 0) {
            $spent = $tx->category->spentThisMonth($tx->occurred_at);
            $left = $tx->category->monthly_budget - $spent;
            $pct = round($spent / $tx->category->monthly_budget * 100);
            $lines[] = '';
            $lines[] = $left >= 0
                ? "Sisa anggaran {$tx->category->name}: ".AmountParser::format($left)." ({$pct}% terpakai)"
                : "⚠️ Anggaran {$tx->category->name} lewat ".AmountParser::format(-$left)." ({$pct}%)";
        }

        return implode("\n", $lines);
    }

    private function receiptKeyboard(Transaction $tx): array
    {
        return [[
            ['text' => '↩️ Batalkan', 'callback_data' => "undo:{$tx->id}"],
            ['text' => '🏷 Ganti kategori', 'callback_data' => "chg:{$tx->id}"],
        ]];
    }

    private function undo(Transaction $tx): string
    {
        $desc = AmountParser::format($tx->amount).' · '.($tx->category?->name ?? 'Tanpa kategori');
        $tx->delete();

        return "↩️ Dibatalkan: {$desc}";
    }

    // ---------------------------------------------------------------- callback

    private function handleCallback(array $cq): void
    {
        $chatId = $cq['message']['chat']['id'] ?? null;
        $messageId = $cq['message']['message_id'] ?? null;
        $this->tg->answerCallback($cq['id']);

        if ($chatId === null || ! $this->authorized($chatId)) {
            return;
        }

        $data = (string) ($cq['data'] ?? '');
        [$action, $a, $b] = array_pad(explode(':', $data), 3, null);

        switch ($action) {
            case 'rep':
                $this->tg->send($chatId, $this->reports->text($a));
                break;
            case 'cats':
                $this->tg->send($chatId, $this->categoryList());
                break;
            case 'addcat':
                $this->setState($chatId, 'add_category');
                $this->tg->send($chatId, $this->addCategoryPrompt());
                break;
            case 'budgets':
                $this->tg->send($chatId, 'Pilih kategori yang mau diatur anggarannya:', $this->categoryButtons('bud', 'expense'));
                break;
            case 'delcats':
                $this->tg->send($chatId, 'Pilih kategori yang mau dihapus:', $this->categoryButtons('del'));
                break;
            case 'bud':
                if ($c = Category::find($a)) {
                    $this->setState($chatId, 'budget:'.$c->id);
                    $this->tg->send($chatId, "Kirim anggaran bulanan untuk {$c->name}. Contoh: 1.5jt atau 750rb");
                }
                break;
            case 'del':
                if ($c = Category::find($a)) {
                    $this->tg->send($chatId, $this->deleteCategory($c));
                }
                break;
            case 'undo':
                $tx = Transaction::find($a);
                $text = $tx ? $this->undo($tx) : 'Transaksi ini sudah dibatalkan.';
                $messageId ? $this->tg->edit($chatId, $messageId, $text, []) : $this->tg->send($chatId, $text);
                break;
            case 'chg':
                if ($tx = Transaction::find($a)) {
                    $this->tg->send($chatId, 'Pindahkan ke kategori:', $this->categoryButtons("set:{$tx->id}", $tx->type));
                }
                break;
            case 'set':
                // set:{txId}:{catId}
                $tx = Transaction::find($a);
                $c = Category::find($b);
                if ($tx && $c) {
                    $tx->update(['category_id' => $c->id, 'type' => $c->type]);
                    $text = $this->receipt($tx->fresh());
                    $messageId ? $this->tg->edit($chatId, $messageId, $text, $this->receiptKeyboard($tx)) : $this->tg->send($chatId, $text);
                }
                break;
        }
    }

    // ---------------------------------------------------------------- kategori

    private function categoryList(): string
    {
        $cats = Category::orderBy('name')->get();
        if ($cats->isEmpty()) {
            return 'Belum ada kategori. Tambah lewat /tambah.';
        }

        $lines = ['PENGELUARAN (anggaran / terpakai bulan ini)'];
        foreach ($cats->where('type', 'expense') as $c) {
            $spent = $c->spentThisMonth();
            $lines[] = '• '.$c->name.': '.($c->monthly_budget ? AmountParser::format($spent).' / '.AmountParser::format($c->monthly_budget) : AmountParser::format($spent).' (tanpa anggaran)');
        }
        $lines[] = 'Total anggaran: '.AmountParser::format($cats->where('type', 'expense')->sum('monthly_budget'));

        $income = $cats->where('type', 'income');
        if ($income->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'PEMASUKAN';
            foreach ($income as $c) {
                $lines[] = '• '.$c->name;
            }
        }

        return implode("\n", $lines);
    }

    private function addCategoryPrompt(): string
    {
        return "Kirim nama kategori baru, boleh dengan anggaran bulanan.\nContoh:\n  Kopi 300rb\n  Internet 150000\n  Bonus masuk   (kategori pemasukan)";
    }

    public function addCategory(string $text): string
    {
        $tokens = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $type = 'expense';
        $budget = 0;

        $last = Str::lower(end($tokens) ?: '');
        if (in_array($last, ['masuk', 'pemasukan'], true)) {
            $type = 'income';
            array_pop($tokens);
        } elseif (in_array($last, ['keluar', 'pengeluaran'], true)) {
            array_pop($tokens);
        }

        if (count($tokens) > 1 && ($n = AmountParser::parse(end($tokens))) !== null) {
            $budget = $n;
            array_pop($tokens);
        }

        $name = Str::title(implode(' ', $tokens));
        if ($name === '') {
            return 'Nama kategori kosong. Contoh: Kopi 300rb';
        }
        if (mb_strlen($name) > 30) {
            return 'Nama kategori maksimal 30 karakter.';
        }
        if (preg_match('/^\d/', $name)) {
            return 'Nama kategori tidak boleh diawali angka.';
        }
        if ($this->findCategory($name)) {
            return "Kategori \"{$name}\" sudah ada. Pakai /anggaran untuk mengubah anggarannya.";
        }

        Category::create([
            'name' => $name,
            'type' => $type,
            'monthly_budget' => $type === 'income' ? 0 : $budget,
            'color' => Category::PALETTE[Category::count() % count(Category::PALETTE)],
        ]);

        return "Kategori ditambahkan: {$name} (".($type === 'income' ? 'pemasukan' : 'pengeluaran').')'
            .($type === 'expense' ? ', anggaran '.AmountParser::format($budget).'/bulan' : '');
    }

    private function budgetCommand(int|string $chatId, string $args): void
    {
        if ($args === '') {
            $this->tg->send($chatId, 'Pilih kategori yang mau diatur anggarannya:', $this->categoryButtons('bud', 'expense'));

            return;
        }

        $tokens = preg_split('/\s+/', $args, -1, PREG_SPLIT_NO_EMPTY);
        $amount = count($tokens) > 1 ? AmountParser::parse(array_pop($tokens)) : null;
        $c = $this->findCategory(implode(' ', $tokens));

        if ($amount === null || ! $c) {
            $this->tg->send($chatId, "Format: /anggaran <kategori> <nominal>\nContoh: /anggaran Makan 1.5jt");

            return;
        }

        $this->tg->send($chatId, $this->setBudget($c->id, $amount));
    }

    private function setBudget(int $categoryId, int $amount): string
    {
        $c = Category::find($categoryId);
        if (! $c) {
            return 'Kategori tidak ditemukan.';
        }
        if ($c->type === 'income') {
            return "{$c->name} adalah kategori pemasukan, tidak perlu anggaran.";
        }
        $c->update(['monthly_budget' => $amount]);

        return "Anggaran {$c->name} sekarang ".AmountParser::format($amount)."/bulan.\n\n".$this->categoryList();
    }

    private function deleteCategory(Category $c): string
    {
        $name = $c->name;
        $c->delete(); // transaksi lama tetap ada, category_id menjadi null

        return "Kategori {$name} dihapus. Transaksi lamanya tetap tersimpan tanpa kategori.";
    }

    private function findCategory(string $name): ?Category
    {
        return Category::whereRaw('LOWER(name) = ?', [Str::lower(trim($name))])->first();
    }

    // ---------------------------------------------------------------- keyboard & bantuan

    private function categoryButtons(string $prefix, ?string $type = null): array
    {
        $cats = Category::when($type, fn ($q) => $q->where('type', $type))->orderBy('name')->get();

        return $cats->map(fn ($c) => ['text' => $c->name, 'callback_data' => "{$prefix}:{$c->id}"])
            ->chunk(2)->map(fn ($row) => $row->values()->all())->values()->all();
    }

    private function menuKeyboard(): array
    {
        $rows = [
            [
                ['text' => '📊 Hari ini', 'callback_data' => 'rep:hari'],
                ['text' => '📅 Minggu ini', 'callback_data' => 'rep:minggu'],
                ['text' => '🗓 Bulan ini', 'callback_data' => 'rep:bulan'],
            ],
            [
                ['text' => '🏷 Kategori', 'callback_data' => 'cats'],
                ['text' => '➕ Tambah kategori', 'callback_data' => 'addcat'],
            ],
            [
                ['text' => '💰 Atur anggaran', 'callback_data' => 'budgets'],
                ['text' => '🗑 Hapus kategori', 'callback_data' => 'delcats'],
            ],
        ];

        $url = config('app.url');
        if ($url && Str::startsWith($url, 'https://')) {
            $rows[] = [['text' => '🌐 Buka dashboard', 'url' => $url]];
        }

        return $rows;
    }

    private function helpText(): string
    {
        return "Catat transaksi cukup dengan mengetik:\n"
            ."  makan siang 25rb\n"
            ."  bensin 50000\n"
            ."  + gaji 5jt   (tanda + = pemasukan)\n\n"
            ."Perintah: /hari /minggu /bulan /kategori /tambah /anggaran /hapus /batal";
    }

    // ---------------------------------------------------------------- state

    private function getState(int|string $chatId): ?string
    {
        return Cache::get("tg_state_{$chatId}");
    }

    private function setState(int|string $chatId, string $state): void
    {
        Cache::put("tg_state_{$chatId}", $state, self::STATE_TTL);
    }

    private function clearState(int|string $chatId): void
    {
        Cache::forget("tg_state_{$chatId}");
    }
}
