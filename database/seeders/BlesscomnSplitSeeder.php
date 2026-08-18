<?php

namespace Database\Seeders;

use App\Models\BlesscomnSplit;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\BlesscomnSplitService;
use Illuminate\Database\Seeder;

class BlesscomnSplitSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(BlesscomnSplitService::class);
        $actor = User::query()->where('email', 'adminpusat@igniteyouth.test')->first();

        $splits = [
            [
                'parent_name' => 'Bethel Pusat',
                'nama_blesscomn_baru' => 'Bethel Pembaruan',
                'wilayah_blesscomn_baru' => 'Pusat',
                'tanggal_blesscomn_terbentuk' => now()->subDays(25)->toDateString(),
                'ketua_blesscomn_baru' => 'Timotius Halim',
                'assistent_blesscomn_baru' => 'Rebekka Wijaya',
            ],
            [
                'parent_name' => 'Kasih Utara',
                'nama_blesscomn_baru' => 'Kasih Utara Generasi Baru',
                'wilayah_blesscomn_baru' => 'Utara',
                'tanggal_blesscomn_terbentuk' => now()->subDays(18)->toDateString(),
                'ketua_blesscomn_baru' => 'Filipus Sutanto',
                'assistent_blesscomn_baru' => 'Martha Kurnia',
            ],
        ];

        foreach ($splits as $payload) {
            $exists = BlesscomnSplit::query()
                ->where('nama_blesscomn_baru', $payload['nama_blesscomn_baru'])
                ->exists();

            if ($exists) {
                continue;
            }

            $parent = \App\Models\Blesscomn::query()->where('nama_blesscomn', $payload['parent_name'])->first();

            if (! $parent) {
                continue;
            }

            $wilayah = Wilayah::query()->where('nama', $payload['wilayah_blesscomn_baru'])->first();

            if (! $wilayah) {
                continue;
            }

            $service->create([
                'blesscomn_asal_id' => $parent->id,
                'nama_blesscomn_baru' => $payload['nama_blesscomn_baru'],
                'wilayah_id' => $wilayah->id,
                'tanggal_blesscomn_terbentuk' => $payload['tanggal_blesscomn_terbentuk'],
                'ketua_blesscomn_baru' => $payload['ketua_blesscomn_baru'],
                'assistent_blesscomn_baru' => $payload['assistent_blesscomn_baru'],
            ], $actor);
        }
    }
}
