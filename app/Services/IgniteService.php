<?php

namespace App\Services;

use App\Models\IgniteAttendance;
use App\Models\IgniteSession;
use App\Models\Jemaat;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;

class IgniteService
{
    public function open(string $date, ?int $region = null): IgniteSession
    {
        return DB::transaction(function () use ($date, $region) {
            app(MinistryService::class)->lock();
            $session = IgniteSession::firstOrCreate(['tanggal' => $date]);
            if ($session->wasRecentlyCreated) {
                foreach (Wilayah::pluck('id') as $wilayah) {
                    $this->submission($session->id, $wilayah);
                }
            } elseif ($region) {
                $this->submission($session->id, $region);
            }

            return $session;
        });
    }

    public function submission(int $session, int $region): object
    {
        DB::table('ignite_submissions')->insertOrIgnore(['ignite_session_id' => $session, 'wilayah_id' => $region, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('ignite_submissions')->where('ignite_session_id', $session)->where('wilayah_id', $region)->first();
    }

    public function reopen(int $session, int $region): void
    {
        $this->submission($session, $region);
        DB::table('ignite_submissions')->where('ignite_session_id', $session)->where('wilayah_id', $region)->update(['completed_at' => null, 'completed_by' => null, 'revision' => DB::raw('revision + 1'), 'updated_at' => now()]);
    }

    public function mark(IgniteSession $session, Jemaat $person, bool $present, int $version, User $actor): IgniteAttendance
    {
        return DB::transaction(function () use ($session, $person, $present, $version, $actor) {
            app(MinistryService::class)->lock();
            $person = Jemaat::withTrashed()->findOrFail($person->id); // recheck ownership after acquiring the lock
            $row = IgniteAttendance::where('ignite_session_id', $session->id)->where('jemaat_id', $person->id)->lockForUpdate()->first();
            abort_if($person->trashed() && ! $row, 422, 'Pulihkan jemaat sebelum menambahkan kehadiran baru.');
            if ($row && $row->hadir === $present) {
                return $row;
            } // safe retry after an uncertain response
            abort_if(($row?->version ?? 0) !== $version, 409, 'Data berubah oleh petugas lain. Muat ulang sebelum mencoba kembali.');
            $before = $row?->toArray() ?? [];
            if (! $row) {
                $row = new IgniteAttendance(['ignite_session_id' => $session->id, 'jemaat_id' => $person->id, 'wilayah_id' => $person->wilayah_id, 'postal_location_id' => $person->postal_location_id, 'kode_pos' => $person->kode_pos]);
            }
            $row->fill(['hadir' => $present, 'version' => $version + 1, 'updated_by' => $actor->id])->save();
            $this->reopen($session->id, $person->wilayah_id);
            if ($person->wilayah_id !== $row->wilayah_id) {
                $this->reopen($session->id, $row->wilayah_id);
            }
            app(AuditLogService::class)->record($actor, 'ignite', 'attendance_changed', $row, $before, $row->toArray());

            return $row;
        });
    }

    public function markPending(IgniteSession $session, PendingRegistration $pending, bool $present, int $version, User $actor): object
    {
        return DB::transaction(function () use ($session, $pending, $present, $version, $actor) {
            app(MinistryService::class)->lock();
            $pending = PendingRegistration::findOrFail($pending->id);
            abort_unless($pending->status === 'pending', 409, 'Pendaftaran sudah diverifikasi. Muat ulang daftar.');
            $q = DB::table('ignite_pending_attendances')->where('ignite_session_id', $session->id)->where('pending_registration_id', $pending->id);
            $row = $q->first();
            if ($row && (bool) $row->hadir === $present) {
                return $row;
            }
            abort_if(($row?->version ?? 0) !== $version, 409, 'Data berubah. Muat ulang daftar.');
            $values = ['hadir' => $present, 'version' => $version + 1, 'updated_at' => now()];
            if ($row) {
                $q->update($values);
            } else {
                DB::table('ignite_pending_attendances')->insert($values + ['ignite_session_id' => $session->id, 'pending_registration_id' => $pending->id, 'created_at' => now()]);
            }
            $this->reopen($session->id, $pending->wilayah_id);
            app(AuditLogService::class)->record($actor, 'ignite', 'pending_attendance_changed', $pending, (array) $row, $values, ['session_id' => $session->id]);

            return $q->first();
        });
    }

    public function complete(IgniteSession $session, int $region, int $revision, User $actor): object
    {
        return DB::transaction(function () use ($session, $region, $revision, $actor) {
            app(MinistryService::class)->lock();
            $row = $this->submission($session->id, $region);
            abort_if($row->revision !== $revision, 409, 'Daftar kehadiran berubah. Periksa ulang sebelum menyelesaikan pencatatan.');
            DB::table('ignite_submissions')->where('id', $row->id)->update(['completed_at' => now(), 'completed_by' => $actor->id, 'updated_at' => now()]);
            app(AuditLogService::class)->record($actor, 'ignite', 'region_completed', $session, [], ['wilayah_id' => $region, 'revision' => $revision]);

            return DB::table('ignite_submissions')->find($row->id);
        });
    }

    public function resolve(PendingRegistration $pending, ?int $personId, User $actor): Jemaat
    {
        abort_unless($actor->isSuperAdmin(), 403);

        return DB::transaction(function () use ($pending, $personId, $actor) {
            app(MinistryService::class)->lock();
            $pending->refresh();
            if ($pending->status === 'resolved') {
                return Jemaat::withTrashed()->findOrFail($pending->resolved_jemaat_id);
            }
            $person = $personId ? Jemaat::findOrFail($personId) : Jemaat::create(collect($pending->profile)->except('confirm_distinct')->all() + ['created_by' => $actor->id]);
            foreach (DB::table('ignite_pending_attendances')->where('pending_registration_id', $pending->id)->get() as $intake) {
                $attendance = IgniteAttendance::where('ignite_session_id', $intake->ignite_session_id)->where('jemaat_id', $person->id)->first();
                $before = $attendance?->toArray() ?? [];
                if (! $attendance) {
                    $attendance = new IgniteAttendance(['ignite_session_id' => $intake->ignite_session_id, 'jemaat_id' => $person->id, 'wilayah_id' => $pending->wilayah_id, 'kode_pos' => $pending->profile['kode_pos'] ?? null, 'postal_location_id' => $pending->profile['postal_location_id'] ?? null, 'hadir' => false, 'version' => 0]);
                }
                $attendance->fill(['hadir' => $attendance->hadir || (bool) $intake->hadir, 'version' => $attendance->version + 1, 'updated_by' => $actor->id])->save();
                $this->reopen($intake->ignite_session_id, $pending->wilayah_id);
                $this->reopen($intake->ignite_session_id, $attendance->wilayah_id);
                app(AuditLogService::class)->record($actor, 'ignite', 'pending_consolidated', $attendance, $before, $attendance->toArray(), ['pending_id' => $pending->id, 'intake_attendance' => (array) $intake]);
            }
            $pending->update(['status' => 'resolved', 'resolved_jemaat_id' => $person->id]);
            app(AuditLogService::class)->record($actor, 'jemaat', 'pending_resolved', $pending, [], ['jemaat_id' => $person->id, 'wilayah_id' => $person->wilayah_id]);

            return $person;
        });
    }
}
