<?php

namespace Database\Factories;

use App\Enums\BlesscomnCreationSource;
use App\Enums\BlesscomnStatus;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Blesscomn>
 */
class BlesscomnFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_blesscomn' => fake()->unique()->numerify('BLC-#####'),
            'nama_blesscomn' => 'Blesscomn ' . fake()->unique()->city(),
            'wilayah_id' => Wilayah::factory(),
            'wilayah_blesscomn' => fn (array $attributes) => Wilayah::query()->find($attributes['wilayah_id'])?->nama ?? 'Pusat',
            'tanggal_blesscomn_terbentuk' => fake()->dateTimeBetween('-3 years', '-1 month'),
            'ketua_blesscomn' => fake()->name(),
            'assistent_blesscomn' => fake()->name(),
            'parent_blesscomn_id' => null,
            'status_blesscomn' => fake()->randomElement([
                BlesscomnStatus::AKTIF->value,
                BlesscomnStatus::KURANG_AKTIF->value,
                BlesscomnStatus::TIDAK_AKTIF->value,
            ]),
            'created_source' => BlesscomnCreationSource::MANUAL->value,
            'created_by' => User::factory(),
            'deleted_by' => null,
        ];
    }
}
