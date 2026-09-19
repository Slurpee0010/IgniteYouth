<?php

namespace Tests\Feature;

use App\Models\AnakPa;
use App\Models\Blesscomn;
use App\Models\Jemaat;
use App\Models\Pembimbing;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\IgniteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UnifiedJemaatTest extends TestCase
{
    use RefreshDatabase;

    private function login(?Wilayah $region = null, string $role = 'admin_wilayah'): User
    {
        $u = User::factory()->create(['role' => $role, 'wilayah_id' => $region?->id]);
        Sanctum::actingAs($u);

        return $u;
    }

    private function person(Wilayah $region, string $name = 'Jemaat'): Jemaat
    {
        return Jemaat::create(['nama' => $name, 'wilayah_id' => $region->id]);
    }

    public function test_unassigned_accounts_are_denied_and_global_management_is_superadmin_only(): void
    {
        $region = Wilayah::factory()->create();
        foreach (['admin_pusat', 'admin_wilayah', 'operator_input', 'viewer'] as $role) {
            $user = $this->login(null, $role);
            $this->getJson('/api/jemaat')->assertForbidden();
            $this->getJson('/api/me')->assertOk();
            $user->update(['wilayah_id' => $region->id]);
            $this->getJson('/api/jemaat')->assertOk();
            $this->getJson('/api/users')->assertForbidden();
            $this->postJson('/api/wilayahs', ['kode' => 'NEW', 'nama' => 'Baru'])->assertForbidden();
            $this->postJson('/api/postal/imports')->assertForbidden();
            if (in_array($role, ['operator_input', 'viewer'])) {
                $this->postJson('/api/jemaat', ['nama' => 'Baru', 'wilayah_id' => $region->id])->assertForbidden();
                $this->postJson('/api/ignite/sessions', ['tanggal' => '2026-01-04'])->assertForbidden();
            }
        }
    }

    public function test_foreign_ids_search_relationships_and_mutations_are_scoped(): void
    {
        $a = Wilayah::factory()->create();
        $b = Wilayah::factory()->create();
        $own = $this->person($a, 'Visible');
        $foreign = $this->person($b, 'Private');
        $group = Blesscomn::factory()->create(['wilayah_id' => $b->id]);
        $legacy = Pembimbing::factory()->create(['wilayah_id' => $b->id]);
        $this->login($a);
        $this->getJson('/api/jemaat')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nama', 'Visible');
        $this->getJson('/api/jemaat?wilayah_id='.$b->id)->assertJsonCount(0, 'data');
        $this->getJson('/api/jemaat/'.$foreign->id)->assertNotFound();
        $this->putJson('/api/jemaat/'.$foreign->id, ['nama' => 'Hacked', 'wilayah_id' => $a->id])->assertNotFound();
        $this->postJson('/api/anak-pa', ['jemaat_id' => $own->id, 'mentor_id' => $foreign->id])->assertNotFound();
        $this->postJson('/api/anak-pa', ['jemaat_id' => $own->id, 'blesscomn_id' => $group->id])->assertNotFound();
        $this->getJson('/api/pembimbing/'.$legacy->id)->assertNotFound();
        $this->postJson('/api/pembimbing/'.$legacy->id.'/restore')->assertNotFound();
        $this->getJson('/api/pembimbing/options?wilayah_id='.$b->id)->assertJsonCount(0, 'data');
        $this->getJson('/api/jemaat/matches?nama=Private')->assertJsonCount(0, 'data')->assertJsonPath('has_private_matches', true)->assertJsonMissing(['nama' => 'Private']);
        $session = $this->postJson('/api/ignite/sessions', ['tanggal' => '2026-01-04'])->json('data.id');
        $this->getJson("/api/ignite/sessions/$session/attendance/{$foreign->id}")->assertNotFound();
        $this->putJson("/api/ignite/sessions/$session/attendance", ['jemaat_id' => $foreign->id, 'hadir' => true, 'version' => 0])->assertNotFound();
        $this->postJson("/api/ignite/sessions/$session/complete", ['wilayah_id' => $b->id, 'revision' => 0])->assertForbidden();
    }

    public function test_shared_identity_supports_both_roles_and_optional_blesscomn_and_history(): void
    {
        $region = Wilayah::factory()->create();
        $this->login($region);
        $id = $this->postJson('/api/jemaat', ['nama' => 'Murid', 'wilayah_id' => $region->id])->assertCreated()->json('data.id');
        $mentor = $this->person($region, 'Senior');
        $child = $this->postJson('/api/anak-pa', ['jemaat_id' => $id, 'mentor_id' => $mentor->id])->assertOk()->assertJsonPath('data.blesscomn_id', null)->json('data.id');
        $leader = $this->postJson('/api/pembimbing', ['jemaat_id' => $id])->assertOk()->json('data.id');
        $this->postJson('/api/pembimbing', ['jemaat_id' => $id])->assertOk()->assertJsonPath('data.id', $leader);
        $this->putJson('/api/jemaat/'.$id, ['nama' => 'Nama Baru', 'wilayah_id' => $region->id])->assertOk();
        $this->getJson('/api/anak-pa/'.$child)->assertJsonPath('data.nama', 'Nama Baru');
        $this->getJson('/api/pembimbing/'.$leader)->assertJsonPath('data.nama', 'Nama Baru')->assertJsonPath('data.parent.nama', 'Senior');
        $one = Blesscomn::factory()->create(['wilayah_id' => $region->id]);
        $two = Blesscomn::factory()->create(['wilayah_id' => $region->id]);
        foreach ([$one, $two] as $group) {
            $this->postJson('/api/blesscomns/'.$group->id.'/members', ['jemaat_id' => $id, 'peran' => 'anggota'])->assertOk();
        }
        $this->assertDatabaseCount('blesscomn_memberships', 2);
        $this->assertDatabaseHas('blesscomn_memberships', ['jemaat_id' => $id, 'blesscomn_id' => $one->id, 'active' => null]);
        $this->assertDatabaseHas('data_anak_pa', ['id' => $child, 'blesscomn_id' => $two->id]);
        $this->postJson('/api/pembimbing', ['jemaat_id' => $mentor->id, 'mentor_id' => $id])->assertUnprocessable();
    }

    public function test_same_names_and_shared_phones_never_auto_merge_and_registration_retries_are_idempotent(): void
    {
        $region = Wilayah::factory()->create();
        $this->login($region);
        $payload = ['nama' => '  Nama Sama ', 'nomor_wa' => '0812-3000', 'wilayah_id' => $region->id, 'request_id' => (string) Str::uuid()];
        $first = $this->postJson('/api/jemaat', $payload)->assertCreated()->json('data.id');
        $this->postJson('/api/jemaat', $payload)->assertCreated()->assertJsonPath('data.id', $first);
        $payload['request_id'] = (string) Str::uuid();
        $this->postJson('/api/jemaat', $payload)->assertUnprocessable();
        $this->postJson('/api/jemaat', $payload + ['confirm_distinct' => true])->assertCreated();
        $this->assertDatabaseCount('jemaat', 2);
        $this->getJson('/api/jemaat?search=628123000')->assertJsonCount(2, 'data');
    }

    public function test_pending_attendance_resolves_without_transfer_or_duplicate_visit(): void
    {
        $a = Wilayah::factory()->create();
        $b = Wilayah::factory()->create();
        $existing = $this->person($b, 'Lintas');
        $adminB = $this->login($b);
        $session = app(IgniteService::class)->open('2026-01-04');
        app(IgniteService::class)->mark($session, $existing, true, 0, $adminB);
        $this->login($a);
        $payload = ['nama' => 'Lintas', 'wilayah_id' => $a->id, 'request_id' => (string) Str::uuid()];
        $pending = $this->postJson('/api/jemaat', $payload)->assertStatus(202)->assertJsonPath('status', 'pending')->assertJsonMissingPath('data.candidate_ids')->json('data.id');
        $this->putJson("/api/ignite/sessions/{$session->id}/pending", ['pending_registration_id' => $pending, 'hadir' => true, 'version' => 0])->assertOk();
        $this->getJson('/api/ignite/pending')->assertForbidden();
        $this->login(null, 'super_admin');
        $this->postJson("/api/ignite/pending/$pending/resolve", ['jemaat_id' => $existing->id, 'confirmed' => true])->assertOk();
        $this->postJson("/api/ignite/pending/$pending/resolve", ['jemaat_id' => $existing->id, 'confirmed' => true])->assertOk();
        $this->assertDatabaseCount('jemaat', 1);
        $this->assertDatabaseCount('ignite_attendances', 1);
        $this->assertDatabaseHas('jemaat', ['id' => $existing->id, 'wilayah_id' => $b->id]);
        $this->assertDatabaseHas('ignite_pending_attendances', ['pending_registration_id' => $pending, 'hadir' => true]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'pending_consolidated']);
        $this->login($a);
        $this->getJson("/api/ignite/sessions/{$session->id}/roster")->assertJsonCount(0, 'people.data')->assertJsonCount(0, 'pending');
    }

    public function test_independent_attendance_writes_retries_conflicts_completion_and_historical_transfer(): void
    {
        $a = Wilayah::factory()->create();
        $b = Wilayah::factory()->create();
        $one = $this->person($a, 'One');
        $two = $this->person($a, 'Two');
        $this->login($a);
        $session = $this->postJson('/api/ignite/sessions', ['tanggal' => '2026-01-04'])->assertOk()->json('data.id');
        $this->postJson('/api/ignite/sessions', ['tanggal' => '2026-01-04'])->assertJsonPath('data.id', $session);
        $url = "/api/ignite/sessions/$session";
        foreach ([$one, $two] as $p) {
            $this->putJson($url.'/attendance', ['jemaat_id' => $p->id, 'hadir' => true, 'version' => 0])->assertOk()->assertJsonPath('data.version', 1);
        }
        $this->putJson($url.'/attendance', ['jemaat_id' => $one->id, 'hadir' => true, 'version' => 0])->assertOk()->assertJsonPath('data.version', 1);
        $this->putJson($url.'/attendance', ['jemaat_id' => $one->id, 'hadir' => false, 'version' => 0])->assertConflict();
        $this->postJson($url.'/complete', ['wilayah_id' => $a->id, 'revision' => 0])->assertConflict();
        $revision = $this->getJson($url.'/roster')->assertOk()->json('submission.revision');
        $this->postJson($url.'/complete', ['wilayah_id' => $a->id, 'revision' => $revision])->assertOk();
        $this->putJson($url.'/attendance', ['jemaat_id' => $one->id, 'hadir' => false, 'version' => 1])->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson($url.'/roster')->assertJsonPath('submission.completed_at', null);
        $this->assertDatabaseHas('ignite_attendances', ['jemaat_id' => $two->id, 'hadir' => true]);
        $this->login(null, 'super_admin');
        $this->postJson('/api/jemaat/'.$two->id.'/transfer', ['wilayah_id' => $b->id, 'end_affiliations' => true])->assertOk();
        $this->assertDatabaseHas('ignite_attendances', ['jemaat_id' => $two->id, 'wilayah_id' => $a->id]);
        $this->login($a);
        $this->getJson('/api/jemaat/'.$two->id)->assertNotFound();
        $this->login($b);
        $this->getJson('/api/jemaat/'.$two->id)->assertOk()->assertJsonCount(1, 'attendance');
    }

    public function test_postal_import_is_atomic_versioned_and_supports_multiple_matches(): void
    {
        $this->login(null, 'super_admin');
        $header = "kode_pos,kelurahan_desa,kecamatan,kota_kabupaten,provinsi\n";
        $csv = $header."12345,Desa A,Kec A,Kota A,Prov A\n12345,Desa B,Kec A,Kota A,Prov A\n";
        $file = fn ($content) => UploadedFile::fake()->createWithContent('postal.csv', $content);
        $this->postJson('/api/postal/imports', ['file' => $file($csv)])->assertCreated();
        $this->postJson('/api/postal/imports', ['file' => $file($csv)])->assertOk();
        $this->getJson('/api/postal?kode_pos=12345')->assertJsonCount(2, 'data');
        $this->getJson('/api/postal?kode_pos=99999')->assertJsonCount(0, 'data');
        $this->postJson('/api/postal/imports', ['file' => $file($csv."bad,Desa,Kec,Kota,Prov\n")])->assertUnprocessable();
        $this->assertDatabaseCount('postal_imports', 1);
        $this->assertDatabaseCount('postal_locations', 2);
        $region = Wilayah::factory()->create();
        $location = DB::table('postal_locations')->first();
        $this->postJson('/api/jemaat', ['nama' => 'Lokasi', 'wilayah_id' => $region->id, 'kode_pos' => '99999', 'postal_location_id' => $location->id])->assertUnprocessable();
        $this->postJson('/api/jemaat', ['nama' => 'Lokasi', 'wilayah_id' => $region->id, 'kode_pos' => '99999'])->assertCreated()->assertJsonPath('data.postal_location_id', null);
    }

    public function test_analytics_reconcile_completed_visits_unique_people_age_and_pending(): void
    {
        $region = Wilayah::factory()->create();
        $actor = $this->login($region);
        $person = $this->person($region);
        $person->update(['tanggal_lahir' => '2000-01-20']);
        $unknown = $this->person($region, 'Unknown age');
        $service = app(IgniteService::class);
        foreach (['2025-12-07', '2026-01-04', '2026-01-11'] as $date) {
            $s = $service->open($date);
            $service->mark($s, $person, true, 0, $actor);
            if ($date === '2026-01-04') {
                $service->mark($s, $unknown, true, 0, $actor);
            }
            $revision = $service->submission($s->id, $region->id)->revision;
            $service->complete($s, $region->id, $revision, $actor);
        }
        $incomplete = $service->open('2026-01-18');
        $service->mark($incomplete, $person, true, 0, $actor);
        $this->getJson('/api/ignite/analytics?start=2026-01-01&end=2026-01-31')->assertOk()->assertJsonPath('data.visits', 3)->assertJsonPath('data.unique_attendees', 2)->assertJsonPath('data.average', 1.5)->assertJsonPath('data.completed_services', 2)->assertJsonPath('data.incomplete_visits', 1)->assertJsonPath('data.average_age', 26)->assertJsonPath('data.age_coverage_percent', 50)->assertJsonPath('data.growth_percent', 50)->assertJsonMissing(['nama' => 'Jemaat']);
    }

    public function test_global_dashboard_returns_aggregate_numbers_without_foreign_individuals(): void
    {
        $a = Wilayah::factory()->create();
        $b = Wilayah::factory()->create();
        $foreign = Pembimbing::factory()->create(['wilayah_id' => $b->id, 'nama' => 'PRIVATE-MENTOR', 'email' => 'private@example.test']);
        $this->login($a);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.summary.total_pembimbing', 1)->assertJsonCount(0, 'data.top_pembimbing')->assertJsonMissing(['nama' => 'PRIVATE-MENTOR']);
        foreach (['/api/pemuridan/reports', '/api/pembimbing', '/api/pembimbing/deleted', '/api/anak-pa', '/api/laporan-pa'] as $path) {
            $response = $this->getJson($path)->assertOk();
            $this->assertStringNotContainsString('PRIVATE-MENTOR', $response->getContent());
            $this->assertStringNotContainsString('private@example.test', $response->getContent());
        }
    }

    public function test_historical_location_survives_profile_changes_and_postal_reference_replacement(): void
    {
        $region = Wilayah::factory()->create();
        $actor = $this->login(null, 'super_admin');
        $header = "kode_pos,kelurahan_desa,kecamatan,kota_kabupaten,provinsi\n";
        foreach (['Kota Lama', 'Kota Baru'] as $city) {
            $this->postJson('/api/postal/imports', ['file' => UploadedFile::fake()->createWithContent('postal.csv', $header."12345,Desa,Kecamatan,$city,Provinsi\n")])->assertCreated();
            $location = DB::table('postal_locations')->where('kota_kabupaten', $city)->first();
            if ($city === 'Kota Lama') {
                $person = $this->person($region);
                $person->update(['kode_pos' => '12345', 'postal_location_id' => $location->id]);
                $session = app(IgniteService::class)->open('2026-01-04');
                app(IgniteService::class)->mark($session, $person, true, 0, $actor);
            } else {
                $person->update(['postal_location_id' => $location->id]);
            }
        }
        $this->getJson('/api/postal?kode_pos=12345')->assertJsonCount(1, 'data')->assertJsonPath('data.0.kota_kabupaten', 'Kota Baru');
        $service = app(IgniteService::class);
        $service->complete($session, $region->id, $service->submission($session->id, $region->id)->revision, $actor);
        $this->getJson('/api/ignite/analytics?start=2026-01-01&end=2026-01-31')->assertJsonPath('data.domicile.0.label', 'Kota Lama');
        $this->deleteJson('/api/jemaat/'.$person->id)->assertNoContent();
        $this->getJson('/api/jemaat/'.$person->id)->assertOk()->assertJsonCount(1, 'attendance');
        $this->putJson('/api/ignite/sessions/'.$session->id.'/attendance', ['jemaat_id' => $person->id, 'version' => 1, 'hadir' => false])->assertOk();
    }

    public function test_nested_historical_participants_do_not_expose_foreign_person_ids(): void
    {
        $a = Wilayah::factory()->create();
        $b = Wilayah::factory()->create();
        $mentor = Pembimbing::factory()->create(['wilayah_id' => $b->id, 'nama' => 'Hidden Mentor']);
        $child = AnakPa::factory()->create(['wilayah_id' => $b->id, 'nama' => 'Hidden Child']);
        $report = \App\Models\LaporanPa::factory()->create(['wilayah_id' => $a->id, 'pembimbing_id' => $mentor->id, 'anak_pa_id' => $child->id]);
        $this->login($a);
        $r = $this->getJson('/api/laporan-pa/'.$report->id)->assertOk()->assertJsonPath('data.pembimbing_id', null)->assertJsonPath('data.anak_pa_id', null)->assertJsonCount(0, 'data.anak_pa_ids');
        $this->assertStringNotContainsString('Hidden', $r->getContent());
        $this->assertDatabaseHas('laporan_pa', ['id' => $report->id, 'anak_pa_id' => $child->id]);
    }
}
