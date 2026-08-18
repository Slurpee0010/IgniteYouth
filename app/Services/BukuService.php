<?php

namespace App\Services;

use App\Models\Buku;
use App\Models\User;

class BukuService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function create(array $data, ?User $actor = null): Buku
    {
        $buku = Buku::query()->create([
            'id_buku' => $data['id_buku'],
            'nama_buku' => $data['nama_buku'],
            'jenis_buku' => $data['jenis_buku'],
            'jumlah_bab' => (int) $data['jumlah_bab'],
        ]);

        $this->auditLogService->record(
            $actor,
            'buku',
            'created',
            $buku,
            [],
            $this->auditPayload($buku),
            [],
            "Buku {$buku->id_buku} dibuat.",
        );

        $buku->refresh();

        return $buku;
    }

    public function update(Buku $buku, array $data, ?User $actor = null): Buku
    {
        $oldValues = $this->auditPayload($buku);

        $buku->fill([
            'id_buku' => $data['id_buku'],
            'nama_buku' => $data['nama_buku'],
            'jenis_buku' => $data['jenis_buku'],
            'jumlah_bab' => (int) $data['jumlah_bab'],
        ]);
        $buku->save();
        $buku->refresh();

        $this->auditLogService->record(
            $actor,
            'buku',
            'updated',
            $buku,
            $oldValues,
            $this->auditPayload($buku),
            [],
            "Buku {$buku->id_buku} diperbarui.",
        );

        return $buku;
    }

    public function delete(Buku $buku, ?User $actor = null): void
    {
        $oldValues = $this->auditPayload($buku);

        $buku->forceFill(['deleted_by' => $actor?->id])->saveQuietly();
        $buku->delete();

        $fresh = Buku::withTrashed()
            ->with('deletedByUser:id,name')
            ->findOrFail($buku->id);

        $this->auditLogService->record(
            $actor,
            'buku',
            'deleted',
            $fresh,
            $oldValues,
            $this->auditPayload($fresh),
            [],
            "Buku {$buku->id_buku} dihapus.",
        );
    }

    public function restore(Buku $buku, ?User $actor = null): Buku
    {
        $oldValues = $this->auditPayload($buku);

        $buku->restore();
        $buku->forceFill(['deleted_by' => null])->saveQuietly();
        $buku->refresh();

        $this->auditLogService->record(
            $actor,
            'buku',
            'restored',
            $buku,
            $oldValues,
            $this->auditPayload($buku),
            [],
            "Buku {$buku->id_buku} dipulihkan.",
        );

        return $buku;
    }

    private function auditPayload(Buku $buku): array
    {
        return [
            'id' => $buku->id,
            'id_buku' => $buku->id_buku,
            'nama_buku' => $buku->nama_buku,
            'jenis_buku' => $buku->jenis_buku?->value ?? $buku->getRawOriginal('jenis_buku'),
            'jumlah_bab' => $buku->jumlah_bab,
            'deleted_by' => $buku->deleted_by,
            'deleted_at' => optional($buku->deleted_at)->toDateTimeString(),
        ];
    }
}
