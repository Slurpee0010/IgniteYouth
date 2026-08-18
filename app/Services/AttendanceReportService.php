<?php

namespace App\Services;

use App\Enums\BlesscomnStatus;
use App\Models\AttendanceReport;
use App\Models\Blesscomn;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class AttendanceReportService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function create(array $data, ?User $actor = null): AttendanceReport
    {
        $this->ensureUnique($data['blesscomn_id'], $data['tanggal_blesscomn']);

        $payload = $this->buildPayload($data, $actor);
        $report = AttendanceReport::query()->create($payload);

        $this->touchBlesscomnStatus($report->blesscomn);

        $this->auditLogService->record(
            $actor,
            'attendance',
            'created',
            $report,
            [],
            $this->auditPayload($report->fresh(['blesscomn', 'creator'])),
            [],
            'Laporan kehadiran dibuat.',
        );

        return $report->fresh(['wilayah', 'blesscomn.wilayah', 'creator']);
    }

    public function update(AttendanceReport $report, array $data, ?User $actor = null): AttendanceReport
    {
        $this->ensureUnique($data['blesscomn_id'], $data['tanggal_blesscomn'], $report->id);

        $oldValues = $this->auditPayload($report);
        $payload = $this->buildPayload($data, $actor, $report);

        $report->fill(Arr::except($payload, ['created_by']));
        $report->save();

        $this->touchBlesscomnStatus($report->blesscomn);

        $this->auditLogService->record(
            $actor,
            'attendance',
            'updated',
            $report,
            $oldValues,
            $this->auditPayload($report->fresh(['wilayah', 'blesscomn.wilayah', 'creator'])),
            [],
            'Laporan kehadiran diperbarui.',
        );

        return $report->fresh(['wilayah', 'blesscomn.wilayah', 'creator']);
    }

    public function delete(AttendanceReport $report, ?User $actor = null): void
    {
        $oldValues = $this->auditPayload($report);

        $report->delete();

        $this->auditLogService->record(
            $actor,
            'attendance',
            'deleted',
            $report,
            $oldValues,
            [],
            [],
            'Laporan kehadiran dihapus.',
        );
    }

    private function buildPayload(array $data, ?User $actor = null, ?AttendanceReport $existing = null): array
    {
        $blesscomn = Blesscomn::query()->findOrFail($data['blesscomn_id']);

        $totalAttendance = (int) $data['jumlah_kehadiran_pria'] + (int) $data['jumlah_kehadiran_wanita'];
        $totalNewcomers = (int) $data['jumlah_orangbaru_pria'] + (int) $data['jumlah_orangbaru_wanita'];

        return [
            'blesscomn_id' => $blesscomn->id,
            'wilayah_id' => $blesscomn->wilayah_id,
            'tanggal_blesscomn' => $data['tanggal_blesscomn'],
            'wilayah_blesscomn_snapshot' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
            'jumlah_kehadiran_pria' => (int) $data['jumlah_kehadiran_pria'],
            'jumlah_kehadiran_wanita' => (int) $data['jumlah_kehadiran_wanita'],
            'total_priadanwanita' => $totalAttendance,
            'jumlah_orangbaru_pria' => (int) $data['jumlah_orangbaru_pria'],
            'jumlah_orangbaru_wanita' => (int) $data['jumlah_orangbaru_wanita'],
            'total_orangbaru_priadanwanita' => $totalNewcomers,
            'grandtotal' => $totalAttendance,
            'created_by' => $existing?->created_by ?? $data['created_by'] ?? $actor?->id,
        ];
    }

    private function ensureUnique(int $blesscomnId, string $date, ?int $ignoreId = null): void
    {
        $exists = AttendanceReport::query()
            ->where('blesscomn_id', $blesscomnId)
            ->whereDate('tanggal_blesscomn', $date)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'tanggal_blesscomn' => ['Laporan kehadiran untuk Blesscomn dan tanggal ini sudah ada.'],
            ]);
        }
    }

    private function touchBlesscomnStatus(?Blesscomn $blesscomn): void
    {
        if (! $blesscomn || $blesscomn->trashed()) {
            return;
        }

        if (($blesscomn->status_blesscomn?->value ?? $blesscomn->getRawOriginal('status_blesscomn')) !== BlesscomnStatus::AKTIF->value) {
            $blesscomn->forceFill([
                'status_blesscomn' => BlesscomnStatus::AKTIF->value,
            ])->saveQuietly();
        }
    }

    private function auditPayload(AttendanceReport $report): array
    {
        return [
            'id' => $report->id,
            'blesscomn_id' => $report->blesscomn_id,
            'wilayah_id' => $report->wilayah_id,
            'tanggal_blesscomn' => optional($report->tanggal_blesscomn)->toDateString(),
            'wilayah_blesscomn_snapshot' => $report->wilayah_blesscomn_snapshot,
            'jumlah_kehadiran_pria' => $report->jumlah_kehadiran_pria,
            'jumlah_kehadiran_wanita' => $report->jumlah_kehadiran_wanita,
            'total_priadanwanita' => $report->total_priadanwanita,
            'jumlah_orangbaru_pria' => $report->jumlah_orangbaru_pria,
            'jumlah_orangbaru_wanita' => $report->jumlah_orangbaru_wanita,
            'total_orangbaru_priadanwanita' => $report->total_orangbaru_priadanwanita,
            'grandtotal' => $report->grandtotal,
            'created_by' => $report->created_by,
        ];
    }
}
