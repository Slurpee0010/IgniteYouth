<?php

namespace App\Services;

use App\Models\LaporanPa;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LaporanPaService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function create(array $data, ?User $actor = null): LaporanPa
    {
        $laporanPa = DB::transaction(function () use ($data) {
            $laporanPa = LaporanPa::query()->create($this->buildPayload($data));
            $laporanPa->anakPas()->sync($this->normalizeAnakPaIds($data));

            return $laporanPa;
        });

        $fresh = $this->fresh($laporanPa);

        $this->auditLogService->record(
            $actor,
            'laporan_pa',
            'created',
            $fresh,
            [],
            $this->auditPayload($fresh),
            [],
            'Laporan pemuridan dibuat.',
        );

        return $fresh;
    }

    public function update(LaporanPa $laporanPa, array $data, ?User $actor = null): LaporanPa
    {
        $oldValues = $this->auditPayload($this->fresh($laporanPa));

        DB::transaction(function () use ($data, $laporanPa) {
            $laporanPa->fill($this->buildPayload($data));
            $laporanPa->save();
            $laporanPa->anakPas()->sync($this->normalizeAnakPaIds($data));
        });

        $fresh = $this->fresh($laporanPa);

        $this->auditLogService->record(
            $actor,
            'laporan_pa',
            'updated',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            'Laporan pemuridan diperbarui.',
        );

        return $fresh;
    }

    public function delete(LaporanPa $laporanPa, ?User $actor = null): void
    {
        $oldValues = $this->auditPayload($this->fresh($laporanPa));

        $laporanPa->forceFill(['deleted_by' => $actor?->id])->saveQuietly();
        $laporanPa->delete();

        $fresh = $this->freshWithTrashed($laporanPa);

        $this->auditLogService->record(
            $actor,
            'laporan_pa',
            'deleted',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            'Laporan pemuridan dihapus.',
        );
    }

    public function restore(LaporanPa $laporanPa, ?User $actor = null): LaporanPa
    {
        $oldValues = $this->auditPayload($this->freshWithTrashed($laporanPa));

        $laporanPa->restore();
        $laporanPa->forceFill(['deleted_by' => null])->saveQuietly();

        $fresh = $this->fresh($laporanPa);

        $this->auditLogService->record(
            $actor,
            'laporan_pa',
            'restored',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            'Laporan pemuridan dipulihkan.',
        );

        return $fresh;
    }

    private function buildPayload(array $data): array
    {
        $anakPaIds = $this->normalizeAnakPaIds($data);

        return [
            'wilayah_id' => (int) $data['wilayah_id'],
            'pembimbing_id' => (int) $data['pembimbing_id'],
            'anak_pa_id' => $anakPaIds[0],
            'buku_id' => (int) $data['buku_id'],
            'bab' => (int) $data['bab'],
            'tanggal_pa' => $data['tanggal_pa'],
        ];
    }

    private function normalizeAnakPaIds(array $data): array
    {
        $ids = $data['anak_pa_ids'] ?? [];

        if (empty($ids) && ! empty($data['anak_pa_id'])) {
            $ids = [$data['anak_pa_id']];
        }

        return collect($ids)
            ->filter(fn (mixed $value) => is_numeric($value))
            ->map(fn (mixed $value) => (int) $value)
            ->unique()
            ->values()
            ->all();
    }

    private function fresh(LaporanPa $laporanPa): LaporanPa
    {
        return LaporanPa::query()
            ->with([
                'wilayah:id,kode,nama',
                'pembimbing:id,nama',
                'anakPa:id,nama',
                'anakPas:id,nama',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ])
            ->findOrFail($laporanPa->id);
    }

    private function freshWithTrashed(LaporanPa $laporanPa): LaporanPa
    {
        return LaporanPa::withTrashed()
            ->with([
                'wilayah:id,kode,nama',
                'pembimbing:id,nama',
                'anakPa:id,nama',
                'anakPas:id,nama',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ])
            ->findOrFail($laporanPa->id);
    }

    private function auditPayload(LaporanPa $laporanPa): array
    {
        return [
            'id' => $laporanPa->id,
            'wilayah_id' => $laporanPa->wilayah_id,
            'pembimbing_id' => $laporanPa->pembimbing_id,
            'anak_pa_id' => $laporanPa->anak_pa_id,
            'anak_pa_ids' => $laporanPa->anakPas->pluck('id')->values()->all(),
            'buku_id' => $laporanPa->buku_id,
            'bab' => $laporanPa->bab,
            'tanggal_pa' => optional($laporanPa->tanggal_pa)->toDateString(),
            'deleted_by' => $laporanPa->deleted_by,
            'deleted_at' => optional($laporanPa->deleted_at)->toDateTimeString(),
        ];
    }
}
