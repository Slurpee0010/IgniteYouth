<?php

namespace App\Services;

use App\Enums\BlesscomnStatus;
use App\Models\AnakPa;
use App\Models\AttendanceReport;
use App\Models\Blesscomn;
use App\Models\BlesscomnSplit;
use App\Models\LaporanPa;
use App\Models\Pembimbing;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    public function summary(array $filters = []): array
    {
        [$startDate, $endDate] = $this->normalizeDateRange($filters, 180);
        $selectedWilayah = ! empty($filters['wilayah_id'])
            ? Wilayah::query()->find((int) $filters['wilayah_id'])
            : null;

        $windowDays = (int) config('igniteyouth.discipleship_reporting.activity_window_days', 90);
        $activeMinReports = (int) config('igniteyouth.discipleship_reporting.active_min_reports', 4);
        $lessActiveMinReports = (int) config('igniteyouth.discipleship_reporting.less_active_min_reports', 1);
        $lessActiveMaxReports = (int) config('igniteyouth.discipleship_reporting.less_active_max_reports', 3);
        $activityStart = $endDate->copy()->subDays($windowDays);

        $trendStart = $startDate->copy()->startOfMonth();
        $trendEnd = $endDate->copy()->endOfMonth();
        $trendSeed = $this->trendSeed($trendStart, $trendEnd);

        // These collections are reduced to aggregate numbers only. Individual highlights below retain regional scopes.
        $blesscomnQuery = Blesscomn::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id));

        $attendanceRangeQuery = AttendanceReport::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->whereDate('tanggal_blesscomn', '>=', $startDate->toDateString())
            ->whereDate('tanggal_blesscomn', '<=', $endDate->toDateString());

        $splitRangeQuery = BlesscomnSplit::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->whereBetween('created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()]);

        $pembimbingQuery = Pembimbing::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id));

        $anakPaQuery = AnakPa::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id));

        $laporanPaRangeQuery = LaporanPa::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->whereDate('tanggal_pa', '>=', $startDate->toDateString())
            ->whereDate('tanggal_pa', '<=', $endDate->toDateString());

        $trendAttendance = AttendanceReport::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->whereDate('tanggal_blesscomn', '>=', $trendStart->toDateString())
            ->whereDate('tanggal_blesscomn', '<=', $trendEnd->toDateString())
            ->get();

        $trendLaporanPa = LaporanPa::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->whereDate('tanggal_pa', '>=', $trendStart->toDateString())
            ->whereDate('tanggal_pa', '<=', $trendEnd->toDateString())
            ->get();

        $trendNewChildren = AnakPa::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->whereBetween('created_at', [$trendStart->copy()->startOfDay(), $trendEnd->copy()->endOfDay()])
            ->get();

        $pembimbingActivity = Pembimbing::withoutGlobalScope('region')
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->withCount([
                'laporanPa as window_reports' => fn (Builder $builder) => $builder
                    ->withoutGlobalScope('region')->withinDateRange($activityStart->toDateString(), $endDate->toDateString()),
            ])
            ->get();

        $pemuridanDistribution = [
            'active' => $pembimbingActivity->where('window_reports', '>=', $activeMinReports)->count(),
            'less_active' => $pembimbingActivity
                ->filter(fn (Pembimbing $pembimbing) => $pembimbing->window_reports >= $lessActiveMinReports && $pembimbing->window_reports <= $lessActiveMaxReports)
                ->count(),
            'inactive' => $pembimbingActivity->where('window_reports', 0)->count(),
        ];

        return [
            'filters' => [
                'period' => [
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'label' => $this->formatPeriod($startDate, $endDate),
                ],
                'selected_wilayah' => $selectedWilayah ? [
                    'id' => $selectedWilayah->id,
                    'kode' => $selectedWilayah->kode,
                    'nama' => $selectedWilayah->nama,
                ] : null,
            ],
            'summary' => [
                'total_blesscomns' => (clone $blesscomnQuery)->count(),
                'active_blesscomns' => (clone $blesscomnQuery)->where('status_blesscomn', BlesscomnStatus::AKTIF->value)->count(),
                'total_deleted_blesscomns' => Blesscomn::withoutGlobalScope('region')->onlyTrashed()
                    ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
                    ->count(),
                'attendance_reports_total' => (clone $attendanceRangeQuery)->count(),
                'newcomers_total' => (int) (clone $attendanceRangeQuery)->sum('total_orangbaru_priadanwanita'),
                'total_splits' => (clone $splitRangeQuery)->count(),
                'total_pembimbing' => (clone $pembimbingQuery)->count(),
                'active_pembimbing' => $pemuridanDistribution['active'],
                'total_anak_pa' => (clone $anakPaQuery)->count(),
                'laporan_pa_total' => (clone $laporanPaRangeQuery)->count(),
            ],
            'trend' => $trendSeed
                ->map(function (Carbon $month) use ($trendAttendance, $trendLaporanPa, $trendNewChildren) {
                    $monthKey = $month->format('Y-m');
                    $attendanceItems = $trendAttendance->filter(
                        fn (AttendanceReport $report) => $report->tanggal_blesscomn?->format('Y-m') === $monthKey,
                    );
                    $laporanItems = $trendLaporanPa->filter(
                        fn (LaporanPa $report) => $report->tanggal_pa?->format('Y-m') === $monthKey,
                    );
                    $anakItems = $trendNewChildren->filter(
                        fn (AnakPa $anakPa) => optional($anakPa->created_at)?->format('Y-m') === $monthKey,
                    );

                    return [
                        'label' => $month->locale(app()->getLocale())->translatedFormat('M Y'),
                        'attendance_total' => (int) $attendanceItems->sum('grandtotal'),
                        'attendance_reports' => (int) $attendanceItems->count(),
                        'newcomers_total' => (int) $attendanceItems->sum('total_orangbaru_priadanwanita'),
                        'pa_reports_total' => (int) $laporanItems->count(),
                        'new_children_total' => (int) $anakItems->count(),
                    ];
                })
                ->values()
                ->all(),
            'blesscomn_status_distribution' => [
                [
                    'key' => BlesscomnStatus::AKTIF->value,
                    'label' => 'Aktif',
                    'value' => (clone $blesscomnQuery)->where('status_blesscomn', BlesscomnStatus::AKTIF->value)->count(),
                ],
                [
                    'key' => BlesscomnStatus::KURANG_AKTIF->value,
                    'label' => 'Kurang Aktif',
                    'value' => (clone $blesscomnQuery)->where('status_blesscomn', BlesscomnStatus::KURANG_AKTIF->value)->count(),
                ],
                [
                    'key' => BlesscomnStatus::TIDAK_AKTIF->value,
                    'label' => 'Tidak Aktif',
                    'value' => (clone $blesscomnQuery)->where('status_blesscomn', BlesscomnStatus::TIDAK_AKTIF->value)->count(),
                ],
                [
                    'key' => BlesscomnStatus::DIHAPUS->value,
                    'label' => 'Dihapus',
                    'value' => Blesscomn::withoutGlobalScope('region')->onlyTrashed()
                        ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
                        ->count(),
                ],
            ],
            'pemuridan_activity_distribution' => [
                ['key' => 'active', 'label' => 'Aktif', 'value' => $pemuridanDistribution['active']],
                ['key' => 'less_active', 'label' => 'Kurang Aktif', 'value' => $pemuridanDistribution['less_active']],
                ['key' => 'inactive', 'label' => 'Tidak Aktif', 'value' => $pemuridanDistribution['inactive']],
            ],
            'wilayah_breakdown' => $this->wilayahBreakdown($startDate, $endDate, $selectedWilayah),
            'top_blesscomns' => Blesscomn::query()
                ->with('wilayah:id,kode,nama')
                ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
                ->withSum([
                    'attendanceReports as attendance_total' => fn (Builder $builder) => $builder
                        ->whereDate('tanggal_blesscomn', '>=', $startDate->toDateString())
                        ->whereDate('tanggal_blesscomn', '<=', $endDate->toDateString()),
                ], 'grandtotal')
                ->withSum([
                    'attendanceReports as newcomers_total' => fn (Builder $builder) => $builder
                        ->whereDate('tanggal_blesscomn', '>=', $startDate->toDateString())
                        ->whereDate('tanggal_blesscomn', '<=', $endDate->toDateString()),
                ], 'total_orangbaru_priadanwanita')
                ->withCount([
                    'attendanceReports as reports_count' => fn (Builder $builder) => $builder
                        ->whereDate('tanggal_blesscomn', '>=', $startDate->toDateString())
                        ->whereDate('tanggal_blesscomn', '<=', $endDate->toDateString()),
                ])
                ->orderByDesc('attendance_total')
                ->orderByDesc('newcomers_total')
                ->limit(5)
                ->get()
                ->filter(fn (Blesscomn $blesscomn) => $blesscomn->reports_count > 0)
                ->map(fn (Blesscomn $blesscomn) => [
                    'id' => $blesscomn->id,
                    'id_blesscomn' => $blesscomn->id_blesscomn,
                    'nama_blesscomn' => $blesscomn->nama_blesscomn,
                    'wilayah' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
                    'attendance_total' => (int) $blesscomn->attendance_total,
                    'newcomers_total' => (int) $blesscomn->newcomers_total,
                    'reports_count' => (int) $blesscomn->reports_count,
                ])
                ->values()
                ->all(),
            'top_pembimbing' => Pembimbing::query()
                ->with('wilayah:id,kode,nama')
                ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
                ->withCount('anakPa')
                ->withCount([
                    'laporanPa as total_laporan' => fn (Builder $builder) => $builder
                        ->withinDateRange($startDate->toDateString(), $endDate->toDateString()),
                ])
                ->orderByDesc('total_laporan')
                ->orderByDesc('anak_pa_count')
                ->limit(5)
                ->get()
                ->map(fn (Pembimbing $pembimbing) => [
                    'id' => $pembimbing->id,
                    'nama' => $pembimbing->nama,
                    'wilayah' => $pembimbing->wilayah?->nama,
                    'total_laporan' => (int) $pembimbing->total_laporan,
                    'jumlah_anak_pa' => (int) $pembimbing->anak_pa_count,
                ])
                ->values()
                ->all(),
            'recent_activity' => [
                'attendance' => AttendanceReport::query()
                    ->with(['wilayah:id,kode,nama', 'blesscomn:id,id_blesscomn,nama_blesscomn'])
                    ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
                    ->orderByDesc('tanggal_blesscomn')
                    ->limit(5)
                    ->get()
                    ->map(fn (AttendanceReport $report) => [
                        'id' => $report->id,
                        'tanggal' => optional($report->tanggal_blesscomn)->toDateString(),
                        'wilayah' => $report->wilayah?->nama ?? $report->wilayah_blesscomn_snapshot,
                        'blesscomn' => $report->blesscomn?->nama_blesscomn,
                        'grandtotal' => $report->grandtotal,
                        'newcomers_total' => $report->total_orangbaru_priadanwanita,
                    ])
                    ->values()
                    ->all(),
                'laporan_pa' => LaporanPa::query()
                    ->with(['wilayah:id,kode,nama', 'pembimbing:id,nama,jemaat_id', 'anakPa:id,nama,jemaat_id', 'anakPas:id,nama,jemaat_id', 'buku:id,nama_buku'])
                    ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
                    ->orderByDesc('tanggal_pa')
                    ->limit(5)
                    ->get()
                    ->map(fn (LaporanPa $report) => [
                        'id' => $report->id,
                        'tanggal' => optional($report->tanggal_pa)->toDateString(),
                        'wilayah' => $report->wilayah?->nama,
                        'pembimbing' => $report->pembimbing?->nama,
                        'anak_pa' => $this->formatAnakPaNames($report),
                        'buku' => $report->buku?->nama_buku,
                        'bab' => $report->bab,
                    ])
                    ->values()
                    ->all(),
            ],
            'thresholds' => [
                'window_days' => $windowDays,
                'active_min_reports' => $activeMinReports,
                'less_active_min_reports' => $lessActiveMinReports,
                'less_active_max_reports' => $lessActiveMaxReports,
            ],
        ];
    }

    private function wilayahBreakdown(Carbon $startDate, Carbon $endDate, ?Wilayah $selectedWilayah): array
    {
        $attendanceStats = AttendanceReport::withoutGlobalScope('region')
            ->selectRaw('wilayah_id, count(*) as reports_count, sum(grandtotal) as attendance_total, sum(total_orangbaru_priadanwanita) as newcomers_total')
            ->whereDate('tanggal_blesscomn', '>=', $startDate->toDateString())
            ->whereDate('tanggal_blesscomn', '<=', $endDate->toDateString())
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->groupBy('wilayah_id')
            ->get()
            ->keyBy('wilayah_id');

        $laporanStats = LaporanPa::withoutGlobalScope('region')
            ->selectRaw('wilayah_id, count(*) as reports_count')
            ->whereDate('tanggal_pa', '>=', $startDate->toDateString())
            ->whereDate('tanggal_pa', '<=', $endDate->toDateString())
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('wilayah_id', $selectedWilayah->id))
            ->groupBy('wilayah_id')
            ->get()
            ->keyBy('wilayah_id');

        return Wilayah::query()
            ->withCount(['blesscomns' => fn ($q) => $q->withoutGlobalScope('region'), 'pembimbings' => fn ($q) => $q->withoutGlobalScope('region'), 'anakPas' => fn ($q) => $q->withoutGlobalScope('region')])
            ->when($selectedWilayah, fn (Builder $builder) => $builder->where('id', $selectedWilayah->id))
            ->orderBy('nama')
            ->get()
            ->map(function (Wilayah $wilayah) use ($attendanceStats, $laporanStats) {
                $attendance = $attendanceStats->get($wilayah->id);
                $laporan = $laporanStats->get($wilayah->id);

                return [
                    'wilayah_id' => $wilayah->id,
                    'kode' => $wilayah->kode,
                    'nama' => $wilayah->nama,
                    'blesscomns_total' => (int) $wilayah->blesscomns_count,
                    'pembimbing_total' => (int) $wilayah->pembimbings_count,
                    'anak_pa_total' => (int) $wilayah->anak_pas_count,
                    'attendance_reports_total' => (int) ($attendance->reports_count ?? 0),
                    'attendance_total' => (int) ($attendance->attendance_total ?? 0),
                    'newcomers_total' => (int) ($attendance->newcomers_total ?? 0),
                    'laporan_pa_total' => (int) ($laporan->reports_count ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    private function normalizeDateRange(array $filters, int $defaultDays): array
    {
        $endDate = ! empty($filters['end_date']) ? Carbon::parse($filters['end_date']) : now();
        $startDate = ! empty($filters['start_date'])
            ? Carbon::parse($filters['start_date'])
            : $endDate->copy()->subDays($defaultDays);

        if ($startDate->greaterThan($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return [$startDate, $endDate];
    }

    private function trendSeed(Carbon $startDate, Carbon $endDate): Collection
    {
        $items = collect();
        $cursor = $startDate->copy()->startOfMonth();

        while ($cursor->lessThanOrEqualTo($endDate)) {
            $items->push($cursor->copy());
            $cursor->addMonth();
        }

        return $items;
    }

    private function formatPeriod(Carbon $startDate, Carbon $endDate): string
    {
        return sprintf('%s - %s', $startDate->toDateString(), $endDate->toDateString());
    }

    private function formatAnakPaNames(LaporanPa $laporanPa): ?string
    {
        $names = $laporanPa->anakPas
            ->pluck('nama')
            ->filter()
            ->values();

        if ($names->isEmpty() && $laporanPa->anakPa?->nama) {
            $names = collect([$laporanPa->anakPa->nama]);
        }

        return $names->implode(', ') ?: null;
    }
}
