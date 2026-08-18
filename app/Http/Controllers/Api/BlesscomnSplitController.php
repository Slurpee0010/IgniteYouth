<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Split\StoreBlesscomnSplitRequest;
use App\Http\Resources\BlesscomnSplitResource;
use App\Models\BlesscomnSplit;
use App\Services\BlesscomnSplitService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BlesscomnSplitController extends Controller
{
    public function __construct(
        private readonly BlesscomnSplitService $blesscomnSplitService,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-splits'), 403);

        $query = BlesscomnSplit::query()
            ->with([
                'wilayah:id,kode,nama',
                'sourceBlesscomn:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'sourceBlesscomn.wilayah:id,kode,nama',
                'newBlesscomn:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'newBlesscomn.wilayah:id,kode,nama',
                'creator:id,name',
            ])
            ->when($request->filled('search'), function ($builder) use ($request) {
                $search = $request->string('search')->toString();

                $builder->where(function ($nested) use ($search) {
                    $nested
                        ->where('nama_blesscomn_baru', 'like', "%{$search}%")
                        ->orWhereHas('sourceBlesscomn', fn ($query) => $query->where('nama_blesscomn', 'like', "%{$search}%"))
                        ->orWhereHas('wilayah', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->when($request->filled('start_date'), fn ($builder) => $builder->whereDate('created_at', '>=', $request->date('start_date')->toDateString()))
            ->when($request->filled('end_date'), fn ($builder) => $builder->whereDate('created_at', '<=', $request->date('end_date')->toDateString()))
            ->orderByDesc('created_at');

        return BlesscomnSplitResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function store(StoreBlesscomnSplitRequest $request): BlesscomnSplitResource
    {
        return new BlesscomnSplitResource(
            $this->blesscomnSplitService->create($request->validated(), $request->user()),
        );
    }

    public function show(Request $request, BlesscomnSplit $split): BlesscomnSplitResource
    {
        abort_unless($request->user()?->can('view-splits'), 403);

        return new BlesscomnSplitResource(
            $split->load([
                'wilayah:id,kode,nama',
                'sourceBlesscomn:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'sourceBlesscomn.wilayah:id,kode,nama',
                'newBlesscomn:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'newBlesscomn.wilayah:id,kode,nama',
                'creator:id,name',
            ]),
        );
    }
}
