<?php

namespace Tests\Feature;

use App\Enums\BlesscomnCreationSource;
use App\Enums\BlesscomnStatus;
use App\Enums\UserRole;
use App\Models\Blesscomn;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BlesscomnSplitApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_split_creation_creates_child_blesscomn_and_history_record(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::ADMIN_PUSAT->value,
        ]);

        $parent = Blesscomn::factory()->create([
            'wilayah_id' => Wilayah::factory(),
            'created_source' => BlesscomnCreationSource::MANUAL->value,
            'status_blesscomn' => BlesscomnStatus::AKTIF->value,
        ]);

        $wilayahBaru = Wilayah::factory()->create();

        Sanctum::actingAs($user);

        $payload = [
            'blesscomn_asal_id' => $parent->id,
            'nama_blesscomn_baru' => 'Blesscomn Split Test',
            'wilayah_id' => $wilayahBaru->id,
            'tanggal_blesscomn_terbentuk' => now()->toDateString(),
            'ketua_blesscomn_baru' => 'Split Leader',
            'assistent_blesscomn_baru' => 'Split Assistant',
        ];

        $this->postJson('/api/splits', $payload)
            ->assertCreated()
            ->assertJsonPath('data.source_blesscomn.id', $parent->id)
            ->assertJsonPath('data.nama_blesscomn_baru', 'Blesscomn Split Test');

        $this->assertDatabaseHas('blesscomns', [
            'nama_blesscomn' => 'Blesscomn Split Test',
            'parent_blesscomn_id' => $parent->id,
            'wilayah_id' => $wilayahBaru->id,
            'created_source' => BlesscomnCreationSource::SPLIT->value,
        ]);

        $this->assertDatabaseHas('blesscomn_splits', [
            'blesscomn_asal_id' => $parent->id,
            'nama_blesscomn_baru' => 'Blesscomn Split Test',
            'wilayah_id' => $wilayahBaru->id,
        ]);
    }
}
