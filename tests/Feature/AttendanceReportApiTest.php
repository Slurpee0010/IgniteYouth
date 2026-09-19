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

class AttendanceReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_store_computes_totals_and_prevents_duplicates(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::OPERATOR_INPUT->value,
        ]);

        $blesscomn = Blesscomn::factory()->create([
            'wilayah_id' => Wilayah::factory(),
            'status_blesscomn' => BlesscomnStatus::AKTIF->value,
            'created_source' => BlesscomnCreationSource::MANUAL->value,
        ]);

        $user->update(['wilayah_id' => $blesscomn->wilayah_id]);
        Sanctum::actingAs($user);

        $payload = [
            'blesscomn_id' => $blesscomn->id,
            'tanggal_blesscomn' => now()->toDateString(),
            'jumlah_kehadiran_pria' => 12,
            'jumlah_kehadiran_wanita' => 15,
            'jumlah_orangbaru_pria' => 2,
            'jumlah_orangbaru_wanita' => 1,
        ];

        $this->postJson('/api/attendance', $payload)
            ->assertOk()
            ->assertJsonPath('data.total_priadanwanita', 27)
            ->assertJsonPath('data.total_orangbaru_priadanwanita', 3)
            ->assertJsonPath('data.grandtotal', 27)
            ->assertJsonPath('data.wilayah_blesscomn_snapshot', $blesscomn->wilayah_blesscomn);

        $this->assertDatabaseHas('attendance_reports', [
            'blesscomn_id' => $blesscomn->id,
            'total_priadanwanita' => 27,
            'total_orangbaru_priadanwanita' => 3,
            'grandtotal' => 27,
        ]);

        $this->postJson('/api/attendance', $payload)
            ->assertStatus(422);
    }
}
