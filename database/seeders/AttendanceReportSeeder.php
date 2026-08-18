<?php

namespace Database\Seeders;

use App\Models\AttendanceReport;
use App\Models\Blesscomn;
use App\Models\User;
use App\Services\AttendanceReportService;
use Illuminate\Database\Seeder;

class AttendanceReportSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(AttendanceReportService::class);
        $actor = User::query()->where('email', 'operator@igniteyouth.test')->first()
            ?? User::query()->where('email', 'adminwilayah@igniteyouth.test')->first();

        $reports = [
            'Bethel Pusat' => [
                ['days_ago' => 7, 'male' => 18, 'female' => 20, 'new_male' => 2, 'new_female' => 3],
                ['days_ago' => 14, 'male' => 17, 'female' => 19, 'new_male' => 2, 'new_female' => 2],
                ['days_ago' => 21, 'male' => 16, 'female' => 18, 'new_male' => 1, 'new_female' => 2],
                ['days_ago' => 28, 'male' => 19, 'female' => 21, 'new_male' => 3, 'new_female' => 2],
            ],
            'Kasih Utara' => [
                ['days_ago' => 10, 'male' => 14, 'female' => 16, 'new_male' => 1, 'new_female' => 2],
                ['days_ago' => 24, 'male' => 13, 'female' => 15, 'new_male' => 1, 'new_female' => 1],
                ['days_ago' => 38, 'male' => 12, 'female' => 14, 'new_male' => 0, 'new_female' => 2],
            ],
            'Harapan Timur' => [
                ['days_ago' => 45, 'male' => 10, 'female' => 12, 'new_male' => 1, 'new_female' => 1],
            ],
            'Iman Barat' => [
                ['days_ago' => 75, 'male' => 9, 'female' => 11, 'new_male' => 0, 'new_female' => 1],
            ],
            'Bethel Pembaruan' => [
                ['days_ago' => 6, 'male' => 11, 'female' => 13, 'new_male' => 2, 'new_female' => 1],
                ['days_ago' => 13, 'male' => 10, 'female' => 12, 'new_male' => 1, 'new_female' => 1],
            ],
            'Kasih Utara Generasi Baru' => [
                ['days_ago' => 18, 'male' => 8, 'female' => 10, 'new_male' => 1, 'new_female' => 0],
            ],
        ];

        foreach ($reports as $blesscomnName => $entries) {
            $blesscomn = Blesscomn::query()->where('nama_blesscomn', $blesscomnName)->first();

            if (! $blesscomn) {
                continue;
            }

            foreach ($entries as $entry) {
                $date = now()->subDays($entry['days_ago'])->toDateString();

                $exists = AttendanceReport::query()
                    ->where('blesscomn_id', $blesscomn->id)
                    ->whereDate('tanggal_blesscomn', $date)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $service->create([
                    'blesscomn_id' => $blesscomn->id,
                    'tanggal_blesscomn' => $date,
                    'jumlah_kehadiran_pria' => $entry['male'],
                    'jumlah_kehadiran_wanita' => $entry['female'],
                    'jumlah_orangbaru_pria' => $entry['new_male'],
                    'jumlah_orangbaru_wanita' => $entry['new_female'],
                ], $actor);
            }
        }
    }
}
