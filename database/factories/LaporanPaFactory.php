<?php

namespace Database\Factories;

use App\Models\AnakPa;
use App\Models\Buku;
use App\Models\Pembimbing;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LaporanPa>
 */
class LaporanPaFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function (\App\Models\LaporanPa $laporanPa) {
            if ($laporanPa->anak_pa_id) {
                $laporanPa->anakPas()->syncWithoutDetaching([$laporanPa->anak_pa_id]);
            }
        });
    }

    public function definition(): array
    {
        $wilayah = Wilayah::factory();
        $pembimbing = Pembimbing::factory()->state([
            'wilayah_id' => $wilayah,
        ]);

        return [
            'wilayah_id' => $wilayah,
            'pembimbing_id' => $pembimbing,
            'anak_pa_id' => AnakPa::factory()->state([
                'wilayah_id' => $wilayah,
                'pembimbing_id' => $pembimbing,
            ]),
            'buku_id' => Buku::factory()->state([
                'jumlah_bab' => 12,
            ]),
            'bab' => fake()->numberBetween(1, 12),
            'tanggal_pa' => fake()->dateTimeBetween('-90 days', 'now'),
            'deleted_by' => null,
        ];
    }
}
