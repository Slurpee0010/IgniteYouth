<?php

namespace App\Console\Commands;

use App\Models\Jemaat;
use App\Models\User;
use App\Services\MinistryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MigrateJemaat extends Command
{
    protected $signature = 'jemaat:migrate {--inventory= : Write inventory and editable mapping JSON} {--mapping= : Reviewed JSON mapping} {--apply : Commit the migration (otherwise roll back a dry run)} {--approved-by= : Superadmin user ID} {--backup= : Verified backup file path}';

    protected $description = 'Inventory or backfill shared identities without changing legacy IDs or report participant links';

    public function handle(): int
    {
        try {
            $sources = $this->sources();
            if ($file = $this->option('inventory')) {
                $identities = [];
                $matches = [];
                foreach ($sources as $key => $s) {
                    $identities[] = ['key' => $key, 'sources' => [$key], 'profile' => array_intersect_key($s, array_flip(['nama', 'email', 'nomor_wa', 'wilayah_id'])), 'blesscomn_id' => $s['blesscomn_id'], 'blesscomn_role' => $s['peran'] ?? 'anggota', 'mentor_key' => $s['mentor_key'] ?? null, 'current_pembimbing_id' => str_starts_with($key, 'data_pembimbing:') && ! $s['deleted_at'] ? $s['id'] : null, 'current_anak_pa_id' => str_starts_with($key, 'data_anak_pa:') && ! $s['deleted_at'] ? $s['id'] : null];
                    foreach ($sources as $other => $candidate) {
                        if (strcmp($key, $other) >= 0) {
                            continue;
                        }
                        $reasons = [];
                        if (Jemaat::normalizeName($s['nama']) === Jemaat::normalizeName($candidate['nama'])) {
                            $reasons[] = 'nama';
                        }
                        if (($phone = Jemaat::normalizePhone($s['nomor_wa'] ?? null)) && $phone === Jemaat::normalizePhone($candidate['nomor_wa'] ?? null)) {
                            $reasons[] = 'nomor_wa';
                        }
                        if (! empty($s['email']) && strtolower($s['email']) === strtolower($candidate['email'] ?? '')) {
                            $reasons[] = 'email';
                        }
                        if ($reasons) {
                            $matches[] = ['sources' => [$key, $other], 'reasons' => $reasons];
                        }
                    }
                }
                file_put_contents($file, json_encode(['version' => 1, 'reviewed' => false, 'possible_matches' => $matches, 'identities' => $identities], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                $this->info(count($sources).' source references inventoried. No identities combined. Review relationships and every proposed match.');

                return self::SUCCESS;
            }
            $file = $this->option('mapping');
            if (! $file || ! is_file($file)) {
                throw new RuntimeException('Provide --inventory=path or --mapping=path.');
            }
            $mapping = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            if (($mapping['version'] ?? null) !== 1) {
                throw new RuntimeException('Unsupported mapping version.');
            }
            $checksum = hash_file('sha256', $file);
            if (DB::table('jemaat_migration_runs')->where('checksum', $checksum)->exists()) {
                $this->info('This mapping has already been applied. No changes.');

                return self::SUCCESS;
            }
            if (DB::table('jemaat_migration_runs')->exists()) {
                throw new RuntimeException('A different mapping was already applied. Use the original mapping for an idempotent rerun; further reconciliation requires a separate review.');
            }
            $actor = User::find($this->option('approved-by'));
            if ($this->option('apply') && (! ($mapping['reviewed'] ?? false) || ! $actor?->isSuperAdmin() || ! is_file($this->option('backup') ?? '') || ! filesize($this->option('backup')))) {
                throw new RuntimeException('Apply requires reviewed=true, --approved-by=<superadmin>, and a nonempty --backup file.');
            }
            $identities = $mapping['identities'] ?? [];
            $seen = [];
            $keys = [];
            foreach ($identities as $identity) {
                if (isset($keys[$identity['key']])) {
                    throw new RuntimeException('Duplicate identity key.');
                }
                $keys[$identity['key']] = true;
                if (empty($identity['profile']['nama']) || empty($identity['profile']['wilayah_id'])) {
                    throw new RuntimeException('Each identity needs a name and wilayah.');
                }
                foreach ($identity['sources'] as $source) {
                    if (! isset($sources[$source]) || isset($seen[$source])) {
                        throw new RuntimeException('Unknown or repeated source: '.$source);
                    }
                    $seen[$source] = true;
                }
            }
            if (array_diff_key($sources, $seen)) {
                throw new RuntimeException('Mapping must include every source, including soft-deleted records and named leaders.');
            }
            $before = $this->fingerprint();
            DB::beginTransaction();
            app(MinistryService::class)->lock();
            $people = [];
            foreach ($identities as $identity) {
                $ids = collect($identity['sources'])->map(function ($source) {
                    [$table, $id] = explode(':', $source);

                    return DB::table('jemaat_legacy_links')->where('source', $table)->where('source_id', $id)->value('jemaat_id');
                })->filter()->unique();
                if ($ids->count() > 1) {
                    throw new RuntimeException('Previously mapped identities cannot be merged by this command.');
                }
                $person = $ids->count() ? Jemaat::withTrashed()->findOrFail($ids->first()) : Jemaat::create($identity['profile']);
                $people[$identity['key']] = $person;
                foreach ($identity['sources'] as $source) {
                    [$table, $id] = explode(':', $source);
                    if (DB::table('jemaat_legacy_links')->where('source', $table)->where('source_id', $id)->exists()) {
                        continue;
                    }
                    DB::table('jemaat_legacy_links')->insert(['source' => $table, 'source_id' => $id, 'jemaat_id' => $person->id, 'snapshot' => json_encode($sources[$source]), 'created_at' => now(), 'updated_at' => now()]);
                    if (in_array($table, ['data_pembimbing', 'data_anak_pa'])) {
                        $currentId = $identity[$table === 'data_pembimbing' ? 'current_pembimbing_id' : 'current_anak_pa_id'] ?? null;
                        DB::table($table)->where('id', $id)->update(['jemaat_id' => $person->id, 'active_identity' => $currentId === (int) $id ? 1 : null]);
                    }
                }
                foreach (['current_pembimbing_id' => 'data_pembimbing', 'current_anak_pa_id' => 'data_anak_pa'] as $field => $table) {
                    if (! empty($identity[$field]) && ! in_array($table.':'.$identity[$field], $identity['sources'])) {
                        throw new RuntimeException('Current role must belong to the identity sources.');
                    }
                    if (! empty($identity[$field]) && DB::table($table)->where('id', $identity[$field])->whereNotNull('deleted_at')->exists()) {
                        throw new RuntimeException('An archived role cannot be selected as current.');
                    }
                }
            }
            foreach ($identities as $identity) {
                $person = $people[$identity['key']];
                $group = $identity['blesscomn_id'] ?? null;
                if ($group && DB::table('blesscomns')->where('id', $group)->whereNotNull('deleted_at')->exists()) {
                    throw new RuntimeException('Choose an active Blesscomn or null; archived links remain in source snapshots.');
                }
                app(MinistryService::class)->membership($person, $group, $identity['blesscomn_role'] ?? 'anggota', $actor);
                $mentor = $identity['mentor_key'] ?? null;
                if ($mentor && ! isset($people[$mentor])) {
                    throw new RuntimeException('Unknown mentor key: '.$mentor);
                }
                app(MinistryService::class)->mentor($person, $mentor ? $people[$mentor]->id : null, $actor);
            }
            if ($before !== $this->fingerprint($before)) {
                throw new RuntimeException('History reconciliation failed.');
            }
            $report = ['sources' => count($sources), 'identities' => count($people), 'history' => $before, 'mapping' => collect($people)->map(fn ($p) => $p->id)->all()];
            if ($this->option('apply')) {
                DB::table('jemaat_migration_runs')->insert(['checksum' => $checksum, 'approved_by' => $actor->id, 'backup_checksum' => hash_file('sha256', $this->option('backup')), 'report' => json_encode($report), 'created_at' => now()]);
                DB::commit();
            } else {
                DB::rollBack();
            }
            $this->line(json_encode($report, JSON_PRETTY_PRINT));
            $this->info($this->option('apply') ? 'Applied. Original IDs and all report participant links reconciled.' : 'Dry run completed and rolled back. No records changed.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            if (DB::transactionLevel()) {
                DB::rollBack();
            }
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function sources(): array
    {
        $sources = [];
        foreach (['data_pembimbing', 'data_anak_pa'] as $table) {
            foreach (DB::table($table)->orderBy('id')->get() as $row) {
                $value = (array) $row;
                $mentor = $value[$table === 'data_pembimbing' ? 'parent_pembimbing_id' : 'pembimbing_id'] ?? null;
                $value['mentor_key'] = $mentor ? 'data_pembimbing:'.$mentor : null;
                $sources[$table.':'.$row->id] = $value;
            }
        }
        foreach (DB::table('blesscomns')->orderBy('id')->get() as $row) {
            foreach (['ketua_blesscomn' => 'ketua', 'assistent_blesscomn' => 'asisten'] as $field => $role) {
                if (! trim($row->$field ?? '')) {
                    continue;
                }
                $sources[$field.':'.$row->id] = ['id' => $row->id, 'nama' => $row->$field, 'wilayah_id' => $row->wilayah_id, 'blesscomn_id' => $row->deleted_at ? null : $row->id, 'peran' => $role, 'deleted_at' => $row->deleted_at];
            }
        }

        return $sources;
    }

    private function fingerprint(?array $original = null): array
    {
        $result = [];
        foreach (['laporan_pa', 'laporan_pa_anak_pa', 'data_buku'] as $table) {
            $rows = DB::table($table)->orderBy('id')->get();
            $result[$table] = ['count' => $rows->count(), 'sha256' => hash('sha256', $rows->toJson())];
        }
        foreach (['data_pembimbing', 'data_anak_pa'] as $table) {
            $query = DB::table($table)->orderBy('id');
            if ($original) {
                $query->whereIn('id', array_column(json_decode($original[$table], true), 'id'));
            }
            $result[$table] = $query->get(['id', 'nama', 'email', 'nomor_wa', 'buku_id', 'buku_lainnya', 'deleted_at'])->toJson();
        }

        return $result;
    }
}
