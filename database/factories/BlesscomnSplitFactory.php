<?php

namespace Database\Factories;

use App\Enums\BlesscomnCreationSource;
use App\Models\Blesscomn;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BlesscomnSplit>
 */
class BlesscomnSplitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'blesscomn_asal_id' => Blesscomn::factory(),
            'blesscomn_baru_id' => Blesscomn::factory()->state([
                'created_source' => BlesscomnCreationSource::SPLIT->value,
            ]),
            'nama_blesscomn_baru' => 'Blesscomn ' . fake()->unique()->streetName(),
            'wilayah_id' => Wilayah::factory(),
            'wilayah_blesscomn_baru' => fn (array $attributes) => Wilayah::query()->find($attributes['wilayah_id'])?->nama ?? 'Pusat',
            'tanggal_blesscomn_terbentuk' => fake()->dateTimeBetween('-1 year', 'now'),
            'ketua_blesscomn_baru' => fake()->name(),
            'assistent_blesscomn_baru' => fake()->name(),
            'created_by' => User::factory(),
        ];
    }
}
