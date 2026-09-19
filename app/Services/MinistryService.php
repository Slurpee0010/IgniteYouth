<?php

namespace App\Services;

use App\Models\AnakPa;
use App\Models\Blesscomn;
use App\Models\BlesscomnMembership;
use App\Models\Jemaat;
use App\Models\PaRelationship;
use App\Models\Pembimbing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MinistryService
{
    public function lock(): void
    {
        // Serialize identity and graph changes, including concurrent role creation and transfers.
        DB::table('identity_locks')->where('id', 1)->lockForUpdate()->first();
    }

    public function membership(Jemaat $person, ?int $groupId, string $role = 'anggota', ?User $actor = null): void
    {
        DB::transaction(function () use ($person, $groupId, $role, $actor) {
            $this->lock();
            $person = Jemaat::findOrFail($person->id);
            $group = $groupId ? Blesscomn::findOrFail($groupId) : null;
            if ($group && (int) $group->wilayah_id !== (int) $person->wilayah_id) {
                $this->invalid('blesscomn_id', 'Blesscomn harus berada di wilayah jemaat.');
            }
            $current = BlesscomnMembership::where('jemaat_id', $person->id)->where('active', 1)->first();
            if ($current && $current->blesscomn_id === $groupId && $current->peran === $role) {
                return;
            }
            if ($group && $role !== 'anggota' && BlesscomnMembership::where('blesscomn_id', $groupId)->where('peran', $role)->where('active', 1)->where('jemaat_id', '!=', $person->id)->exists()) {
                $this->invalid('peran', 'Peran kepemimpinan ini sudah digunakan. Akhiri penugasan sebelumnya dahulu.');
            }
            $before = $current?->toArray() ?? [];
            $current?->update(['active' => null, 'ended_at' => now()]);
            if ($group) {
                BlesscomnMembership::create(['jemaat_id' => $person->id, 'blesscomn_id' => $groupId, 'peran' => $role, 'active' => 1, 'started_at' => now()]);
            }
            foreach (['data_anak_pa', 'data_pembimbing'] as $table) {
                DB::table($table)->where('jemaat_id', $person->id)->update(['blesscomn_id' => $groupId]);
            }
            app(AuditLogService::class)->record($actor, 'membership', 'changed', $person, $before, ['blesscomn_id' => $groupId, 'peran' => $role]);
        });
    }

    public function mentor(Jemaat $person, ?int $mentorId, ?User $actor = null): void
    {
        DB::transaction(function () use ($person, $mentorId, $actor) {
            $this->lock();
            $person = Jemaat::findOrFail($person->id);
            $mentor = $mentorId ? Jemaat::findOrFail($mentorId) : null;
            if ($mentor && (int) $person->wilayah_id !== (int) $mentor->wilayah_id) {
                $this->invalid('mentor_id', 'Pembimbing harus berada di wilayah yang sama.');
            }
            $visited = [$person->id];
            $cursor = $mentorId;
            while ($cursor) {
                if (in_array($cursor, $visited, true)) {
                    $this->invalid('mentor_id', 'Relasi pembimbing tidak boleh membentuk siklus.');
                }
                $visited[] = $cursor;
                $cursor = PaRelationship::where('jemaat_id', $cursor)->where('active', 1)->value('mentor_id');
            }
            $current = PaRelationship::where('jemaat_id', $person->id)->where('active', 1)->first();
            if ($current && $current->mentor_id === $mentorId) {
                return;
            }
            $old = $current?->toArray() ?? [];
            $current?->update(['active' => null, 'ended_at' => now()]);
            if ($mentor) {
                $mentorRole = $this->ensureRole(Pembimbing::class, $mentor);
                PaRelationship::create(['jemaat_id' => $person->id, 'mentor_id' => $mentorId, 'active' => 1, 'started_at' => now()]);
            }
            DB::table('data_anak_pa')->where('jemaat_id', $person->id)->update(['pembimbing_id' => isset($mentorRole) ? $mentorRole->id : null]);
            DB::table('data_pembimbing')->where('jemaat_id', $person->id)->update(['parent_pembimbing_id' => isset($mentorRole) ? $mentorRole->id : null]);
            app(AuditLogService::class)->record($actor, 'pemuridan', 'mentor_changed', $person, $old, ['mentor_id' => $mentorId]);
        });
    }

    public function ensureRole(string $class, Jemaat $person)
    {
        $existing = $class::withTrashed()->where('jemaat_id', $person->id)->where('active_identity', 1)->first();
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }

return $existing;
        }
        $mentorPerson = PaRelationship::where('jemaat_id', $person->id)->where('active', 1)->value('mentor_id');
        $mentorRole = $mentorPerson ? Pembimbing::where('jemaat_id', $mentorPerson)->where('active_identity', 1)->first() : null;

        return $class::create([
            'jemaat_id' => $person->id, 'active_identity' => 1,
            // These fields are immutable legacy snapshots; application reads use the Jemaat relation.
            'nama' => $person->nama, 'email' => $person->email, 'nomor_wa' => $person->nomor_wa,
            'wilayah_id' => $person->wilayah_id, 'blesscomn_id' => $person->membership?->blesscomn_id,
            $class === AnakPa::class ? 'pembimbing_id' : 'parent_pembimbing_id' => $mentorRole?->id,
        ]);
    }

    public function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
