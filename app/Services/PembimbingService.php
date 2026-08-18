<?php

namespace App\Services;

use App\Models\AnakPa;
use App\Models\Pembimbing;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PembimbingService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function create(array $data, ?User $actor = null): Pembimbing
    {
        return DB::transaction(function () use ($data, $actor) {
            $pembimbing = Pembimbing::query()->create($this->buildPayload($data));
            $this->syncAnakPa($pembimbing, $data['anak_pa_ids'] ?? []);

            $fresh = $this->fresh($pembimbing);

            $this->auditLogService->record(
                $actor,
                'pembimbing',
                'created',
                $fresh,
                [],
                $this->auditPayload($fresh),
                [],
                "Pembimbing {$fresh->nama} dibuat.",
            );

            return $fresh;
        });
    }

    public function update(Pembimbing $pembimbing, array $data, ?User $actor = null): Pembimbing
    {
        return DB::transaction(function () use ($pembimbing, $data, $actor) {
            $oldValues = $this->auditPayload($this->fresh($pembimbing));

            $pembimbing->fill($this->buildPayload($data));
            $pembimbing->save();

            if (array_key_exists('anak_pa_ids', $data)) {
                $this->syncAnakPa($pembimbing, $data['anak_pa_ids'] ?? []);
            }

            $fresh = $this->fresh($pembimbing);

            $this->auditLogService->record(
                $actor,
                'pembimbing',
                'updated',
                $fresh,
                $oldValues,
                $this->auditPayload($fresh),
                [],
                "Pembimbing {$fresh->nama} diperbarui.",
            );

            return $fresh;
        });
    }

    public function delete(Pembimbing $pembimbing, ?User $actor = null): void
    {
        $oldValues = $this->auditPayload($this->fresh($pembimbing));

        $pembimbing->forceFill(['deleted_by' => $actor?->id])->saveQuietly();
        $pembimbing->delete();

        $fresh = $this->freshWithTrashed($pembimbing);

        $this->auditLogService->record(
            $actor,
            'pembimbing',
            'deleted',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            "Pembimbing {$fresh->nama} dihapus.",
        );
    }

    public function restore(Pembimbing $pembimbing, ?User $actor = null): Pembimbing
    {
        $oldValues = $this->auditPayload($this->freshWithTrashed($pembimbing));

        $pembimbing->restore();
        $pembimbing->forceFill(['deleted_by' => null])->saveQuietly();

        $fresh = $this->fresh($pembimbing);

        $this->auditLogService->record(
            $actor,
            'pembimbing',
            'restored',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            "Pembimbing {$fresh->nama} dipulihkan.",
        );

        return $fresh;
    }

    private function buildPayload(array $data): array
    {
        $customBook = ($data['buku_id'] ?? null) === 'lainnya';

        return [
            'nama' => $data['nama'],
            'email' => $data['email'] ?? null,
            'nomor_wa' => $data['nomor_wa'] ?? null,
            'wilayah_id' => (int) $data['wilayah_id'],
            'blesscomn_id' => (int) $data['blesscomn_id'],
            'parent_pembimbing_id' => $data['parent_pembimbing_id'] ?? null,
            'buku_id' => $customBook ? null : ($data['buku_id'] ?? null),
            'buku_lainnya' => $customBook ? ($data['buku_lainnya'] ?? null) : null,
        ];
    }

    private function syncAnakPa(Pembimbing $pembimbing, array $anakPaIds): void
    {
        $ids = collect($anakPaIds)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        AnakPa::query()
            ->where('pembimbing_id', $pembimbing->id)
            ->when($ids !== [], fn ($query) => $query->whereNotIn('id', $ids))
            ->update([
                'pembimbing_id' => null,
                'updated_at' => now(),
            ]);

        if ($ids !== []) {
            AnakPa::query()
                ->whereIn('id', $ids)
                ->update([
                    'pembimbing_id' => $pembimbing->id,
                    'updated_at' => now(),
                ]);
        }
    }

    private function fresh(Pembimbing $pembimbing): Pembimbing
    {
        return Pembimbing::query()
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn,wilayah_blesscomn',
                'parent:id,nama',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'anakPa:id,nama,wilayah_id,pembimbing_id',
                'deletedByUser:id,name',
            ])
            ->withCount('anakPa')
            ->findOrFail($pembimbing->id);
    }

    private function freshWithTrashed(Pembimbing $pembimbing): Pembimbing
    {
        return Pembimbing::withTrashed()
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn,wilayah_blesscomn',
                'parent:id,nama',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'anakPa:id,nama,wilayah_id,pembimbing_id',
                'deletedByUser:id,name',
            ])
            ->withCount('anakPa')
            ->findOrFail($pembimbing->id);
    }

    private function auditPayload(Pembimbing $pembimbing): array
    {
        return [
            'id' => $pembimbing->id,
            'nama' => $pembimbing->nama,
            'email' => $pembimbing->email,
            'nomor_wa' => $pembimbing->nomor_wa,
            'wilayah_id' => $pembimbing->wilayah_id,
            'blesscomn_id' => $pembimbing->blesscomn_id,
            'parent_pembimbing_id' => $pembimbing->parent_pembimbing_id,
            'buku_id' => $pembimbing->buku_id,
            'buku_lainnya' => $pembimbing->buku_lainnya,
            'anak_pa_ids' => $pembimbing->anakPa->pluck('id')->values()->all(),
            'deleted_by' => $pembimbing->deleted_by,
            'deleted_at' => optional($pembimbing->deleted_at)->toDateTimeString(),
        ];
    }
}
