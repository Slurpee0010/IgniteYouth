<?php

namespace App\Services;

use App\Models\Blesscomn;
use App\Models\BlesscomnSplit;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BlesscomnSplitService
{
    public function __construct(
        private readonly BlesscomnService $blesscomnService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function create(array $data, ?User $actor = null): BlesscomnSplit
    {
        $duplicateNameExists = Blesscomn::query()
            ->where('nama_blesscomn', $data['nama_blesscomn_baru'])
            ->exists();

        if ($duplicateNameExists) {
            throw ValidationException::withMessages([
                'nama_blesscomn_baru' => ['Nama Blesscomn baru tersebut sudah digunakan.'],
            ]);
        }

        return DB::transaction(function () use ($data, $actor) {
            $wilayah = Wilayah::query()->findOrFail((int) $data['wilayah_id']);

            $split = BlesscomnSplit::query()->create([
                'blesscomn_asal_id' => $data['blesscomn_asal_id'],
                'nama_blesscomn_baru' => $data['nama_blesscomn_baru'],
                'wilayah_id' => $wilayah->id,
                'wilayah_blesscomn_baru' => $wilayah->nama,
                'tanggal_blesscomn_terbentuk' => $data['tanggal_blesscomn_terbentuk'],
                'ketua_blesscomn_baru' => $data['ketua_blesscomn_baru'],
                'assistent_blesscomn_baru' => $data['assistent_blesscomn_baru'] ?? null,
                'created_by' => $data['created_by'] ?? $actor?->id,
            ]);

            $parent = Blesscomn::query()->findOrFail($data['blesscomn_asal_id']);

            $newBlesscomn = $this->blesscomnService->createFromSplit([
                'nama_blesscomn' => $data['nama_blesscomn_baru'],
                'wilayah_id' => $wilayah->id,
                'tanggal_blesscomn_terbentuk' => $data['tanggal_blesscomn_terbentuk'],
                'ketua_blesscomn' => $data['ketua_blesscomn_baru'],
                'assistent_blesscomn' => $data['assistent_blesscomn_baru'] ?? null,
                'created_by' => $data['created_by'] ?? $actor?->id,
            ], $parent, $actor);

            $split->forceFill([
                'blesscomn_baru_id' => $newBlesscomn->id,
            ])->save();

            $split->refresh();

            $this->auditLogService->record(
                $actor,
                'split',
                'created',
                $split,
                [],
                $this->auditPayload($split),
                ['parent_blesscomn_id' => $parent->id, 'new_blesscomn_id' => $newBlesscomn->id],
                'Split Blesscomn berhasil dibuat.',
            );

            return $split->load([
                'wilayah',
                'sourceBlesscomn.wilayah',
                'newBlesscomn.wilayah',
                'creator',
            ]);
        });
    }

    private function auditPayload(BlesscomnSplit $split): array
    {
        return [
            'id' => $split->id,
            'blesscomn_asal_id' => $split->blesscomn_asal_id,
            'blesscomn_baru_id' => $split->blesscomn_baru_id,
            'nama_blesscomn_baru' => $split->nama_blesscomn_baru,
            'wilayah_id' => $split->wilayah_id,
            'wilayah_blesscomn_baru' => $split->wilayah?->nama ?? $split->wilayah_blesscomn_baru,
            'tanggal_blesscomn_terbentuk' => optional($split->tanggal_blesscomn_terbentuk)->toDateString(),
            'ketua_blesscomn_baru' => $split->ketua_blesscomn_baru,
            'assistent_blesscomn_baru' => $split->assistent_blesscomn_baru,
            'created_by' => $split->created_by,
        ];
    }
}
