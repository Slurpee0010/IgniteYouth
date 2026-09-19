<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IgniteSession;
use App\Models\Jemaat;
use App\Models\PendingRegistration;
use App\Services\AuditLogService;
use App\Services\IgniteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IgniteController extends Controller
{
    public function __construct(private readonly IgniteService $service) {}

    public function index(Request $r)
    {
        abort_unless($r->user()->can('view-ignite'), 403);
        $r->validate(['tanggal' => 'nullable|date_format:Y-m-d']);

        return IgniteSession::when($r->filled('tanggal'), fn ($q) => $q->where('tanggal', $r->input('tanggal')))->orderByDesc('tanggal')->paginate(50);
    }

    public function store(Request $r)
    {
        abort_unless($r->user()->can('manage-ignite'), 403);
        $d = $r->validate(['wilayah_id' => 'nullable|integer|exists:wilayahs,id', 'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString()]);

        return response()->json(['data' => $this->service->open($d['tanggal'], $r->user()->isSuperAdmin() ? ($d['wilayah_id'] ?? null) : $r->user()->wilayah_id)]);
    }

    public function update(Request $r, IgniteSession $session)
    {
        abort_unless($r->user()->isSuperAdmin(), 403);
        $d = $r->validate(['nama' => 'required|string|max:255']);
        $old = $session->toArray();
        $session->update($d);
        app(AuditLogService::class)->record($r->user(), 'ignite', 'session_updated', $session, $old, $session->toArray());

        return response()->json(['data' => $session]);
    }

    public function roster(Request $r, IgniteSession $session)
    {
        abort_unless($r->user()->can('view-ignite'), 403);
        $r->validate(['filter' => 'nullable|in:semua,hadir,belum', 'wilayah_id' => 'nullable|integer|exists:wilayahs,id', 'per_page' => 'nullable|integer|min:1|max:100']);
        $region = $r->user()->isSuperAdmin() ? $r->integer('wilayah_id') : $r->user()->wilayah_id;
        $q = Jemaat::withTrashed()->where(fn ($q) => $q->whereNull('deleted_at')->orWhereHas('attendances', fn ($a) => $a->where('ignite_session_id', $session->id)))->with(['wilayah', 'attendances' => fn ($a) => $a->where('ignite_session_id', $session->id)]);
        if ($region) {
            $q->where('wilayah_id', $region);
        }
        if ($r->filled('search')) {
            $q->where('nama_normalized', 'like', '%'.Jemaat::normalizeName($r->string('search')).'%');
        }
        $present = fn ($a) => $a->where('ignite_session_id', $session->id)->where('hadir', true);
        if ($r->input('filter') === 'hadir') {
            $q->whereHas('attendances', $present);
        }
        if ($r->input('filter') === 'belum') {
            $q->whereDoesntHave('attendances', $present);
        }
        $pending = PendingRegistration::where('status', 'pending')->when($region, fn ($q) => $q->where('wilayah_id', $region))->get()->map(function ($p) use ($session) {
            return ['id' => $p->id, 'profile' => $p->profile, 'attendance' => DB::table('ignite_pending_attendances')->where('ignite_session_id', $session->id)->where('pending_registration_id', $p->id)->first()];
        });

        return response()->json(['session' => $session, 'people' => $q->orderBy('nama')->paginate($r->integer('per_page', 50)), 'pending' => $pending, 'submission' => $region ? DB::table('ignite_submissions')->where('ignite_session_id', $session->id)->where('wilayah_id', $region)->first() : null]);
    }

    public function attendance(Request $r, IgniteSession $session, Jemaat $jemaat)
    {
        abort_unless($r->user()->can('view-ignite'), 403);

        return response()->json(['data' => $jemaat->attendances()->where('ignite_session_id', $session->id)->first()]);
    }

    public function mark(Request $r, IgniteSession $session)
    {
        abort_unless($r->user()->can('manage-ignite'), 403);
        $d = $r->validate(['jemaat_id' => 'required|integer', 'hadir' => 'required|boolean', 'version' => 'required|integer|min:0']);

        return response()->json(['data' => $this->service->mark($session, Jemaat::withTrashed()->findOrFail($d['jemaat_id']), $d['hadir'], $d['version'], $r->user())]);
    }

    public function markPending(Request $r, IgniteSession $session)
    {
        abort_unless($r->user()->can('manage-ignite'), 403);
        $d = $r->validate(['pending_registration_id' => 'required|integer', 'hadir' => 'required|boolean', 'version' => 'required|integer|min:0']);

        return response()->json(['data' => $this->service->markPending($session, PendingRegistration::findOrFail($d['pending_registration_id']), $d['hadir'], $d['version'], $r->user())]);
    }

    public function complete(Request $r, IgniteSession $session)
    {
        abort_unless($r->user()->can('manage-ignite'), 403);
        $d = $r->validate(['wilayah_id' => 'required|integer|exists:wilayahs,id', 'revision' => 'required|integer|min:0']);

        return response()->json(['data' => $this->service->complete($session, $d['wilayah_id'], $d['revision'], $r->user())]);
    }

    public function pending(Request $r)
    {
        abort_unless($r->user()->can('reconcile-jemaat'), 403);
        $rows = PendingRegistration::where('status', 'pending')->orderBy('id')->get();

        return response()->json(['data' => $rows->map(fn ($p) => $p->toArray() + ['candidates' => Jemaat::withTrashed()->with('wilayah')->whereIn('id', $p->candidate_ids)->get()])]);
    }

    public function resolve(Request $r, PendingRegistration $pending)
    {
        abort_unless($r->user()->can('reconcile-jemaat'), 403);
        $d = $r->validate(['jemaat_id' => 'present|nullable|integer|exists:jemaat,id', 'confirmed' => 'required|accepted']);

        return response()->json(['data' => $this->service->resolve($pending, $d['jemaat_id'], $r->user())]);
    }
}
