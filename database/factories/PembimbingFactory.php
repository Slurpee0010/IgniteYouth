<?php

namespace Database\Factories;

use App\Models\Blesscomn;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Pembimbing>
 */
class PembimbingFactory extends Factory
{
    public function definition(): array
    {
        $wilayahName = 'Wilayah ' . fake()->unique()->city();

        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'nomor_wa' => fake()->phoneNumber(),
            'wilayah_id' => Wilayah::factory()->state([
                'nama' => $wilayahName,
            ]),
            'blesscomn_id' => Blesscomn::factory()->state([
                'wilayah_blesscomn' => $wilayahName,
            ]),
            'parent_pembimbing_id' => null,
            'buku_id' => null,
            'buku_lainnya' => null,
            'deleted_by' => null,
        ];
    }
}
