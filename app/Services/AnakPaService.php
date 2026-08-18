<?php

namespace App\Services;

use App\Models\AnakPa;
use App\Models\User;

class AnakPaService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function create(array $data, ?User $actor = null): AnakPa
    {
        $anakPa = AnakPa::query()->create($this->buildPayload($data));
        $fresh = $this->fresh($anakPa);

        $this->auditLogService->record(
            $actor,
            'anak_pa',
            'created',
            $fresh,
            [],
            $this->auditPayload($fresh),
            [],
            "Anak PA {$fresh->nama} dibuat.",
        );

        return $fresh;
    }

    public function update(AnakPa $anakPa, array $data, ?User $actor = null): AnakPa
    {
        $oldValues = $this->auditPayload($this->fresh($anakPa));

        $anakPa->fill($this->buildPayload($data));
        $anakPa->save();

        $fresh = $this->fresh($anakPa);

        $this->auditLogService->record(
            $actor,
            'anak_pa',
            'updated',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            "Anak PA {$fresh->nama} diperbarui.",
        );

        return $fresh;
    }

    public function delete(AnakPa $anakPa, ?User $actor = null): void
    {
        $oldValues = $this->auditPayload($this->fresh($anakPa));

        $anakPa->forceFill(['deleted_by' => $actor?->id])->saveQuietly();
        $anakPa->delete();

        $fresh = $this->freshWithTrashed($anakPa);

        $this->auditLogService->record(
            $actor,
            'anak_pa',
            'deleted',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            "Anak PA {$fresh->nama} dihapus.",
        );
    }

    public function restore(AnakPa $anakPa, ?User $actor = null): AnakPa
    {
        $oldValues = $this->auditPayload($this->freshWithTrashed($anakPa));

        $anakPa->restore();
        $anakPa->forceFill(['deleted_by' => null])->saveQuietly();

        $fresh = $this->fresh($anakPa);

        $this->auditLogService->record(
            $actor,
            'anak_pa',
            'restored',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            "Anak PA {$fresh->nama} dipulihkan.",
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
            'pembimbing_id' => $data['pembimbing_id'] ?? null,
            'buku_id' => $customBook ? null : ($data['buku_id'] ?? null),
            'buku_lainnya' => $customBook ? ($data['buku_lainnya'] ?? null) : null,
        ];
    }

    private function fresh(AnakPa $anakPa): AnakPa
    {
        return AnakPa::query()
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn',
                'pembimbing:id,nama',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ])
            ->findOrFail($anakPa->id);
    }

    private function freshWithTrashed(AnakPa $anakPa): AnakPa
    {
        return AnakPa::withTrashed()
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn',
                'pembimbing:id,nama',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ])
            ->findOrFail($anakPa->id);
    }

    private function auditPayload(AnakPa $anakPa): array
    {
        return [
            'id' => $anakPa->id,
            'nama' => $anakPa->nama,
            'email' => $anakPa->email,
            'nomor_wa' => $anakPa->nomor_wa,
            'wilayah_id' => $anakPa->wilayah_id,
            'blesscomn_id' => $anakPa->blesscomn_id,
            'pembimbing_id' => $anakPa->pembimbing_id,
            'buku_id' => $anakPa->buku_id,
            'buku_lainnya' => $anakPa->buku_lainnya,
            'deleted_by' => $anakPa->deleted_by,
            'deleted_at' => optional($anakPa->deleted_at)->toDateTimeString(),
        ];
    }
}
