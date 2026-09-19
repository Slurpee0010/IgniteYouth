<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnakPa\StoreAnakPaRequest;
use App\Http\Requests\AnakPa\UpdateAnakPaRequest;
use App\Http\Resources\AnakPaResource;
use App\Models\AnakPa;
use App\Services\AnakPaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AnakPaController extends Controller
{
    public function __construct(
        private readonly AnakPaService $anakPaService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-anak-pa'), 403);

        $query = AnakPa::query()->where(fn ($q) => $q->where('active_identity', 1)->orWhereNull('jemaat_id'))
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn',
                'pembimbing:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
            ])
            ->search($request->string('search')->toString())
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->when($request->filled('blesscomn_id'), fn ($builder) => $builder->where('blesscomn_id', $request->integer('blesscomn_id')))
            ->when($request->filled('pembimbing_id'), fn ($builder) => $builder->where('pembimbing_id', $request->integer('pembimbing_id')));

        $this->applySorting($query, $request);

        return AnakPaResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-anak-pa'), 403);

        $items = AnakPa::query()->where(fn ($q) => $q->where('active_identity', 1)->orWhereNull('jemaat_id'))
            ->search($request->string('search')->toString())
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->when($request->filled('pembimbing_id'), fn ($builder) => $builder->where('pembimbing_id', $request->integer('pembimbing_id')))
            ->orderPersonal()
            ->limit($request->integer('limit', 20))
            ->get()
            ->map(fn (AnakPa $anakPa) => [
                'id' => $anakPa->id,
                'label' => $anakPa->nama,
                'nama' => $anakPa->nama,
                'wilayah_id' => $anakPa->wilayah_id,
                'pembimbing_id' => $anakPa->pembimbing_id,
            ])
            ->values();

        return response()->json(['data' => $items]);
    }

    public function store(StoreAnakPaRequest $request): AnakPaResource
    {
        return new AnakPaResource(
            $this->anakPaService->create($request->validated(), $request->user()),
        );
    }

    public function show(Request $request, AnakPa $anak_pa): AnakPaResource
    {
        abort_unless($request->user()?->can('view-anak-pa'), 403);

        return new AnakPaResource(
            $anak_pa->load([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn',
                'pembimbing:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ]),
        );
    }

    public function update(UpdateAnakPaRequest $request, AnakPa $anak_pa): AnakPaResource
    {
        return new AnakPaResource(
            $this->anakPaService->update($anak_pa, $request->validated(), $request->user()),
        );
    }

    public function destroy(Request $request, AnakPa $anak_pa): JsonResponse
    {
        abort_unless($request->user()?->can('manage-anak-pa'), 403);

        $this->anakPaService->delete($anak_pa, $request->user());

        return response()->json(status: 204);
    }

    public function deleted(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('manage-anak-pa'), 403);

        $query = AnakPa::onlyTrashed()
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn',
                'pembimbing:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ])
            ->search($request->string('search')->toString())
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->when($request->filled('blesscomn_id'), fn ($builder) => $builder->where('blesscomn_id', $request->integer('blesscomn_id')))
            ->when($request->filled('pembimbing_id'), fn ($builder) => $builder->where('pembimbing_id', $request->integer('pembimbing_id')))
            ->orderByDesc('deleted_at');

        return AnakPaResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function restore(Request $request, int $id): AnakPaResource
    {
        abort_unless($request->user()?->can('manage-anak-pa'), 403);

        $anakPa = AnakPa::withTrashed()->findOrFail($id);

        return new AnakPaResource(
            $this->anakPaService->restore($anakPa, $request->user()),
        );
    }

    private function applySorting($query, Request $request): void
    {
        $allowed = ['nama', 'email', 'nomor_wa', 'created_at'];
        $sortBy = $request->string('sort_by')->toString();
        $sortDirection = strtolower($request->string('sort_direction')->toString()) === 'desc' ? 'desc' : 'asc';

        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'nama';
        }

        $query->orderPersonal($sortBy, $sortDirection);
    }
}
