<?php

namespace Tests\Feature;

use App\Enums\JenisBuku;
use App\Enums\UserRole;
use App\Models\AnakPa;
use App\Models\Blesscomn;
use App\Models\Buku;
use App\Models\LaporanPa;
use App\Models\Pembimbing;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PemuridanApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembimbing_crud_flow_works(): void
    {
        $admin = $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Pusat', 'Bethel Test Pusat');
        $book = Buku::factory()->create([
            'jenis_buku' => JenisBuku::PEMURIDAN_RESMI_GKKD->value,
        ]);

        $response = $this->postJson('/api/pembimbing', [
            'nama' => 'Mentor Test',
            'email' => 'mentor.test@igniteyouth.test',
            'nomor_wa' => '08123456789',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => $book->id,
            'anak_pa_ids' => [],
        ])->assertOk();

        $pembimbingId = $response->json('data.id');

        $this->putJson("/api/pembimbing/{$pembimbingId}", [
            'nama' => 'Mentor Test Baru',
            'email' => 'mentor.test@igniteyouth.test',
            'nomor_wa' => '08123456789',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => $book->id,
            'anak_pa_ids' => [],
        ])->assertOk()->assertJsonPath('data.nama', 'Mentor Test Baru');

        $this->deleteJson("/api/pembimbing/{$pembimbingId}")
            ->assertNoContent();

        $this->assertSoftDeleted('data_pembimbing', [
            'id' => $pembimbingId,
            'deleted_by' => $admin->id,
        ]);
    }

    public function test_anak_pa_crud_flow_works(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Utara', 'Kasih Test Utara');
        $book = Buku::factory()->create();
        $pembimbing = Pembimbing::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
        ]);

        $response = $this->postJson('/api/anak-pa', [
            'nama' => 'Murid Test',
            'email' => 'murid.test@igniteyouth.test',
            'nomor_wa' => '08221111111',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $pembimbing->id,
            'buku_id' => $book->id,
        ])->assertOk();

        $anakPaId = $response->json('data.id');

        $this->putJson("/api/anak-pa/{$anakPaId}", [
            'nama' => 'Murid Test Baru',
            'email' => 'murid.test@igniteyouth.test',
            'nomor_wa' => '08221111111',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $pembimbing->id,
            'buku_id' => $book->id,
        ])->assertOk()->assertJsonPath('data.nama', 'Murid Test Baru');

        $this->deleteJson("/api/anak-pa/{$anakPaId}")
            ->assertNoContent();

        $this->assertSoftDeleted('data_anak_pa', ['id' => $anakPaId]);
    }

    public function test_buku_crud_flow_works(): void
    {
        $this->actingAsAdmin();

        $response = $this->postJson('/api/buku', [
            'id_buku' => 'BK-TEST-01',
            'nama_buku' => 'Buku Test',
            'jenis_buku' => JenisBuku::PEMURIDAN_RESMI_GKKD->value,
            'jumlah_bab' => 7,
        ])->assertOk();

        $bukuId = $response->json('data.id');

        $this->putJson("/api/buku/{$bukuId}", [
            'id_buku' => 'BK-TEST-01',
            'nama_buku' => 'Buku Test Revisi',
            'jenis_buku' => JenisBuku::BUKU_LAINNYA->value,
            'jumlah_bab' => 8,
        ])->assertOk()->assertJsonPath('data.nama_buku', 'Buku Test Revisi');

        $this->deleteJson("/api/buku/{$bukuId}")
            ->assertNoContent();

        $this->assertSoftDeleted('data_buku', ['id' => $bukuId]);
    }

    public function test_laporan_pa_crud_flow_works(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Timur', 'Harapan Test Timur');
        $book = Buku::factory()->create(['jumlah_bab' => 10]);
        $pembimbing = Pembimbing::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => $book->id,
        ]);
        $anakPa = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $pembimbing->id,
            'buku_id' => $book->id,
        ]);
        $anakPaDua = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $pembimbing->id,
            'buku_id' => $book->id,
        ]);

        $response = $this->postJson('/api/laporan-pa', [
            'wilayah_id' => $wilayah->id,
            'pembimbing_id' => $pembimbing->id,
            'anak_pa_ids' => [$anakPa->id, $anakPaDua->id],
            'buku_id' => $book->id,
            'bab' => 3,
            'tanggal_pa' => now()->toDateString(),
        ])->assertOk()
            ->assertJsonPath('data.anak_pa_ids.0', $anakPa->id)
            ->assertJsonPath('data.anak_pa_ids.1', $anakPaDua->id);

        $laporanId = $response->json('data.id');

        $this->putJson("/api/laporan-pa/{$laporanId}", [
            'wilayah_id' => $wilayah->id,
            'pembimbing_id' => $pembimbing->id,
            'anak_pa_ids' => [$anakPaDua->id],
            'buku_id' => $book->id,
            'bab' => 4,
            'tanggal_pa' => now()->subDay()->toDateString(),
        ])->assertOk()->assertJsonPath('data.bab', 4);

        $this->assertDatabaseHas('laporan_pa_anak_pa', [
            'laporan_pa_id' => $laporanId,
            'anak_pa_id' => $anakPaDua->id,
        ]);
        $this->assertDatabaseMissing('laporan_pa_anak_pa', [
            'laporan_pa_id' => $laporanId,
            'anak_pa_id' => $anakPa->id,
        ]);

        $this->deleteJson("/api/laporan-pa/{$laporanId}")
            ->assertNoContent();

        $this->assertSoftDeleted('laporan_pa', ['id' => $laporanId]);
    }

    public function test_pembimbing_self_relation_is_persisted(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Barat', 'Iman Test Barat');
        $parent = Pembimbing::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
        ]);

        $response = $this->postJson('/api/pembimbing', [
            'nama' => 'Anak Mentor',
            'email' => 'anak.mentor@igniteyouth.test',
            'nomor_wa' => '08110002000',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'parent_pembimbing_id' => $parent->id,
            'anak_pa_ids' => [],
        ])->assertOk();

        $this->assertSame($parent->id, $response->json('data.parent.id'));
    }

    public function test_pembimbing_can_sync_selected_anak_pa(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Pusat', 'Bethel Sinkron');
        $anakOne = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
        ]);
        $anakTwo = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
        ]);

        $response = $this->postJson('/api/pembimbing', [
            'nama' => 'Mentor Sinkron',
            'email' => 'mentor.sinkron@igniteyouth.test',
            'nomor_wa' => '08110003000',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'anak_pa_ids' => [$anakOne->id, $anakTwo->id],
        ])->assertOk();

        $pembimbingId = $response->json('data.id');

        $this->assertDatabaseHas('data_anak_pa', [
            'id' => $anakOne->id,
            'pembimbing_id' => $pembimbingId,
        ]);
        $this->assertDatabaseHas('data_anak_pa', [
            'id' => $anakTwo->id,
            'pembimbing_id' => $pembimbingId,
        ]);
    }

    public function test_buku_lainnya_requires_custom_value(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Selatan', 'Shalom Test Selatan');

        $this->postJson('/api/anak-pa', [
            'nama' => 'Murid Buku Lainnya',
            'email' => 'murid.buku@igniteyouth.test',
            'nomor_wa' => '08223334444',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => 'lainnya',
        ])->assertStatus(422)->assertJsonValidationErrors(['buku_lainnya']);
    }

    public function test_laporan_pa_filter_by_wilayah_returns_expected_records(): void
    {
        $this->actingAsAdmin();
        [$wilayahOne, $blesscomnOne] = $this->createWilayahAndBlesscomn('Pusat', 'Bethel Filter A');
        [$wilayahTwo, $blesscomnTwo] = $this->createWilayahAndBlesscomn('Utara', 'Bethel Filter B');
        $book = Buku::factory()->create(['jumlah_bab' => 5]);

        $mentorOne = Pembimbing::factory()->create([
            'nama' => 'Mentor A',
            'wilayah_id' => $wilayahOne->id,
            'blesscomn_id' => $blesscomnOne->id,
            'buku_id' => $book->id,
        ]);
        $childOne = AnakPa::factory()->create([
            'nama' => 'Anak A',
            'wilayah_id' => $wilayahOne->id,
            'blesscomn_id' => $blesscomnOne->id,
            'pembimbing_id' => $mentorOne->id,
            'buku_id' => $book->id,
        ]);
        $mentorTwo = Pembimbing::factory()->create([
            'nama' => 'Mentor B',
            'wilayah_id' => $wilayahTwo->id,
            'blesscomn_id' => $blesscomnTwo->id,
            'buku_id' => $book->id,
        ]);
        $childTwo = AnakPa::factory()->create([
            'nama' => 'Anak B',
            'wilayah_id' => $wilayahTwo->id,
            'blesscomn_id' => $blesscomnTwo->id,
            'pembimbing_id' => $mentorTwo->id,
            'buku_id' => $book->id,
        ]);

        LaporanPa::factory()->create([
            'wilayah_id' => $wilayahOne->id,
            'pembimbing_id' => $mentorOne->id,
            'anak_pa_id' => $childOne->id,
            'buku_id' => $book->id,
        ]);
        LaporanPa::factory()->create([
            'wilayah_id' => $wilayahTwo->id,
            'pembimbing_id' => $mentorTwo->id,
            'anak_pa_id' => $childTwo->id,
            'buku_id' => $book->id,
        ]);

        $this->getJson("/api/laporan-pa?wilayah_id={$wilayahOne->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.wilayah.id', $wilayahOne->id);
    }

    public function test_laporan_pa_can_store_multiple_anak_pa_for_one_meeting(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Tengah', 'Bethel Multi Anak');
        $book = Buku::factory()->create(['jumlah_bab' => 6]);
        $pembimbing = Pembimbing::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => $book->id,
        ]);
        $anakSatu = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $pembimbing->id,
        ]);
        $anakDua = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $pembimbing->id,
        ]);

        $response = $this->postJson('/api/laporan-pa', [
            'wilayah_id' => $wilayah->id,
            'pembimbing_id' => $pembimbing->id,
            'anak_pa_ids' => [$anakSatu->id, $anakDua->id],
            'buku_id' => $book->id,
            'bab' => 2,
            'tanggal_pa' => now()->toDateString(),
        ])->assertOk();

        $laporanId = $response->json('data.id');

        $this->assertSame($anakSatu->id, $response->json('data.anak_pa_id'));
        $this->assertSame([$anakSatu->id, $anakDua->id], $response->json('data.anak_pa_ids'));
        $this->assertDatabaseHas('laporan_pa_anak_pa', [
            'laporan_pa_id' => $laporanId,
            'anak_pa_id' => $anakSatu->id,
        ]);
        $this->assertDatabaseHas('laporan_pa_anak_pa', [
            'laporan_pa_id' => $laporanId,
            'anak_pa_id' => $anakDua->id,
        ]);
    }

    public function test_laporan_pa_bab_must_not_exceed_book_total_chapters(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Timur', 'Harapan Bab Test');
        $book = Buku::factory()->create(['jumlah_bab' => 3]);
        $pembimbing = Pembimbing::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => $book->id,
        ]);
        $anakPa = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $pembimbing->id,
            'buku_id' => $book->id,
        ]);

        $this->postJson('/api/laporan-pa', [
            'wilayah_id' => $wilayah->id,
            'pembimbing_id' => $pembimbing->id,
            'anak_pa_ids' => [$anakPa->id],
            'buku_id' => $book->id,
            'bab' => 4,
            'tanggal_pa' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['bab']);
    }

    public function test_pemuridan_report_aggregations_return_expected_ranking(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Pusat', 'Bethel Report Test');
        $book = Buku::factory()->create(['jumlah_bab' => 12]);

        $mentorTop = Pembimbing::factory()->create([
            'nama' => 'Mentor Top',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => $book->id,
        ]);
        $mentorSecond = Pembimbing::factory()->create([
            'nama' => 'Mentor Kedua',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => $book->id,
        ]);

        $anakTopOne = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $mentorTop->id,
            'buku_id' => $book->id,
        ]);
        $anakTopTwo = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $mentorTop->id,
            'buku_id' => $book->id,
        ]);
        $anakSecond = AnakPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $mentorSecond->id,
            'buku_id' => $book->id,
        ]);

        foreach ([7, 14, 21] as $daysAgo) {
            LaporanPa::factory()->create([
                'wilayah_id' => $wilayah->id,
                'pembimbing_id' => $mentorTop->id,
                'anak_pa_id' => $daysAgo === 21 ? $anakTopTwo->id : $anakTopOne->id,
                'buku_id' => $book->id,
                'bab' => 1,
                'tanggal_pa' => now()->subDays($daysAgo)->toDateString(),
            ]);
        }

        LaporanPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'pembimbing_id' => $mentorSecond->id,
            'anak_pa_id' => $anakSecond->id,
            'buku_id' => $book->id,
            'bab' => 2,
            'tanggal_pa' => now()->subDays(5)->toDateString(),
        ]);

        $response = $this->getJson('/api/pemuridan/reports')
            ->assertOk();

        $this->assertSame('Mentor Top', $response->json('data.frequency.0.nama_pembimbing'));
        $this->assertSame(3, $response->json('data.frequency.0.jumlah_laporan'));
        $this->assertSame(1, $response->json('data.most_diligent.0.ranking'));
        $this->assertSame('Mentor Top', $response->json('data.most_diligent.0.nama_pembimbing'));
    }

    public function test_soft_deleted_entities_appear_in_deleted_report(): void
    {
        $this->actingAsAdmin();
        [$wilayah, $blesscomn] = $this->createWilayahAndBlesscomn('Selatan', 'Shalom Deleted Test');
        $book = Buku::factory()->create(['jumlah_bab' => 5]);

        $mentor = Pembimbing::factory()->create([
            'nama' => 'Mentor Dihapus',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'buku_id' => $book->id,
        ]);
        $anakPa = AnakPa::factory()->create([
            'nama' => 'Anak Dihapus',
            'wilayah_id' => $wilayah->id,
            'blesscomn_id' => $blesscomn->id,
            'pembimbing_id' => $mentor->id,
            'buku_id' => $book->id,
        ]);
        $laporan = LaporanPa::factory()->create([
            'wilayah_id' => $wilayah->id,
            'pembimbing_id' => $mentor->id,
            'anak_pa_id' => $anakPa->id,
            'buku_id' => $book->id,
            'tanggal_pa' => now()->toDateString(),
        ]);

        $this->deleteJson("/api/laporan-pa/{$laporan->id}")->assertNoContent();
        $this->deleteJson("/api/anak-pa/{$anakPa->id}")->assertNoContent();
        $this->deleteJson("/api/pembimbing/{$mentor->id}")->assertNoContent();

        $response = $this->getJson('/api/pemuridan/reports')
            ->assertOk();

        $this->assertContains(
            'Mentor Dihapus',
            array_column($response->json('data.deleted.pembimbing'), 'nama'),
        );
        $this->assertContains(
            'Anak Dihapus',
            array_column($response->json('data.deleted.anak_pa'), 'nama'),
        );
        $this->assertContains(
            'Mentor Dihapus',
            array_column($response->json('data.deleted.laporan_pa'), 'pembimbing'),
        );
    }

    private function actingAsAdmin(): User
    {
        $user = User::factory()->create([
            'role' => UserRole::ADMIN_PUSAT->value,
        ]);

        Sanctum::actingAs($user);

        return $user;
    }

    private function createWilayahAndBlesscomn(string $wilayahName, string $blesscomnName): array
    {
        $wilayah = Wilayah::factory()->create([
            'nama' => $wilayahName,
            'kode' => strtoupper(substr($wilayahName, 0, 3)) . fake()->unique()->randomNumber(2),
        ]);

        $blesscomn = Blesscomn::factory()->create([
            'nama_blesscomn' => $blesscomnName,
            'wilayah_id' => $wilayah->id,
            'wilayah_blesscomn' => $wilayah->nama,
        ]);

        return [$wilayah, $blesscomn];
    }
}
