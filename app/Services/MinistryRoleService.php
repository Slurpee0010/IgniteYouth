<?php

namespace App\Services;

use App\Models\AnakPa;
use App\Models\Jemaat;
use App\Models\Pembimbing;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

abstract class MinistryRoleService
{
    protected string $model;

    public function __construct(private readonly MinistryService $ministry, private readonly AuditLogService $audit) {}

    public function create(array $data, ?User $actor = null): Model
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->ministry->lock();
            $person = Jemaat::findOrFail($data['jemaat_id']);
            $record = $this->ministry->ensureRole($this->model, $person);

            return $this->save($record, $data, $actor);
        });
    }

    public function update(Model $record, array $data, ?User $actor = null): Model
    {
        if ($record->active_identity !== 1) {
            $this->ministry->invalid('jemaat_id', 'Peran historis tidak dapat diubah. Gunakan peran aktif jemaat.');
        }
        if ((int) $record->jemaat_id !== (int) $data['jemaat_id']) {
            $this->ministry->invalid('jemaat_id', 'Identitas tidak dapat diganti. Pilih peran jemaat yang sesuai.');
        }

        return DB::transaction(function () use ($record, $data, $actor) {
            $this->ministry->lock();
            $record = $this->model::findOrFail($record->id);

            return $this->save($record, $data, $actor);
        });
    }

    private function save(Model $record, array $data, ?User $actor): Model
    {
        $person = Jemaat::findOrFail($record->jemaat_id);
        $old = $record->toArray();
        $record->fill(['buku_id' => ($data['buku_id'] ?? null) === 'lainnya' ? null : ($data['buku_id'] ?? null), 'buku_lainnya' => ($data['buku_id'] ?? null) === 'lainnya' ? ($data['buku_lainnya'] ?? null) : null])->save();
        if (array_key_exists('mentor_id', $data)) {
            $this->ministry->mentor($person, $data['mentor_id'] ? (int) $data['mentor_id'] : null, $actor);
        }
        if (array_key_exists('blesscomn_id', $data)) {
            $this->ministry->membership($person, $data['blesscomn_id'] ? (int) $data['blesscomn_id'] : null, $person->membership?->peran ?? 'anggota', $actor);
        }
        $this->audit->record($actor, $this->model === AnakPa::class ? 'anak_pa' : 'pembimbing', 'saved', $record, $old, $record->fresh()->toArray());

        return $this->fresh($record);
    }

    public function delete(Model $record, ?User $actor = null): void
    {
        DB::transaction(function () use ($record, $actor) {
            $this->ministry->lock();
            $record = $this->model::findOrFail($record->id);
            if ($record instanceof Pembimbing && $record->jemaat?->disciples()->exists()) {
                $this->ministry->invalid('pembimbing', 'Pindahkan Anak PA yang masih dibimbing sebelum menonaktifkan pembimbing.');
            }
            if ($record instanceof AnakPa && $record->jemaat) {
                $this->ministry->mentor($record->jemaat, null, $actor);
            }
            $record->forceFill(['deleted_by' => $actor?->id])->save();
            $record->delete();
            $this->audit->record($actor, 'pemuridan', 'deleted', $record, $record->toArray());
        });
    }

    public function restore(Model $record, ?User $actor = null): Model
    {
        return DB::transaction(function () use ($record, $actor) {
            $this->ministry->lock();
            $record = $this->model::withTrashed()->findOrFail($record->id);
            if ($record->jemaat_id) {
                $person = Jemaat::findOrFail($record->jemaat_id);
                $other = $this->model::withTrashed()->where('jemaat_id', $person->id)->where('active_identity', 1)->whereKeyNot($record->id)->exists();
                if ($other) {
                    $this->ministry->invalid('jemaat_id', 'Jemaat ini sudah memiliki peran aktif. Riwayat lama tetap disimpan.');
                }
                $record->active_identity = 1;
            }
            $record->restore();
            $record->forceFill(['deleted_by' => null])->save();
            $this->audit->record($actor, 'pemuridan', 'restored', $record);

            return $this->fresh($record);
        });
    }

    private function fresh(Model $record): Model
    {
        $relations = ['jemaat.membership', 'jemaat.mentorship.mentor', 'wilayah', 'blesscomn', 'buku'];

        return $record->fresh(array_merge($relations, $record instanceof Pembimbing ? ['parent', 'anakPa'] : ['pembimbing']));
    }
}
