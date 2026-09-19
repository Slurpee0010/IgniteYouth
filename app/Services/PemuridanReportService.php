<?php

namespace App\Services;

use App\Models\AnakPa;
use App\Models\LaporanPa;
use App\Models\Pembimbing;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class PemuridanReportService
{
    public function index(array $filters): array
    {
        [$startDate, $endDate] = $this->normalizeDateRange(
            $filters,
            (int) config('igniteyouth.discipleship_reporting.default_period_days', 90),
        );
        [$newRangeStart, $newRangeEnd] = $this->normalizeDateRange(
            $filters,
            (int) config('igniteyouth.discipleship_reporting.new_range_days', 365),
        );

        return [
            'meta' => [
                'period' => [
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'label' => $this->formatPeriod($startDate, $endDate),
                ],
                'new_range_period' => [
                    'start_date' => $newRangeStart->toDateString(),
                    'end_date' => $newRangeEnd->toDateString(),
                    'label' => $this->formatPeriod($newRangeStart, $newRangeEnd),
                ],
                'thresholds' => [
                    'window_days' => (int) config('igniteyouth.discipleship_reporting.activity_window_days', 90),
                    'active_min_reports' => (int) config('igniteyouth.discipleship_reporting.active_min_reports', 4),
                    'less_active_min_reports' => (int) config('igniteyouth.discipleship_reporting.less_active_min_reports', 1),
                    'less_active_max_reports' => (int) config('igniteyouth.discipleship_reporting.less_active_max_reports', 3),
                ],
            ],
            'frequency' => $this->frequencyReport($filters, $startDate, $endDate),
            'new_children' => $this->newChildrenReport($filters, $startDate, $endDate),
            'most_diligent' => $this->mostDiligentReport($filters, $startDate, $endDate),
            'most_children' => $this->mostChildrenReport($filters),
            'activity_status' => $this->activityStatusReport($filters),
            'deleted' => $this->deletedReport($filters),
            'new_range' => $this->newRangeReport($filters, $newRangeStart, $newRangeEnd),
            'mentor_chain' => $this->mentorChainReport($filters),
        ];
    }

    private function frequencyReport(array $filters, Carbon $startDate, Carbon $endDate): array
    {
        return Pembimbing::query()
            ->with('wilayah:id,nama')
            ->withCount('anakPa')
            ->withCount([
                'laporanPa as jumlah_laporan' => fn (Builder $builder) => $builder
                    ->withinDateRange($startDate->toDateString(), $endDate->toDateString()),
            ])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('jumlah_laporan')
            ->orderBy('nama')
            ->get()
            ->map(fn (Pembimbing $pembimbing) => [
                'id' => $pembimbing->id,
                'nama_pembimbing' => $pembimbing->nama,
                'wilayah' => $pembimbing->wilayah?->nama,
                'jumlah_laporan' => (int) $pembimbing->jumlah_laporan,
                'jumlah_anak_pa' => (int) $pembimbing->anak_pa_count,
                'periode' => $this->formatPeriod($startDate, $endDate),
            ])
            ->values()
            ->all();
    }

    private function newChildrenReport(array $filters, Carbon $startDate, Carbon $endDate): array
    {
        return Pembimbing::query()
            ->with('wilayah:id,nama')
            ->withCount([
                'anakPa as jumlah_anak_pa_baru' => fn (Builder $builder) => $builder
                    ->whereBetween('created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()]),
            ])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('jumlah_anak_pa_baru')
            ->orderBy('nama')
            ->get()
            ->filter(fn (Pembimbing $pembimbing) => $pembimbing->jumlah_anak_pa_baru > 0)
            ->map(fn (Pembimbing $pembimbing) => [
                'id' => $pembimbing->id,
                'nama_pembimbing' => $pembimbing->nama,
                'wilayah' => $pembimbing->wilayah?->nama,
                'jumlah_anak_pa_baru' => (int) $pembimbing->jumlah_anak_pa_baru,
                'periode' => $this->formatPeriod($startDate, $endDate),
            ])
            ->values()
            ->all();
    }

    private function mostDiligentReport(array $filters, Carbon $startDate, Carbon $endDate): array
    {
        return Pembimbing::query()
            ->with('wilayah:id,nama')
            ->withCount([
                'laporanPa as total_laporan' => fn (Builder $builder) => $builder
                    ->withinDateRange($startDate->toDateString(), $endDate->toDateString()),
            ])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('total_laporan')
            ->orderBy('nama')
            ->get()
            ->values()
            ->map(fn (Pembimbing $pembimbing, int $index) => [
                'ranking' => $index + 1,
                'id' => $pembimbing->id,
                'nama_pembimbing' => $pembimbing->nama,
                'wilayah' => $pembimbing->wilayah?->nama,
                'total_laporan' => (int) $pembimbing->total_laporan,
            ])
            ->all();
    }

    private function mostChildrenReport(array $filters): array
    {
        return Pembimbing::query()
            ->with('wilayah:id,nama')
            ->withCount('anakPa')
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('anak_pa_count')
            ->orderBy('nama')
            ->get()
            ->map(fn (Pembimbing $pembimbing) => [
                'id' => $pembimbing->id,
                'nama_pembimbing' => $pembimbing->nama,
                'wilayah' => $pembimbing->wilayah?->nama,
                'jumlah_anak_pa' => (int) $pembimbing->anak_pa_count,
            ])
            ->values()
            ->all();
    }

    private function activityStatusReport(array $filters): array
    {
        $windowDays = (int) config('igniteyouth.discipleship_reporting.activity_window_days', 90);
        $activeMin = (int) config('igniteyouth.discipleship_reporting.active_min_reports', 4);
        $lessActiveMin = (int) config('igniteyouth.discipleship_reporting.less_active_min_reports', 1);
        $lessActiveMax = (int) config('igniteyouth.discipleship_reporting.less_active_max_reports', 3);
        $startDate = now()->copy()->subDays($windowDays)->toDateString();
        $endDate = now()->toDateString();

        $items = Pembimbing::query()
            ->with('wilayah:id,nama')
            ->withCount([
                'laporanPa as total_laporan' => fn (Builder $builder) => $builder->withinDateRange($startDate, $endDate),
            ])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderBy('nama')
            ->get()
            ->map(function (Pembimbing $pembimbing) use ($activeMin, $lessActiveMax, $lessActiveMin, $windowDays) {
                $count = (int) $pembimbing->total_laporan;
                $category = 'inactive';

                if ($count >= $activeMin) {
                    $category = 'active';
                } elseif ($count >= $lessActiveMin && $count <= $lessActiveMax) {
                    $category = 'less_active';
                }

                return [
                    'id' => $pembimbing->id,
                    'nama_pembimbing' => $pembimbing->nama,
                    'wilayah' => $pembimbing->wilayah?->nama,
                    'total_laporan' => $count,
                    'kategori' => $category,
                    'window_days' => $windowDays,
                ];
            })
            ->values();

        return [
            'summary' => [
                'active' => $items->where('kategori', 'active')->count(),
                'less_active' => $items->where('kategori', 'less_active')->count(),
                'inactive' => $items->where('kategori', 'inactive')->count(),
            ],
            'items' => $items->all(),
        ];
    }

    private function deletedReport(array $filters): array
    {
        $deletedPembimbing = Pembimbing::onlyTrashed()
            ->with(['wilayah:id,nama', 'parent:id,nama,jemaat_id', 'deletedByUser:id,name'])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('deleted_at')
            ->get()
            ->map(fn (Pembimbing $pembimbing) => [
                'id' => $pembimbing->id,
                'nama' => $pembimbing->nama,
                'wilayah' => $pembimbing->wilayah?->nama,
                'mentor' => $pembimbing->parent?->nama,
                'deleted_at' => optional($pembimbing->deleted_at)->toDateTimeString(),
                'deleted_by' => $pembimbing->deletedByUser?->name,
            ])
            ->values()
            ->all();

        $deletedAnakPa = AnakPa::onlyTrashed()
            ->with(['wilayah:id,nama', 'pembimbing:id,nama,jemaat_id', 'deletedByUser:id,name'])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('deleted_at')
            ->get()
            ->map(fn (AnakPa $anakPa) => [
                'id' => $anakPa->id,
                'nama' => $anakPa->nama,
                'wilayah' => $anakPa->wilayah?->nama,
                'pembimbing' => $anakPa->pembimbing?->nama,
                'deleted_at' => optional($anakPa->deleted_at)->toDateTimeString(),
                'deleted_by' => $anakPa->deletedByUser?->name,
            ])
            ->values()
            ->all();

        $deletedLaporan = LaporanPa::onlyTrashed()
            ->with(['wilayah:id,nama', 'pembimbing:id,nama,jemaat_id', 'anakPa:id,nama,jemaat_id', 'anakPas:id,nama,jemaat_id', 'buku:id,nama_buku', 'deletedByUser:id,name'])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('deleted_at')
            ->get()
            ->map(fn (LaporanPa $laporanPa) => [
                'id' => $laporanPa->id,
                'wilayah' => $laporanPa->wilayah?->nama,
                'pembimbing' => $laporanPa->pembimbing?->nama,
                'anak_pa' => $this->formatAnakPaNames($laporanPa),
                'buku' => $laporanPa->buku?->nama_buku,
                'tanggal_pa' => optional($laporanPa->tanggal_pa)->toDateString(),
                'deleted_at' => optional($laporanPa->deleted_at)->toDateTimeString(),
                'deleted_by' => $laporanPa->deletedByUser?->name,
            ])
            ->values()
            ->all();

        return [
            'pembimbing' => $deletedPembimbing,
            'anak_pa' => $deletedAnakPa,
            'laporan_pa' => $deletedLaporan,
        ];
    }

    private function newRangeReport(array $filters, Carbon $startDate, Carbon $endDate): array
    {
        $pembimbingBaru = Pembimbing::query()
            ->with('wilayah:id,nama')
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->whereBetween('created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Pembimbing $pembimbing) => [
                'id' => $pembimbing->id,
                'nama' => $pembimbing->nama,
                'wilayah' => $pembimbing->wilayah?->nama,
                'created_at' => optional($pembimbing->created_at)->toDateTimeString(),
            ])
            ->values();

        $anakPaBaru = AnakPa::query()
            ->with(['wilayah:id,nama', 'pembimbing:id,nama,jemaat_id'])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->whereBetween('created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (AnakPa $anakPa) => [
                'id' => $anakPa->id,
                'nama' => $anakPa->nama,
                'wilayah' => $anakPa->wilayah?->nama,
                'pembimbing' => $anakPa->pembimbing?->nama,
                'created_at' => optional($anakPa->created_at)->toDateTimeString(),
            ])
            ->values();

        $relasiBaru = $anakPaBaru
            ->filter(fn (array $item) => ! empty($item['pembimbing']))
            ->values();

        $laporanBaru = LaporanPa::query()
            ->with(['wilayah:id,nama', 'pembimbing:id,nama,jemaat_id', 'anakPa:id,nama,jemaat_id', 'anakPas:id,nama,jemaat_id'])
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->whereBetween('created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (LaporanPa $laporanPa) => [
                'id' => $laporanPa->id,
                'wilayah' => $laporanPa->wilayah?->nama,
                'pembimbing' => $laporanPa->pembimbing?->nama,
                'anak_pa' => $this->formatAnakPaNames($laporanPa),
                'tanggal_pa' => optional($laporanPa->tanggal_pa)->toDateString(),
                'created_at' => optional($laporanPa->created_at)->toDateTimeString(),
            ])
            ->values();

        return [
            'summary' => [
                'pembimbing_baru' => $pembimbingBaru->count(),
                'anak_pa_baru' => $anakPaBaru->count(),
                'relasi_pemuridan_baru' => $relasiBaru->count(),
                'laporan_pa_baru' => $laporanBaru->count(),
            ],
            'pembimbing_baru' => $pembimbingBaru->all(),
            'anak_pa_baru' => $anakPaBaru->all(),
            'relasi_pemuridan_baru' => $relasiBaru->all(),
            'laporan_pa_baru' => $laporanBaru->all(),
        ];
    }

    private function mentorChainReport(array $filters): array
    {
        return Pembimbing::query()
            ->with(['wilayah:id,nama', 'parent:id,nama,jemaat_id'])
            ->withCount('anakPa')
            ->when($filters['wilayah_id'] ?? null, fn (Builder $builder, $wilayahId) => $builder->where('wilayah_id', (int) $wilayahId))
            ->orderByDesc('anak_pa_count')
            ->orderBy('nama')
            ->get()
            ->map(fn (Pembimbing $pembimbing) => [
                'id' => $pembimbing->id,
                'nama_pembimbing' => $pembimbing->nama,
                'mentor' => $pembimbing->parent?->nama,
                'wilayah' => $pembimbing->wilayah?->nama,
                'jumlah_anak_pa_langsung' => (int) $pembimbing->anak_pa_count,
            ])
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
