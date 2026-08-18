<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Blesscomn;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WilayahApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_wilayah_master(): void
    {
        $this->actingAsAdmin();

        $response = $this->postJson('/api/wilayahs', [
            'kode' => 'TST',
            'nama' => 'Test Wilayah',
        ])->assertCreated();

        $wilayahId = $response->json('data.id');

        $this->putJson("/api/wilayahs/{$wilayahId}", [
            'kode' => 'TS2',
            'nama' => 'Test Wilayah Revisi',
        ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Test Wilayah Revisi');
    }

    public function test_wilayah_cannot_be_deleted_when_still_used_by_operational_data(): void
    {
        $this->actingAsAdmin();

        $wilayah = Wilayah::factory()->create();
        Blesscomn::factory()->create([
            'wilayah_id' => $wilayah->id,
            'wilayah_blesscomn' => $wilayah->nama,
        ]);

        $this->deleteJson("/api/wilayahs/{$wilayah->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['wilayah']);
    }

    private function actingAsAdmin(): User
    {
        $user = User::factory()->create([
            'role' => UserRole::ADMIN_PUSAT->value,
        ]);

        Sanctum::actingAs($user);

        return $user;
    }
}
