<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Buku\StoreBukuRequest;
use App\Http\Requests\Buku\UpdateBukuRequest;
use App\Http\Resources\BukuResource;
use App\Models\Buku;
use App\Services\BukuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BukuController extends Controller
{
    public function __construct(
        private readonly BukuService $bukuService,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-books'), 403);

        $query = Buku::query()
            ->with('deletedByUser:id,name')
            ->search($request->string('search')->toString())
            ->when($request->filled('jenis_buku'), fn ($builder) => $builder->where('jenis_buku', $request->string('jenis_buku')->toString()));

        $this->applySorting($query, $request);

        return BukuResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function store(StoreBukuRequest $request): JsonResponse
    {
        return (new BukuResource(
            $this->bukuService->create($request->validated(), $request->user()),
        ))->response()->setStatusCode(200);
    }

    public function show(Request $request, Buku $buku): BukuResource
    {
        abort_unless($request->user()?->can('view-books'), 403);

        return new BukuResource($buku->load('deletedByUser:id,name'));
    }

    public function update(UpdateBukuRequest $request, Buku $buku): BukuResource
    {
        return new BukuResource(
            $this->bukuService->update($buku, $request->validated(), $request->user()),
        );
    }

    public function destroy(Request $request, Buku $buku): JsonResponse
    {
        abort_unless($request->user()?->can('manage-books'), 403);

        $this->bukuService->delete($buku, $request->user());

        return response()->json(status: 204);
    }

    public function deleted(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('manage-books'), 403);

        $query = Buku::onlyTrashed()
            ->with('deletedByUser:id,name')
            ->search($request->string('search')->toString())
            ->when($request->filled('jenis_buku'), fn ($builder) => $builder->where('jenis_buku', $request->string('jenis_buku')->toString()))
            ->orderByDesc('deleted_at');

        return BukuResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function restore(Request $request, int $id): BukuResource
    {
        abort_unless($request->user()?->can('manage-books'), 403);

        $buku = Buku::withTrashed()->findOrFail($id);

        return new BukuResource(
            $this->bukuService->restore($buku, $request->user()),
        );
    }

    private function applySorting($query, Request $request): void
    {
        $allowed = ['id_buku', 'nama_buku', 'jenis_buku', 'jumlah_bab', 'created_at'];
        $sortBy = $request->string('sort_by')->toString();
        $sortDirection = strtolower($request->string('sort_direction')->toString()) === 'asc' ? 'asc' : 'desc';

        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'created_at';
        }

        $query->orderBy($sortBy, $sortDirection);
    }
}
