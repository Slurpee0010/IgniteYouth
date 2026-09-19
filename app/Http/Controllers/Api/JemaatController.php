<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Jemaat\SaveJemaatRequest;
use App\Models\Blesscomn;
use App\Models\Jemaat;
use App\Models\PendingRegistration;
use App\Services\AuditLogService;
use App\Services\JemaatService;
use App\Services\MinistryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JemaatController extends Controller
{
    public function __construct(private readonly JemaatService $service) {}

    public function index(Request $request)
    {
        abort_unless($request->user()->can('view-jemaat'), 403);
        $search = trim($request->string('search')->toString());
        $query = Jemaat::with(['wilayah', 'membership.blesscomn', 'mentorship.mentor', 'postalLocation']);
        if ($request->boolean('archived')) {
            $query->onlyTrashed();
        }
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('nama_normalized', 'like', '%'.Jemaat::normalizeName($search).'%')->orWhere('nama_panggilan', 'like', "%{$search}%")->orWhere('phone_normalized', 'like', '%'.(Jemaat::normalizePhone($search) ?: $search).'%'));
        }
        $query->when($request->filled('wilayah_id'), fn ($q) => $q->where('wilayah_id', $request->integer('wilayah_id')));

        return $query->orderBy('nama')->paginate(min(100, max(1, $request->integer('per_page', 20))));
    }

    public function show(Request $request, Jemaat $jemaat)
    {
        abort_unless($request->user()->can('view-jemaat'), 403);
        $jemaat->load(['wilayah', 'postalLocation', 'membership.blesscomn', 'mentorship.mentor', 'disciples.jemaat', 'pembimbing', 'anakPa']);

        return response()->json(['data' => $jemaat, 'attendance' => $jemaat->attendances()->where('hadir', true)->with('session')->orderByDesc('ignite_session_id')->get()->sortByDesc(fn ($a) => $a->session->tanggal)->values(), 'first_recorded' => $jemaat->attendances()->where('hadir', true)->join('ignite_sessions', 'ignite_sessions.id', '=', 'ignite_attendances.ignite_session_id')->min('ignite_sessions.tanggal')]);
    }

    public function store(SaveJemaatRequest $request)
    {
        $record = $this->service->register($request->validated(), $request->user());

        return response()->json(['data' => $record, 'status' => $record instanceof PendingRegistration ? 'pending' : 'created'], $record instanceof PendingRegistration ? 202 : 201);
    }

    public function update(SaveJemaatRequest $request, Jemaat $jemaat)
    {
        return response()->json(['data' => $this->service->update($jemaat, $request->validated(), $request->user())]);
    }

    public function matches(Request $request)
    {
        abort_unless($request->user()->can('manage-jemaat'), 403);
        $matches = $this->service->matches($request->only('nama', 'nomor_wa', 'email'));
        $visible = $matches->filter(fn ($p) => $request->user()->isSuperAdmin() || $p->wilayah_id === $request->user()->wilayah_id);

        return response()->json(['data' => $visible->values(), 'has_private_matches' => $visible->count() < $matches->count()]);
    }

    public function destroy(Request $request, Jemaat $jemaat)
    {
        abort_unless($request->user()->can('manage-jemaat'), 403);
        DB::transaction(function () use ($request, $jemaat) {
            app(MinistryService::class)->lock();
            $jemaat = Jemaat::findOrFail($jemaat->id);
            abort_if($jemaat->membership()->exists() || $jemaat->mentorship()->exists() || $jemaat->disciples()->exists() || $jemaat->pembimbing()->exists() || $jemaat->anakPa()->exists(), 422, 'Akhiri keanggotaan dan nonaktifkan peran PA sebelum mengarsipkan jemaat.');
            $jemaat->delete();
            app(AuditLogService::class)->record($request->user(), 'jemaat', 'archived', $jemaat);
        });

        return response()->noContent();
    }

    public function restore(Request $request, int $id)
    {
        abort_unless($request->user()->can('manage-jemaat'), 403);
        $person = Jemaat::withTrashed()->findOrFail($id);
        $person->restore();
        app(AuditLogService::class)->record($request->user(), 'jemaat', 'restored', $person);

        return response()->json(['data' => $person]);
    }

    public function transfer(Request $request, Jemaat $jemaat)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $data = $request->validate(['wilayah_id' => 'required|integer|exists:wilayahs,id', 'end_affiliations' => 'required|accepted']);

        return response()->json(['data' => $this->service->transfer($jemaat, $data['wilayah_id'], $request->user())]);
    }

    public function members(Request $request, Blesscomn $blesscomn)
    {
        abort_unless($request->user()->can('view-blesscomns'), 403);

        return response()->json(['data' => $blesscomn->memberships()->where('active', 1)->whereHas('jemaat')->with('jemaat')->get()]);
    }

    public function assignMember(Request $request, Blesscomn $blesscomn)
    {
        abort_unless($request->user()->can('manage-blesscomns'), 403);
        $data = $request->validate(['jemaat_id' => 'required|integer', 'peran' => 'required|in:anggota,ketua,asisten', 'remove' => 'sometimes|boolean']);
        $person = Jemaat::findOrFail($data['jemaat_id']);
        if ($request->boolean('remove')) {
            abort_unless($person->membership?->blesscomn_id === $blesscomn->id, 422);
        }
        app(MinistryService::class)->membership($person, $request->boolean('remove') ? null : $blesscomn->id, $data['peran'], $request->user());

        return $this->members($request, $blesscomn);
    }
}
