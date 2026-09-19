<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanPa\StoreLaporanPaRequest;
use App\Http\Requests\LaporanPa\UpdateLaporanPaRequest;
use App\Http\Resources\LaporanPaResource;
use App\Models\LaporanPa;
use App\Services\LaporanPaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LaporanPaController extends Controller
{
    public function __construct(
        private readonly LaporanPaService $laporanPaService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-laporan-pa'), 403);

        $query = LaporanPa::query()
            ->with([
                'wilayah:id,kode,nama',
                'pembimbing:id,nama,jemaat_id',
                'anakPa:id,nama,jemaat_id',
                'anakPas:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
            ])
            ->search($request->string('search')->toString())
            ->forWilayah($request->filled('wilayah_id') ? $request->integer('wilayah_id') : null)
            ->withinDateRange(
                $request->filled('start_date') ? $request->date('start_date')->toDateString() : null,
                $request->filled('end_date') ? $request->date('end_date')->toDateString() : null,
            )
            ->when($request->filled('pembimbing_id'), fn ($builder) => $builder->where('pembimbing_id', $request->integer('pembimbing_id')))
            ->when(
                $request->filled('anak_pa_id'),
                fn ($builder) => $builder->whereHas(
                    'anakPas',
                    fn ($relation) => $relation->whereKey($request->integer('anak_pa_id')),
                ),
            )
            ->when($request->filled('buku_id'), fn ($builder) => $builder->where('buku_id', $request->integer('buku_id')));

        $this->applySorting($query, $request);

        return LaporanPaResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function store(StoreLaporanPaRequest $request): LaporanPaResource
    {
        return new LaporanPaResource(
            $this->laporanPaService->create($request->validated(), $request->user()),
        );
    }

    public function show(Request $request, LaporanPa $laporan_pa): LaporanPaResource
    {
        abort_unless($request->user()?->can('view-laporan-pa'), 403);

        return new LaporanPaResource(
            $laporan_pa->load([
                'wilayah:id,kode,nama',
                'pembimbing:id,nama,jemaat_id',
                'anakPa:id,nama,jemaat_id',
                'anakPas:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ]),
        );
    }

    public function update(UpdateLaporanPaRequest $request, LaporanPa $laporan_pa): LaporanPaResource
    {
        return new LaporanPaResource(
            $this->laporanPaService->update($laporan_pa, $request->validated(), $request->user()),
        );
    }

    public function destroy(Request $request, LaporanPa $laporan_pa): JsonResponse
    {
        abort_unless($request->user()?->can('manage-laporan-pa'), 403);

        $this->laporanPaService->delete($laporan_pa, $request->user());

        return response()->json(status: 204);
    }

    public function deleted(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('manage-laporan-pa'), 403);

        $query = LaporanPa::onlyTrashed()
            ->with([
                'wilayah:id,kode,nama',
                'pembimbing:id,nama,jemaat_id',
                'anakPa:id,nama,jemaat_id',
                'anakPas:id,nama,jemaat_id',
                'buku:id,id_buku,nama_buku,jumlah_bab',
                'deletedByUser:id,name',
            ])
            ->search($request->string('search')->toString())
            ->forWilayah($request->filled('wilayah_id') ? $request->integer('wilayah_id') : null)
            ->orderByDesc('deleted_at');

        return LaporanPaResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function restore(Request $request, int $id): LaporanPaResource
    {
        abort_unless($request->user()?->can('manage-laporan-pa'), 403);

        $laporanPa = LaporanPa::withTrashed()->findOrFail($id);

        return new LaporanPaResource(
            $this->laporanPaService->restore($laporanPa, $request->user()),
        );
    }

    private function applySorting($query, Request $request): void
    {
        $allowed = ['tanggal_pa', 'bab', 'created_at'];
        $sortBy = $request->string('sort_by')->toString();
        $sortDirection = strtolower($request->string('sort_direction')->toString()) === 'asc' ? 'asc' : 'desc';

        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'tanggal_pa';
        }

        $query->orderBy($sortBy, $sortDirection);
    }
}
