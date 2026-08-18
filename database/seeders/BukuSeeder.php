<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\User;
use App\Services\BukuService;
use Illuminate\Database\Seeder;

class BukuSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(BukuService::class);
        $actor = User::query()->where('email', 'adminpusat@igniteyouth.test')->first();

        $items = [
            [
                'id_buku' => 'PDM-101',
                'nama_buku' => 'Dasar Pemuridan 1',
                'jenis_buku' => 'Pemuridan Resmi GKKD',
                'jumlah_bab' => 12,
            ],
            [
                'id_buku' => 'PDM-201',
                'nama_buku' => 'Dasar Pemuridan 2',
                'jenis_buku' => 'Pemuridan Resmi GKKD',
                'jumlah_bab' => 10,
            ],
            [
                'id_buku' => 'PDM-301',
                'nama_buku' => 'Dasar Pemuridan 3',
                'jenis_buku' => 'Pemuridan Resmi GKKD',
                'jumlah_bab' => 8,
            ],
            [
                'id_buku' => 'REF-001',
                'nama_buku' => 'Refleksi Pemuridan',
                'jenis_buku' => 'Buku Lainnya',
                'jumlah_bab' => 6,
            ],
        ];

        foreach ($items as $payload) {
            $existing = Buku::withTrashed()->where('id_buku', $payload['id_buku'])->first();

            if (! $existing) {
                $service->create($payload, $actor);
            }
        }
    }
}
