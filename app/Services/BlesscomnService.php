<?php

namespace App\Services;

use App\Enums\BlesscomnCreationSource;
use App\Enums\BlesscomnStatus;
use App\Models\Blesscomn;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlesscomnService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function create(array $data, ?User $actor = null): Blesscomn
    {
        return DB::transaction(fn () => $this->persistNewBlesscomn(
            array_merge($data, ['created_source' => BlesscomnCreationSource::MANUAL->value]),
            $actor,
        ));
    }

    public function createFromSplit(array $data, Blesscomn $parent, ?User $actor = null): Blesscomn
    {
        return $this->persistNewBlesscomn(array_merge($data, [
            'parent_blesscomn_id' => $parent->id,
            'created_source' => BlesscomnCreationSource::SPLIT->value,
            'status_blesscomn' => BlesscomnStatus::AKTIF->value,
        ]), $actor);
    }

    public function update(Blesscomn $blesscomn, array $data, ?User $actor = null): Blesscomn
    {
        return DB::transaction(function () use ($blesscomn, $data, $actor) {
            app(MinistryService::class)->lock();
            $blesscomn = Blesscomn::query()->findOrFail($blesscomn->id);

            if ((int) $data['wilayah_id'] !== (int) $blesscomn->wilayah_id && $blesscomn->memberships()->where('active', 1)->exists()) {
                app(MinistryService::class)->invalid('wilayah_id', 'Akhiri keanggotaan sebelum memindahkan wilayah Blesscomn.');
            }
            $oldValues = $this->auditPayload($blesscomn);

            $blesscomn->fill(Arr::except($this->normalizePayload($data), ['id_blesscomn', 'created_source', 'created_by', 'deleted_by']));
            $blesscomn->save();

            $blesscomn->refresh();

            $this->auditLogService->record(
                $actor,
                'blesscomn',
                'updated',
                $blesscomn,
                $oldValues,
                $this->auditPayload($blesscomn),
                [],
                "Blesscomn {$blesscomn->id_blesscomn} diperbarui.",
            );

            return $blesscomn;
        });
    }

    public function delete(Blesscomn $blesscomn, ?User $actor = null): void
    {
        DB::transaction(function () use ($blesscomn, $actor) {
            app(MinistryService::class)->lock();
            $blesscomn = Blesscomn::query()->findOrFail($blesscomn->id);

            if ($blesscomn->memberships()->where('active', 1)->exists()) {
                app(MinistryService::class)->invalid('blesscomn', 'Akhiri keanggotaan aktif sebelum mengarsipkan Blesscomn.');
            }
            $oldValues = $this->auditPayload($blesscomn);

            $blesscomn->forceFill([
                'status_blesscomn' => BlesscomnStatus::DIHAPUS->value,
                'deleted_by' => $actor?->id,
            ])->saveQuietly();

            $blesscomn->delete();

            $this->auditLogService->record(
                $actor,
                'blesscomn',
                'deleted',
                $blesscomn,
                $oldValues,
                $this->auditPayload($blesscomn->fresh(['deletedByUser'])),
                [],
                "Blesscomn {$blesscomn->id_blesscomn} dihapus.",
            );
        });
    }

    public function restore(Blesscomn $blesscomn, ?User $actor = null): Blesscomn
    {
        return DB::transaction(function () use ($blesscomn, $actor) {
            app(MinistryService::class)->lock();
            $blesscomn = Blesscomn::withTrashed()->findOrFail($blesscomn->id);

            $oldValues = $this->auditPayload($blesscomn);

            $blesscomn->restore();
            $blesscomn->forceFill([
                'status_blesscomn' => BlesscomnStatus::AKTIF->value,
                'deleted_by' => null,
            ])->saveQuietly();

            $blesscomn->refresh();

            $this->auditLogService->record(
                $actor,
                'blesscomn',
                'restored',
                $blesscomn,
                $oldValues,
                $this->auditPayload($blesscomn),
                [],
                "Blesscomn {$blesscomn->id_blesscomn} dipulihkan.",
            );

            return $blesscomn;
        });
    }

    private function persistNewBlesscomn(array $data, ?User $actor = null): Blesscomn
    {
        $normalized = $this->normalizePayload($data) + ['ketua_blesscomn' => '', 'assistent_blesscomn' => null];
        $blesscomn = new Blesscomn;
        $blesscomn->fill(Arr::except($normalized, ['created_by']));
        $blesscomn->id_blesscomn = $this->temporaryReferenceCode();
        $blesscomn->status_blesscomn = $normalized['status_blesscomn'] ?? BlesscomnStatus::AKTIF->value;
        $blesscomn->created_source = $normalized['created_source'] ?? BlesscomnCreationSource::MANUAL->value;
        $blesscomn->created_by = $normalized['created_by'] ?? $actor?->id;
        $blesscomn->save();

        $blesscomn->forceFill([
            'id_blesscomn' => $this->generateReferenceCode($blesscomn->id),
        ])->saveQuietly();

        $blesscomn->refresh();

        $this->auditLogService->record(
            $actor,
            'blesscomn',
            'created',
            $blesscomn,
            [],
            $this->auditPayload($blesscomn),
            [],
            "Blesscomn {$blesscomn->id_blesscomn} dibuat.",
        );

        return $blesscomn;
    }

    private function temporaryReferenceCode(): string
    {
        return 'TMP-'.Str::upper(Str::random(12));
    }

    private function generateReferenceCode(int $id): string
    {
        return sprintf('%s-%05d', config('igniteyouth.id_prefix', 'BLC'), $id);
    }

    private function auditPayload(Blesscomn $blesscomn): array
    {
        return [
            'id' => $blesscomn->id,
            'id_blesscomn' => $blesscomn->id_blesscomn,
            'nama_blesscomn' => $blesscomn->nama_blesscomn,
            'wilayah_id' => $blesscomn->wilayah_id,
            'wilayah_blesscomn' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
            'tanggal_blesscomn_terbentuk' => optional($blesscomn->tanggal_blesscomn_terbentuk)->toDateString(),
            'ketua_blesscomn' => $blesscomn->ketua_blesscomn,
            'assistent_blesscomn' => $blesscomn->assistent_blesscomn,
            'parent_blesscomn_id' => $blesscomn->parent_blesscomn_id,
            'status_blesscomn' => $blesscomn->status_blesscomn?->value ?? $blesscomn->getRawOriginal('status_blesscomn'),
            'created_source' => $blesscomn->created_source?->value ?? $blesscomn->getRawOriginal('created_source'),
            'created_by' => $blesscomn->created_by,
            'deleted_by' => $blesscomn->deleted_by,
            'deleted_at' => optional($blesscomn->deleted_at)->toDateTimeString(),
        ];
    }

    private function normalizePayload(array $data): array
    {
        $payload = Arr::except($data, ['ketua_blesscomn', 'assistent_blesscomn']);

        if (! empty($payload['wilayah_id'])) {
            $wilayah = Wilayah::query()->findOrFail((int) $payload['wilayah_id']);
            $payload['wilayah_id'] = $wilayah->id;
            $payload['wilayah_blesscomn'] = $wilayah->nama;
        }

        return $payload;
    }
}
