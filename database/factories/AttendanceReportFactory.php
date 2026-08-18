<?php

namespace Database\Factories;

use App\Models\Blesscomn;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AttendanceReport>
 */
class AttendanceReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $attendanceMale = fake()->numberBetween(5, 25);
        $attendanceFemale = fake()->numberBetween(5, 25);
        $newMale = fake()->numberBetween(0, 5);
        $newFemale = fake()->numberBetween(0, 5);

        return [
            'blesscomn_id' => Blesscomn::factory(),
            'wilayah_id' => fn (array $attributes) => Blesscomn::query()->find($attributes['blesscomn_id'])?->wilayah_id,
            'tanggal_blesscomn' => fake()->dateTimeBetween('-90 days', 'now'),
            'wilayah_blesscomn_snapshot' => fn (array $attributes) => Blesscomn::query()->find($attributes['blesscomn_id'])?->wilayah_blesscomn ?? 'Pusat',
            'jumlah_kehadiran_pria' => $attendanceMale,
            'jumlah_kehadiran_wanita' => $attendanceFemale,
            'total_priadanwanita' => $attendanceMale + $attendanceFemale,
            'jumlah_orangbaru_pria' => $newMale,
            'jumlah_orangbaru_wanita' => $newFemale,
            'total_orangbaru_priadanwanita' => $newMale + $newFemale,
            'grandtotal' => $attendanceMale + $attendanceFemale,
            'created_by' => User::factory(),
        ];
    }
}
