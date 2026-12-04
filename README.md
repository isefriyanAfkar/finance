# Keuangan

Aplikasi pencatatan keuangan pribadi: **catat lewat Telegram**, **lihat laporan di dashboard**.

- Bot Telegram: ketik `makan 25rb`, langsung tercatat dan bot membalas sisa anggaran. Ada tombol **Batalkan** dan **Ganti kategori**.
- Dashboard: laporan harian, mingguan, bulanan; anggaran per kategori; jatah aman per hari; grafik; ekspor CSV.
- Tanpa form login: buka sekali `https://domain-anda.com/masuk/{FINANCE_ACCESS_KEY}`, setelah itu langsung masuk selama 1 tahun. Tanpa kunci itu, semua halaman menjawab 404.
- Ringkasan otomatis ke Telegram setiap malam (21.00), Minggu malam, dan akhir bulan.

Stack: Laravel 13, Blade, Tailwind CSS 4, Chart.js. Tanpa paket tambahan.

## Format pesan bot

| Pesan | Hasil |
|---|---|
| `makan siang 25rb` | Pengeluaran Rp25.000, kategori Makan |
| `bensin 50000` | Pengeluaran, kategori Transport (lewat kata kunci) |
| `bayar listrik 1.2jt` | Pengeluaran, kategori Tagihan |
| `gaji 5jt` | Pemasukan, kategori Gaji |
| `+ dari ibu 500rb` | Pemasukan (tanda `+` memaksa pemasukan) |
| `beli payung 45rb` | Tidak cocok kategori mana pun, masuk ke **Lainnya** |

Perintah: `/menu` `/hari` `/minggu` `/bulan` `/kategori` `/tambah Kopi 300rb` `/anggaran Makan 1.5jt` `/hapus Kopi` `/batal`

Kata kunci tiap kategori bisa diatur di halaman **Anggaran**. Contohnya, tambahkan `starbucks` ke kategori Kopi.

## Jalankan di komputer (VSCode)

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
composer run dev        # atau: php artisan serve + npm run dev
```

Di lingkungan `local`, kalau `FINANCE_ACCESS_KEY` kosong, dashboard terbuka tanpa kunci.

Tes: `php artisan test`

## Deploy ke Hostinger

Lihat [DEPLOY.md](DEPLOY.md).
