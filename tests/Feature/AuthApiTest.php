<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_receive_token(): void
    {
        $user = User::factory()->create([
            'email' => 'superadmin@example.test',
            'password' => Hash::make('password'),
            'role' => UserRole::SUPER_ADMIN->value,
            'is_active' => true,
        ]);

        $this->postJson('/api/login', [
            'email' => 'superadmin@example.test',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'email', 'role', 'abilities'],
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth',
            'event' => 'login',
        ]);
    }
}
