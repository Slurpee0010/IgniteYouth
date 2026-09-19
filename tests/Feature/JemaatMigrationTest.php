<?php

namespace Tests\Feature;

use App\Models\AnakPa;
use App\Models\Blesscomn;
use App\Models\Buku;
use App\Models\LaporanPa;
use App\Models\Pembimbing;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JemaatMigrationTest extends TestCase
{
    use RefreshDatabase;

    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        } parent::tearDown();
    }

    private function file(): string
    {
        $file = tempnam(sys_get_temp_dir(), 'ignite-migration-');
        $this->files[] = $file;

        return $file;
    }

    public function test_reviewed_backfill_preserves_every_source_report_and_participant_and_can_rerun(): void
    {
        $region = Wilayah::factory()->create();
        $group = Blesscomn::factory()->create(['wilayah_id' => $region->id, 'ketua_blesscomn' => '', 'assistent_blesscomn' => null]);
        $book = Buku::factory()->create();
        $mentor = Pembimbing::factory()->create(['nama' => 'Identitas Bersama', 'wilayah_id' => $region->id, 'blesscomn_id' => $group->id]);
        $dual = AnakPa::factory()->create(['nama' => 'Identitas Bersama', 'wilayah_id' => $region->id, 'blesscomn_id' => $group->id, 'pembimbing_id' => null]);
        $child = AnakPa::factory()->create(['wilayah_id' => $region->id, 'blesscomn_id' => $group->id, 'pembimbing_id' => $mentor->id]);
        $archived = AnakPa::factory()->create(['wilayah_id' => $region->id, 'blesscomn_id' => $group->id, 'pembimbing_id' => null]);
        $archived->delete();
        $report = LaporanPa::factory()->create(['wilayah_id' => $region->id, 'pembimbing_id' => $mentor->id, 'anak_pa_id' => $child->id, 'buku_id' => $book->id]);
        $report->anakPas()->sync([$child->id, $archived->id]);
        $report->delete();
        $before = DB::table('laporan_pa_anak_pa')->orderBy('id')->get()->toJson();
        $file = $this->file();
        $this->artisan('jemaat:migrate', ['--inventory' => $file])->assertSuccessful();
        $mapping = json_decode(file_get_contents($file), true);
        $this->assertNotEmpty($mapping['possible_matches']);
        $identities = collect($mapping['identities'])->keyBy('key');
        $parentKey = 'data_pembimbing:'.$mentor->id;
        $dualKey = 'data_anak_pa:'.$dual->id;
        $row = $identities[$parentKey];
        $row['sources'][] = $dualKey;
        $row['current_anak_pa_id'] = $dual->id;
        $identities[$parentKey] = $row;
        $identities->forget($dualKey);
        $mapping['identities'] = $identities->values()->all();
        $mapping['reviewed'] = true;
        file_put_contents($file, json_encode($mapping));
        $this->artisan('jemaat:migrate', ['--mapping' => $file])->assertSuccessful();
        $this->assertDatabaseCount('jemaat', 0); // dry run really rolls back
        $admin = User::factory()->create(['role' => 'super_admin']);
        $backup = $this->file();
        file_put_contents($backup, 'isolated test backup fixture');
        $args = ['--mapping' => $file, '--apply' => true, '--approved-by' => $admin->id, '--backup' => $backup];
        $this->artisan('jemaat:migrate', $args)->assertSuccessful();
        $this->assertDatabaseCount('jemaat', 3);
        $this->assertDatabaseCount('jemaat_legacy_links', 4);
        $mentor->refresh();
        $dual->refresh();
        $this->assertSame($mentor->jemaat_id, $dual->jemaat_id);
        $this->assertSame($before, DB::table('laporan_pa_anak_pa')->orderBy('id')->get()->toJson());
        $this->assertDatabaseHas('laporan_pa', ['id' => $report->id, 'pembimbing_id' => $mentor->id, 'anak_pa_id' => $child->id, 'buku_id' => $book->id]);
        $this->assertSoftDeleted('data_anak_pa', ['id' => $archived->id]);
        $this->assertSoftDeleted('laporan_pa', ['id' => $report->id]);
        $this->artisan('jemaat:migrate', $args)->assertSuccessful();
        $this->assertDatabaseCount('jemaat', 3);
    }

    public function test_unreviewed_or_conflicting_mapping_never_partially_writes(): void
    {
        $region = Wilayah::factory()->create();
        $group = Blesscomn::factory()->create(['wilayah_id' => $region->id, 'ketua_blesscomn' => '', 'assistent_blesscomn' => null]);
        Pembimbing::factory()->create(['wilayah_id' => $region->id, 'blesscomn_id' => $group->id]);
        $file = $this->file();
        $this->artisan('jemaat:migrate', ['--inventory' => $file])->assertSuccessful();
        $this->artisan('jemaat:migrate', ['--mapping' => $file, '--apply' => true])->assertFailed();
        $this->assertDatabaseCount('jemaat', 0);
        $mapping = json_decode(file_get_contents($file), true);
        $mapping['identities'][0]['mentor_key'] = $mapping['identities'][0]['key'];
        file_put_contents($file, json_encode($mapping));
        $this->artisan('jemaat:migrate', ['--mapping' => $file])->assertFailed();
        $this->assertDatabaseCount('jemaat', 0);
        $this->assertDatabaseCount('jemaat_legacy_links', 0);
    }

    public function test_additive_schema_can_roll_back_and_reapply_without_removing_legacy_history(): void
    {
        $group = Blesscomn::factory()->create();
        $person = Pembimbing::factory()->create(['blesscomn_id' => $group->id]);
        $migration = require database_path('migrations/2026_09_19_000001_create_unified_jemaat.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('jemaat'));
        $this->assertDatabaseHas('data_pembimbing', ['id' => $person->id, 'nama' => $person->getRawOriginal('nama')]);
        $migration->up();
        $this->assertTrue(Schema::hasTable('jemaat'));
        $this->assertDatabaseCount('data_pembimbing', 1);
    }
}
