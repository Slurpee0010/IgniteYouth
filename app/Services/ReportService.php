<?php

namespace App\Services;

use App\Models\AttendanceReport;
use App\Models\Blesscomn;
use App\Models\BlesscomnSplit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    public function dashboardSummary(): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $trendMonths = 6;
        $trendSeed = collect(range($trendMonths - 1, 0))
            ->map(fn (int $offset) => now()->copy()->subMonths($offset)->startOfMonth());

        $recentReports = AttendanceReport::query()
            ->with('blesscomn:id,id_blesscomn,nama_blesscomn')
            ->orderByDesc('tanggal_blesscomn')
            ->limit(6)
            ->get();

        $trendReports = AttendanceReport::query()
            ->whereDate('tanggal_blesscomn', '>=', now()->copy()->subMonths($trendMonths - 1)->startOfMonth()->toDateString())
            ->get();

        return [
            'summary' => [
                'total_blesscomns' => Blesscomn::query()->count(),
                'total_deleted_blesscomns' => Blesscomn::onlyTrashed()->count(),
                'attendance_reports_this_month' => AttendanceReport::query()
                    ->whereDate('tanggal_blesscomn', '>=', $monthStart)
                    ->count(),
                'newcomers_this_month' => AttendanceReport::query()
                    ->whereDate('tanggal_blesscomn', '>=', $monthStart)
                    ->sum('total_orangbaru_priadanwanita'),
                'total_splits' => BlesscomnSplit::query()->count(),
            ],
            'attendance_trend' => $trendSeed->map(function (Carbon $month) use ($trendReports) {
                $monthKey = $month->format('Y-m');
                $items = $trendReports->filter(
                    fn (AttendanceReport $report) => $report->tanggal_blesscomn?->format('Y-m') === $monthKey,
                );

                return [
                    'label' => $month->locale(app()->getLocale())->translatedFormat('M Y'),
                    'reports_count' => $items->count(),
                    'attendance_total' => $items->sum('grandtotal'),
                    'newcomers_total' => $items->sum('total_orangbaru_priadanwanita'),
                ];
            })->values(),
            'top_average_attendance' => $this->averageAttendance([
                'start_date' => now()->copy()->subDays(90)->toDateString(),
                'end_date' => now()->toDateString(),
            ])->take(5)->values(),
            'top_newcomers' => $this->newcomersReport([
                'start_date' => now()->copy()->subDays(90)->toDateString(),
                'end_date' => now()->toDateString(),
            ])->take(5)->values(),
            'recent_attendance' => $recentReports->map(fn (AttendanceReport $report) => [
                'id' => $report->id,
                'tanggal_blesscomn' => optional($report->tanggal_blesscomn)->toDateString(),
                'grandtotal' => $report->grandtotal,
                'newcomers_total' => $report->total_orangbaru_priadanwanita,
                'blesscomn' => [
                    'id' => $report->blesscomn?->id,
                    'id_blesscomn' => $report->blesscomn?->id_blesscomn,
                    'nama_blesscomn' => $report->blesscomn?->nama_blesscomn,
                ],
            ])->values(),
        ];
    }

    public function activityReport(array $filters): Collection
    {
        [$startDate, $endDate] = $this->normalizeDateRange($filters);

        $query = Blesscomn::query()
            ->with('wilayah:id,nama')
            ->withCount([
                'attendanceReports as activity_count' => fn (Builder $builder) => $this->applyDateRange($builder, 'tanggal_blesscomn', $startDate, $endDate),
            ])
            ->withMax([
                'attendanceReports as last_attendance_date' => fn (Builder $builder) => $this->applyDateRange($builder, 'tanggal_blesscomn', $startDate, $endDate),
            ], 'tanggal_blesscomn')
            ->withCount('children')
            ->when(
                $filters['search'] ?? null,
                fn (Builder $builder, string $search) => $builder->where(function (Builder $nested) use ($search) {
                    $nested
                        ->where('id_blesscomn', 'like', "%{$search}%")
                        ->orWhere('nama_blesscomn', 'like', "%{$search}%")
                        ->orWhere('wilayah_blesscomn', 'like', "%{$search}%")
                        ->orWhereHas('wilayah', fn (Builder $query) => $query->where('nama', 'like', "%{$search}%"));
                }),
            )
            ->when(
                $filters['wilayah_id'] ?? null,
                fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId),
            )
            ->orderByDesc('activity_count')
            ->orderBy('nama_blesscomn');

        return $query->get()->map(fn (Blesscomn $blesscomn) => [
            'id' => $blesscomn->id,
            'id_blesscomn' => $blesscomn->id_blesscomn,
            'nama_blesscomn' => $blesscomn->nama_blesscomn,
            'wilayah_blesscomn' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
            'activity_count' => (int) $blesscomn->activity_count,
            'last_attendance_date' => $blesscomn->last_attendance_date,
            'children_count' => (int) $blesscomn->children_count,
        ])->values();
    }

    public function splitReport(array $filters): Collection
    {
        [$startDate, $endDate] = $this->normalizeDateRange($filters);

        return BlesscomnSplit::query()
            ->with([
                'wilayah:id,nama',
                'sourceBlesscomn:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'sourceBlesscomn.wilayah:id,nama',
                'newBlesscomn:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'newBlesscomn.wilayah:id,nama',
                'creator:id,name',
            ])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->when($startDate, fn (Builder $builder) => $builder->whereDate('created_at', '>=', $startDate->toDateString()))
            ->when($endDate, fn (Builder $builder) => $builder->whereDate('created_at', '<=', $endDate->toDateString()))
            ->when(
                $filters['search'] ?? null,
                fn (Builder $builder, string $search) => $builder->where(function (Builder $nested) use ($search) {
                    $nested
                        ->where('nama_blesscomn_baru', 'like', "%{$search}%")
                        ->orWhereHas('sourceBlesscomn', fn (Builder $query) => $query->where('nama_blesscomn', 'like', "%{$search}%"));
                }),
            )
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (BlesscomnSplit $split) => [
                'id' => $split->id,
                'created_at' => optional($split->created_at)->toDateTimeString(),
                'tanggal_blesscomn_terbentuk' => optional($split->tanggal_blesscomn_terbentuk)->toDateString(),
                'nama_blesscomn_baru' => $split->nama_blesscomn_baru,
                'wilayah_blesscomn_baru' => $split->wilayah?->nama ?? $split->wilayah_blesscomn_baru,
                'ketua_blesscomn_baru' => $split->ketua_blesscomn_baru,
                'assistent_blesscomn_baru' => $split->assistent_blesscomn_baru,
                'parent_blesscomn' => [
                    'id' => $split->sourceBlesscomn?->id,
                    'id_blesscomn' => $split->sourceBlesscomn?->id_blesscomn,
                    'nama_blesscomn' => $split->sourceBlesscomn?->nama_blesscomn,
                ],
                'new_blesscomn' => [
                    'id' => $split->newBlesscomn?->id,
                    'id_blesscomn' => $split->newBlesscomn?->id_blesscomn,
                    'nama_blesscomn' => $split->newBlesscomn?->nama_blesscomn,
                ],
                'created_by' => $split->creator?->name,
            ])->values();
    }

    public function averageAttendance(array $filters): Collection
    {
        [$startDate, $endDate] = $this->normalizeDateRange($filters);

        return Blesscomn::query()
            ->with('wilayah:id,nama')
            ->withAvg([
                'attendanceReports as average_grandtotal' => fn (Builder $builder) => $this->applyDateRange($builder, 'tanggal_blesscomn', $startDate, $endDate),
            ], 'grandtotal')
            ->withCount([
                'attendanceReports as reports_count' => fn (Builder $builder) => $this->applyDateRange($builder, 'tanggal_blesscomn', $startDate, $endDate),
            ])
            ->when(
                $filters['search'] ?? null,
                fn (Builder $builder, string $search) => $builder->where('nama_blesscomn', 'like', "%{$search}%"),
            )
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('average_grandtotal')
            ->get()
            ->filter(fn (Blesscomn $blesscomn) => $blesscomn->reports_count > 0)
            ->map(fn (Blesscomn $blesscomn) => [
                'id' => $blesscomn->id,
                'id_blesscomn' => $blesscomn->id_blesscomn,
                'nama_blesscomn' => $blesscomn->nama_blesscomn,
                'wilayah_blesscomn' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
                'average_grandtotal' => round((float) $blesscomn->average_grandtotal, 2),
                'reports_count' => (int) $blesscomn->reports_count,
            ])->values();
    }

    public function newcomersReport(array $filters): Collection
    {
        [$startDate, $endDate] = $this->normalizeDateRange($filters);

        return Blesscomn::query()
            ->with('wilayah:id,nama')
            ->withSum([
                'attendanceReports as newcomers_total' => fn (Builder $builder) => $this->applyDateRange($builder, 'tanggal_blesscomn', $startDate, $endDate),
            ], 'total_orangbaru_priadanwanita')
            ->withCount([
                'attendanceReports as reports_count' => fn (Builder $builder) => $this->applyDateRange($builder, 'tanggal_blesscomn', $startDate, $endDate),
            ])
            ->when(
                $filters['search'] ?? null,
                fn (Builder $builder, string $search) => $builder->where('nama_blesscomn', 'like', "%{$search}%"),
            )
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('newcomers_total')
            ->get()
            ->filter(fn (Blesscomn $blesscomn) => $blesscomn->reports_count > 0)
            ->map(fn (Blesscomn $blesscomn) => [
                'id' => $blesscomn->id,
                'id_blesscomn' => $blesscomn->id_blesscomn,
                'nama_blesscomn' => $blesscomn->nama_blesscomn,
                'wilayah_blesscomn' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
                'newcomers_total' => (int) $blesscomn->newcomers_total,
                'reports_count' => (int) $blesscomn->reports_count,
            ])->values();
    }

    public function inactiveReport(array $filters): array
    {
        $lessActiveMinDays = (int) ($filters['less_active_min_days'] ?? config('igniteyouth.reporting.less_active_min_days'));
        $lessActiveMaxDays = (int) ($filters['less_active_max_days'] ?? config('igniteyouth.reporting.less_active_max_days'));
        $inactiveDays = (int) ($filters['inactive_days'] ?? config('igniteyouth.reporting.inactive_days'));

        $items = Blesscomn::query()
            ->with('wilayah:id,nama')
            ->withMax('attendanceReports as last_attendance_date', 'tanggal_blesscomn')
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderBy('nama_blesscomn')
            ->get()
            ->map(function (Blesscomn $blesscomn) use ($inactiveDays, $lessActiveMaxDays, $lessActiveMinDays) {
                $referenceDate = $blesscomn->last_attendance_date
                    ? Carbon::parse($blesscomn->last_attendance_date)
                    : $blesscomn->tanggal_blesscomn_terbentuk;

                $daysSinceLastAttendance = $referenceDate
                    ? $referenceDate->diffInDays(now())
                    : null;

                $category = null;

                if ($daysSinceLastAttendance !== null && $daysSinceLastAttendance >= $inactiveDays) {
                    $category = 'inactive';
                } elseif (
                    $daysSinceLastAttendance !== null
                    && $daysSinceLastAttendance >= $lessActiveMinDays
                    && $daysSinceLastAttendance <= $lessActiveMaxDays
                ) {
                    $category = 'less_active';
                }

                return [
                    'id' => $blesscomn->id,
                    'id_blesscomn' => $blesscomn->id_blesscomn,
                    'nama_blesscomn' => $blesscomn->nama_blesscomn,
                    'wilayah_blesscomn' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
                    'status_blesscomn' => $blesscomn->status_blesscomn?->value ?? $blesscomn->getRawOriginal('status_blesscomn'),
                    'last_attendance_date' => $blesscomn->last_attendance_date,
                    'days_since_last_attendance' => $daysSinceLastAttendance,
                    'activity_category' => $category,
                ];
            })
            ->filter(fn (array $item) => ! empty($item['activity_category']))
            ->values();

        return [
            'thresholds' => [
                'less_active_min_days' => $lessActiveMinDays,
                'less_active_max_days' => $lessActiveMaxDays,
                'inactive_days' => $inactiveDays,
            ],
            'items' => $items,
        ];
    }

    public function deletedReport(array $filters): Collection
    {
        [$startDate, $endDate] = $this->normalizeDateRange($filters);

        return Blesscomn::onlyTrashed()
            ->with(['wilayah:id,nama', 'parent:id,id_blesscomn,nama_blesscomn', 'deletedByUser:id,name'])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->when($startDate, fn (Builder $builder) => $builder->whereDate('deleted_at', '>=', $startDate->toDateString()))
            ->when($endDate, fn (Builder $builder) => $builder->whereDate('deleted_at', '<=', $endDate->toDateString()))
            ->orderByDesc('deleted_at')
            ->get()
            ->map(fn (Blesscomn $blesscomn) => [
                'id' => $blesscomn->id,
                'id_blesscomn' => $blesscomn->id_blesscomn,
                'nama_blesscomn' => $blesscomn->nama_blesscomn,
                'wilayah_blesscomn' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
                'status_blesscomn' => $blesscomn->status_blesscomn?->value ?? $blesscomn->getRawOriginal('status_blesscomn'),
                'deleted_at' => optional($blesscomn->deleted_at)->toDateTimeString(),
                'deleted_by' => $blesscomn->deletedByUser?->name,
                'parent_blesscomn' => $blesscomn->parent?->nama_blesscomn,
            ])->values();
    }

    public function newBlesscomnReport(array $filters): Collection
    {
        [$startDate, $endDate] = $this->normalizeDateRange($filters);

        return Blesscomn::query()
            ->with(['wilayah:id,nama', 'parent:id,id_blesscomn,nama_blesscomn', 'createdByUser:id,name'])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->when($startDate, fn (Builder $builder) => $builder->whereDate('created_at', '>=', $startDate->toDateString()))
            ->when($endDate, fn (Builder $builder) => $builder->whereDate('created_at', '<=', $endDate->toDateString()))
            ->when(
                $filters['created_source'] ?? null,
                fn (Builder $builder, string $source) => $builder->where('created_source', $source),
            )
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Blesscomn $blesscomn) => [
                'id' => $blesscomn->id,
                'id_blesscomn' => $blesscomn->id_blesscomn,
                'nama_blesscomn' => $blesscomn->nama_blesscomn,
                'wilayah_blesscomn' => $blesscomn->wilayah?->nama ?? $blesscomn->wilayah_blesscomn,
                'tanggal_blesscomn_terbentuk' => optional($blesscomn->tanggal_blesscomn_terbentuk)->toDateString(),
                'created_at' => optional($blesscomn->created_at)->toDateTimeString(),
                'created_source' => $blesscomn->created_source?->value ?? $blesscomn->getRawOriginal('created_source'),
                'parent_blesscomn' => $blesscomn->parent?->nama_blesscomn,
                'created_by' => $blesscomn->createdByUser?->name,
            ])->values();
    }

    private function normalizeDateRange(array $filters): array
    {
        $startDate = ! empty($filters['start_date']) ? Carbon::parse($filters['start_date']) : null;
        $endDate = ! empty($filters['end_date']) ? Carbon::parse($filters['end_date']) : null;

        return [$startDate, $endDate];
    }

    private function applyDateRange(Builder $builder, string $column, ?Carbon $startDate, ?Carbon $endDate): Builder
    {
        return $builder
            ->when($startDate, fn (Builder $query) => $query->whereDate($column, '>=', $startDate->toDateString()))
            ->when($endDate, fn (Builder $query) => $query->whereDate($column, '<=', $endDate->toDateString()));
    }
}
