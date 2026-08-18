<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => fake()->randomElement(['auth', 'blesscomn', 'attendance', 'split', 'user']),
            'event' => fake()->randomElement(['created', 'updated', 'deleted', 'login', 'logout']),
            'description' => fake()->sentence(),
            'auditable_type' => null,
            'auditable_id' => null,
            'old_values' => ['before' => fake()->word()],
            'new_values' => ['after' => fake()->word()],
            'metadata' => ['source' => 'factory'],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }
}
