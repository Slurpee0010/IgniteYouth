<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pembimbing\StorePembimbingRequest;
use App\Http\Requests\Pembimbing\UpdatePembimbingRequest;
use App\Http\Resources\PembimbingResource;
use App\Models\Pembimbing;
use App\Services\PembimbingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PembimbingController extends Controller
{
    public function __construct(
        private readonly PembimbingService $pembimbingService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-pembimbing'), 403);

        $query = Pembimbing::query()->where(fn ($q) => $q->where('active_identity', 1)->orWhereNull('jemaat_id'))
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn,wilayah_blesscomn',
                'parent:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
            ])
            ->withCount('anakPa')
            ->search($request->string('search')->toString())
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->when($request->filled('blesscomn_id'), fn ($builder) => $builder->where('blesscomn_id', $request->integer('blesscomn_id')));

        $this->applySorting($query, $request);

        return PembimbingResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-pembimbing'), 403);

        $items = Pembimbing::query()->where(fn ($q) => $q->where('active_identity', 1)->orWhereNull('jemaat_id'))
            ->search($request->string('search')->toString())
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->when($request->filled('exclude_id'), fn ($builder) => $builder->where('id', '!=', $request->integer('exclude_id')))
            ->orderPersonal()
            ->limit($request->integer('limit', 20))
            ->get()
            ->map(fn (Pembimbing $pembimbing) => [
                'id' => $pembimbing->id,
                'label' => $pembimbing->nama,
                'nama' => $pembimbing->nama,
                'email' => $pembimbing->email,
                'wilayah_id' => $pembimbing->wilayah_id,
            ])
            ->values();

        return response()->json(['data' => $items]);
    }

    public function store(StorePembimbingRequest $request): PembimbingResource
    {
        return new PembimbingResource(
            $this->pembimbingService->create($request->validated(), $request->user()),
        );
    }

    public function show(Request $request, Pembimbing $pembimbing): PembimbingResource
    {
        abort_unless($request->user()?->can('view-pembimbing'), 403);

        return new PembimbingResource(
            $pembimbing->load([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn,wilayah_blesscomn',
                'parent:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'anakPa:id,nama,wilayah_id,pembimbing_id,jemaat_id',
                'deletedByUser:id,name',
            ])->loadCount('anakPa'),
        );
    }

    public function update(UpdatePembimbingRequest $request, Pembimbing $pembimbing): PembimbingResource
    {
        return new PembimbingResource(
            $this->pembimbingService->update($pembimbing, $request->validated(), $request->user()),
        );
    }

    public function destroy(Request $request, Pembimbing $pembimbing): JsonResponse
    {
        abort_unless($request->user()?->can('manage-pembimbing'), 403);

        $this->pembimbingService->delete($pembimbing, $request->user());

        return response()->json(status: 204);
    }

    public function deleted(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('manage-pembimbing'), 403);

        $query = Pembimbing::onlyTrashed()
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn,wilayah_blesscomn',
                'parent:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ])
            ->withCount('anakPa')
            ->search($request->string('search')->toString())
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->when($request->filled('blesscomn_id'), fn ($builder) => $builder->where('blesscomn_id', $request->integer('blesscomn_id')))
            ->orderByDesc('deleted_at');

        return PembimbingResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function restore(Request $request, int $id): PembimbingResource
    {
        abort_unless($request->user()?->can('manage-pembimbing'), 403);

        $pembimbing = Pembimbing::withTrashed()->findOrFail($id);

        return new PembimbingResource(
            $this->pembimbingService->restore($pembimbing, $request->user()),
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
