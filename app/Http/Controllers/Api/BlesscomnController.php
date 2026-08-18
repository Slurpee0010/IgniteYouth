<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Blesscomn\StoreBlesscomnRequest;
use App\Http\Requests\Blesscomn\UpdateBlesscomnRequest;
use App\Http\Resources\BlesscomnResource;
use App\Models\Blesscomn;
use App\Services\BlesscomnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BlesscomnController extends Controller
{
    public function __construct(
        private readonly BlesscomnService $blesscomnService,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-blesscomns'), 403);

        $query = Blesscomn::query()
            ->with([
                'wilayah:id,kode,nama',
                'parent:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'parent.wilayah:id,kode,nama',
                'createdByUser:id,name',
            ])
            ->withCount('children')
            ->when($request->filled('search'), function ($builder) use ($request) {
                $search = $request->string('search')->toString();

                $builder->where(function ($nested) use ($search) {
                    $nested
                        ->where('id_blesscomn', 'like', "%{$search}%")
                        ->orWhere('nama_blesscomn', 'like', "%{$search}%")
                        ->orWhere('wilayah_blesscomn', 'like', "%{$search}%")
                        ->orWhere('ketua_blesscomn', 'like', "%{$search}%")
                        ->orWhereHas('wilayah', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('status_blesscomn'), fn ($builder) => $builder->where('status_blesscomn', $request->string('status_blesscomn')->toString()))
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->orderByDesc('created_at');

        return BlesscomnResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function store(StoreBlesscomnRequest $request): BlesscomnResource
    {
        $blesscomn = $this->blesscomnService->create($request->validated(), $request->user());

        return new BlesscomnResource(
            $blesscomn->load([
                'wilayah:id,kode,nama',
                'parent:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'parent.wilayah:id,kode,nama',
                'createdByUser:id,name',
            ]),
        );
    }

    public function show(Request $request, Blesscomn $blesscomn): BlesscomnResource
    {
        abort_unless($request->user()?->can('view-blesscomns'), 403);

        return new BlesscomnResource(
            $blesscomn->load([
                'wilayah:id,kode,nama',
                'parent:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'parent.wilayah:id,kode,nama',
                'createdByUser:id,name',
                'deletedByUser:id,name',
            ])
                ->loadCount('children'),
        );
    }

    public function update(UpdateBlesscomnRequest $request, Blesscomn $blesscomn): BlesscomnResource
    {
        $updated = $this->blesscomnService->update($blesscomn, $request->validated(), $request->user());

        return new BlesscomnResource(
            $updated->load([
                'wilayah:id,kode,nama',
                'parent:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'parent.wilayah:id,kode,nama',
                'createdByUser:id,name',
                'deletedByUser:id,name',
            ])
                ->loadCount('children'),
        );
    }

    public function destroy(Request $request, Blesscomn $blesscomn): JsonResponse
    {
        abort_unless($request->user()?->can('manage-blesscomns'), 403);

        $this->blesscomnService->delete($blesscomn, $request->user());

        return response()->json(status: 204);
    }

    public function deleted(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('manage-blesscomns'), 403);

        $query = Blesscomn::onlyTrashed()
            ->with([
                'wilayah:id,kode,nama',
                'parent:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'parent.wilayah:id,kode,nama',
                'deletedByUser:id,name',
            ])
            ->when($request->filled('search'), function ($builder) use ($request) {
                $search = $request->string('search')->toString();

                $builder->where(function ($nested) use ($search) {
                    $nested
                        ->where('id_blesscomn', 'like', "%{$search}%")
                        ->orWhere('nama_blesscomn', 'like', "%{$search}%")
                        ->orWhere('wilayah_blesscomn', 'like', "%{$search}%")
                        ->orWhereHas('wilayah', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->orderByDesc('deleted_at');

        return BlesscomnResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function restore(Request $request, int $id): BlesscomnResource
    {
        abort_unless($request->user()?->can('manage-blesscomns'), 403);

        $blesscomn = Blesscomn::withTrashed()->findOrFail($id);
        $restored = $this->blesscomnService->restore($blesscomn, $request->user());

        return new BlesscomnResource(
            $restored->load([
                'wilayah:id,kode,nama',
                'parent:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'parent.wilayah:id,kode,nama',
                'createdByUser:id,name',
            ])
                ->loadCount('children'),
        );
    }
}
