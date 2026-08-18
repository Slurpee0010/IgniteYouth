<?php

namespace Database\Factories;

use App\Enums\JenisBuku;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Buku>
 */
class BukuFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_buku' => fake()->unique()->bothify('BK-###'),
            'nama_buku' => 'Buku ' . fake()->unique()->words(2, true),
            'jenis_buku' => fake()->randomElement(JenisBuku::values()),
            'jumlah_bab' => fake()->numberBetween(4, 12),
            'deleted_by' => null,
        ];
    }
}
