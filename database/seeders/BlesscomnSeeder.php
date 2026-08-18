<?php

namespace Database\Seeders;

use App\Models\Blesscomn;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\BlesscomnService;
use Illuminate\Database\Seeder;

class BlesscomnSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(BlesscomnService::class);
        $actor = User::query()->where('email', 'adminpusat@igniteyouth.test')->first();

        $blesscomns = [
            [
                'nama_blesscomn' => 'Bethel Pusat',
                'wilayah_blesscomn' => 'Pusat',
                'tanggal_blesscomn_terbentuk' => now()->subMonths(24)->toDateString(),
                'ketua_blesscomn' => 'Samuel Hartono',
                'assistent_blesscomn' => 'Maria Hartanti',
            ],
            [
                'nama_blesscomn' => 'Kasih Utara',
                'wilayah_blesscomn' => 'Utara',
                'tanggal_blesscomn_terbentuk' => now()->subMonths(20)->toDateString(),
                'ketua_blesscomn' => 'Daniel Wibowo',
                'assistent_blesscomn' => 'Lydia Santoso',
            ],
            [
                'nama_blesscomn' => 'Harapan Timur',
                'wilayah_blesscomn' => 'Timur',
                'tanggal_blesscomn_terbentuk' => now()->subMonths(18)->toDateString(),
                'ketua_blesscomn' => 'Jonathan Halim',
                'assistent_blesscomn' => 'Ruth Sebastian',
            ],
            [
                'nama_blesscomn' => 'Iman Barat',
                'wilayah_blesscomn' => 'Barat',
                'tanggal_blesscomn_terbentuk' => now()->subMonths(16)->toDateString(),
                'ketua_blesscomn' => 'Yohanes Lie',
                'assistent_blesscomn' => 'Agnes Chandra',
            ],
            [
                'nama_blesscomn' => 'Shalom Selatan',
                'wilayah_blesscomn' => 'Selatan',
                'tanggal_blesscomn_terbentuk' => now()->subMonths(14)->toDateString(),
                'ketua_blesscomn' => 'Stefanus Wijaya',
                'assistent_blesscomn' => 'Esther Tan',
            ],
            [
                'nama_blesscomn' => 'Persekutuan Warisan',
                'wilayah_blesscomn' => 'Pusat',
                'tanggal_blesscomn_terbentuk' => now()->subMonths(30)->toDateString(),
                'ketua_blesscomn' => 'Petrus Ong',
                'assistent_blesscomn' => 'Debora Lim',
            ],
        ];

        foreach ($blesscomns as $payload) {
            $wilayah = Wilayah::query()->where('nama', $payload['wilayah_blesscomn'])->first();
            $exists = Blesscomn::withTrashed()
                ->where('nama_blesscomn', $payload['nama_blesscomn'])
                ->exists();

            if (! $exists && $wilayah) {
                $service->create([
                    'nama_blesscomn' => $payload['nama_blesscomn'],
                    'wilayah_id' => $wilayah->id,
                    'tanggal_blesscomn_terbentuk' => $payload['tanggal_blesscomn_terbentuk'],
                    'ketua_blesscomn' => $payload['ketua_blesscomn'],
                    'assistent_blesscomn' => $payload['assistent_blesscomn'],
                ], $actor);
            }
        }

        $legacyBlesscomn = Blesscomn::query()->where('nama_blesscomn', 'Persekutuan Warisan')->first();

        if ($legacyBlesscomn && ! $legacyBlesscomn->trashed()) {
            $service->delete($legacyBlesscomn, $actor);
        }
    }
}
