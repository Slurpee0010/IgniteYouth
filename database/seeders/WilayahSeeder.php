<?php

namespace Database\Seeders;

use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['kode' => 'PST', 'nama' => 'Pusat'],
            ['kode' => 'UTR', 'nama' => 'Utara'],
            ['kode' => 'TMR', 'nama' => 'Timur'],
            ['kode' => 'BRT', 'nama' => 'Barat'],
            ['kode' => 'SLT', 'nama' => 'Selatan'],
        ];

        foreach ($items as $item) {
            Wilayah::query()->updateOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama']],
            );
        }
    }
}
