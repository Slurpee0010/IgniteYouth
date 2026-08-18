<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            WilayahSeeder::class,
            BlesscomnSeeder::class,
            BlesscomnSplitSeeder::class,
            AttendanceReportSeeder::class,
            BukuSeeder::class,
            PemuridanSeeder::class,
        ]);
    }
}
