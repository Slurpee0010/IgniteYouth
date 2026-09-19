<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Deliberately global aggregates. Never returns identities, names or contact information. */
class IgniteAnalyticsService
{
    public function summarize(string $start, string $end, ?int $region = null): array
    {
        $from = CarbonImmutable::parse($start, 'Asia/Jakarta');
        $to = CarbonImmutable::parse($end, 'Asia/Jakarta');
        $previousEnd = $from->subDay();
        $previousStart = $from->subDays($from->diffInDays($to) + 1);
        if ($from->day === 1 && $to->isLastOfMonth() && $from->isSameMonth($to)) {
            $previousStart = $from->subMonthNoOverflow();
        }
        if ($from->format('m-d') === '01-01' && $to->format('m-d') === '12-31' && $from->year === $to->year) {
            $previousStart = $from->subYear();
        }
        $current = $this->period($start, $end, $region);
        $previous = $this->period($previousStart->toDateString(), $previousEnd->toDateString(), $region);
        $avg = $current['completed_services'] ? $current['visits'] / $current['completed_services'] : null;
        $prev = $previous['completed_services'] ? $previous['visits'] / $previous['completed_services'] : null;

        return $current + ['start' => $start, 'end' => $end, 'previous_start' => $previousStart->toDateString(), 'previous_end' => $previousEnd->toDateString(), 'previous_average' => $previous['average'], 'growth_percent' => $avg !== null && $prev > 0 ? round(($avg - $prev) / $prev * 100, 1) : null];
    }

    private function period(string $start, string $end, ?int $region): array
    {
        $sessions = DB::table('ignite_sessions')->whereBetween('tanggal', [$start, $end])->orderBy('tanggal')->get();
        $submissions = DB::table('ignite_submissions')->whereIn('ignite_session_id', $sessions->pluck('id'))->when($region, fn ($q) => $q->where('wilayah_id', $region))->get()->groupBy('ignite_session_id');
        $complete = $sessions->filter(fn ($s) => isset($submissions[$s->id]) && $submissions[$s->id]->isNotEmpty() && $submissions[$s->id]->every(fn ($r) => $r->completed_at !== null))->pluck('id');
        $attendance = DB::table('ignite_attendances')->whereIn('ignite_session_id', $sessions->pluck('id'))->where('hadir', true)->when($region, fn ($q) => $q->where('wilayah_id', $region));
        $rows = (clone $attendance)->whereIn('ignite_session_id', $complete)->get();
        $counts = (clone $attendance)->selectRaw('ignite_session_id, COUNT(*) AS total')->groupBy('ignite_session_id')->pluck('total', 'ignite_session_id');
        $unique = $rows->pluck('jemaat_id')->unique();
        $dates = DB::table('jemaat')->whereIn('id', $unique)->whereNotNull('tanggal_lahir')->pluck('tanggal_lahir');
        $periodEnd = CarbonImmutable::parse($end, 'Asia/Jakarta');
        $ages = $dates->filter(fn ($d) => $d <= $end)->map(fn ($d) => CarbonImmutable::parse($d, 'Asia/Jakarta')->diffInYears($periodEnd));
        $groups = ['0–12' => 0, '13–17' => 0, '18–24' => 0, '25–34' => 0, '35+' => 0];
        foreach ($ages as $age) {
            $groups[$age <= 12 ? '0–12' : ($age <= 17 ? '13–17' : ($age <= 24 ? '18–24' : ($age <= 34 ? '25–34' : '35+')))]++;
        }
        $regions = DB::table('wilayahs')->pluck('nama', 'id');
        $locations = DB::table('postal_locations')->whereIn('id', $rows->pluck('postal_location_id')->filter()->unique())->get()->keyBy('id');
        $domicile = $rows->groupBy(fn ($r) => isset($locations[$r->postal_location_id]) ? $locations[$r->postal_location_id]->kota_kabupaten : 'Belum diketahui')->map(fn ($v, $k) => ['label' => $k, 'value' => $v->count()])->values();
        $pending = DB::table('ignite_pending_attendances AS a')->join('pending_registrations AS p', 'p.id', '=', 'a.pending_registration_id')->where('p.status', 'pending')->where('a.hadir', true)->whereIn('a.ignite_session_id', $sessions->pluck('id'))->when($region, fn ($q) => $q->where('p.wilayah_id', $region))->count();

        return ['visits' => $rows->count(), 'unique_attendees' => $unique->count(), 'completed_services' => $complete->count(), 'incomplete_services' => $sessions->count() - $complete->count(), 'incomplete_visits' => $counts->sum() - $rows->count(), 'pending_visits' => $pending, 'average' => $complete->count() ? round($rows->count() / $complete->count(), 1) : null,
            'average_age' => $ages->count() ? round($ages->avg(), 1) : null, 'known_age_count' => $ages->count(), 'age_coverage_percent' => $unique->count() ? round($ages->count() / $unique->count() * 100, 1) : 0,
            'trend' => $sessions->map(fn ($s) => ['tanggal' => $s->tanggal, 'value' => (int) ($counts[$s->id] ?? 0), 'completed' => $complete->contains($s->id)])->values(),
            'wilayah' => $rows->groupBy('wilayah_id')->map(fn ($v, $k) => ['label' => $regions[$k] ?? 'Tidak diketahui', 'value' => $v->count()])->values(),
            'age' => collect($groups)->map(fn ($v, $k) => ['label' => $k, 'value' => $v])->values(), 'domicile' => $domicile];
    }
}
