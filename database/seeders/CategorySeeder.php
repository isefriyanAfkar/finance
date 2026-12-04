<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Makan', 'expense', '🍽', '#f59e0b', 'makan,sarapan,makan siang,makan malam,nasi,kopi,jajan,snack,minum,gofood,grabfood'],
            ['Transport', 'expense', '🛵', '#0ea5e9', 'bensin,ojek,ojol,gojek,grab,parkir,tol,angkot,bus,kereta,servis motor'],
            ['Tagihan', 'expense', '🧾', '#8b5cf6', 'listrik,pln,air,pdam,wifi,internet,pulsa,kuota,cicilan,kos,sewa'],
            ['Belanja', 'expense', '🛒', '#ec4899', 'belanja,sabun,shopee,tokopedia,indomaret,alfamart,pasar,baju'],
            ['Hiburan', 'expense', '🎮', '#14b8a6', 'nonton,game,netflix,spotify,youtube,jalan,liburan'],
            ['Kesehatan', 'expense', '💊', '#ef4444', 'obat,dokter,apotek,bpjs,klinik'],
            ['Tabungan', 'expense', '🏦', '#6366f1', 'tabung,nabung,investasi,reksadana,emas'],
            ['Lainnya', 'expense', '📦', '#64748b', ''],
            ['Gaji', 'income', '💼', '#10b981', 'gaji,gajian,salary'],
            ['Pemasukan Lain', 'income', '💰', '#84cc16', 'bonus,freelance,proyek,transfer masuk,jual'],
        ];

        foreach ($rows as [$name, $type, $icon, $color, $keywords]) {
            Category::firstOrCreate(['name' => $name], [
                'type' => $type,
                'icon' => $icon,
                'color' => $color,
                'keywords' => $keywords ?: null,
                'is_fallback' => in_array($name, ['Lainnya', 'Pemasukan Lain'], true),
            ]);
        }
    }
}
