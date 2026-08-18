<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Super Admin Igniteyouth',
                'email' => 'superadmin@igniteyouth.test',
                'role' => UserRole::SUPER_ADMIN->value,
            ],
            [
                'name' => 'Admin Pusat Igniteyouth',
                'email' => 'adminpusat@igniteyouth.test',
                'role' => UserRole::ADMIN_PUSAT->value,
            ],
            [
                'name' => 'Admin Wilayah Igniteyouth',
                'email' => 'adminwilayah@igniteyouth.test',
                'role' => UserRole::ADMIN_WILAYAH->value,
            ],
            [
                'name' => 'Operator Igniteyouth',
                'email' => 'operator@igniteyouth.test',
                'role' => UserRole::OPERATOR_INPUT->value,
            ],
            [
                'name' => 'Pemantau Igniteyouth',
                'email' => 'viewer@igniteyouth.test',
                'role' => UserRole::VIEWER->value,
            ],
        ];

        foreach ($users as $payload) {
            User::query()->updateOrCreate(
                ['email' => $payload['email']],
                [
                    'name' => $payload['name'],
                    'password' => Hash::make('password'),
                    'role' => $payload['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'remember_token' => Str::random(10),
                ],
            );
        }
    }
}
