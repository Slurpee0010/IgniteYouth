<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Wilayah>
 */
class WilayahFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Wilayah ' . fake()->unique()->city();

        return [
            'kode' => fake()->unique()->lexify('WIL???'),
            'nama' => $name,
        ];
    }
}
