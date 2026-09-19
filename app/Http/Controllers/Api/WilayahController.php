<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wilayah\StoreWilayahRequest;
use App\Http\Requests\Wilayah\UpdateWilayahRequest;
use App\Http\Resources\WilayahResource;
use App\Models\Wilayah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class WilayahController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-wilayahs'), 403);

        return WilayahResource::collection(
            Wilayah::query()
                ->withCount([
                    'blesscomns',
                    'pembimbings',
                    'anakPas',
                    'laporanPas',
                    'attendanceReports',
                    'blesscomnSplits',
                ])
                ->when($request->filled('search'), function ($builder) use ($request) {
                    $search = $request->string('search')->toString();

                    $builder->where(function ($nested) use ($search) {
                        $nested
                            ->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%");
                    });
                })
                ->orderBy('nama')
                ->get(),
        );
    }

    public function store(StoreWilayahRequest $request): WilayahResource
    {
        return new WilayahResource(
            Wilayah::query()
                ->create($request->validated())
                ->loadCount([
                    'blesscomns',
                    'pembimbings',
                    'anakPas',
                    'laporanPas',
                    'attendanceReports',
                    'blesscomnSplits',
                ]),
        );
    }

    public function show(Request $request, Wilayah $wilayah): WilayahResource
    {
        abort_unless($request->user()?->can('view-wilayahs'), 403);

        return new WilayahResource(
            $wilayah->loadCount([
                'blesscomns',
                'pembimbings',
                'anakPas',
                'laporanPas',
                'attendanceReports',
                'blesscomnSplits',
            ]),
        );
    }

    public function update(UpdateWilayahRequest $request, Wilayah $wilayah): WilayahResource
    {
        $wilayah->fill($request->validated());
        $wilayah->save();

        return new WilayahResource(
            $wilayah->loadCount([
                'blesscomns',
                'pembimbings',
                'anakPas',
                'laporanPas',
                'attendanceReports',
                'blesscomnSplits',
            ]),
        );
    }

    public function destroy(Request $request, Wilayah $wilayah): JsonResponse
    {
        abort_unless($request->user()?->can('manage-wilayahs'), 403);

        $relatedCount = $wilayah->blesscomns()->count()
            + $wilayah->pembimbings()->count()
            + $wilayah->anakPas()->count()
            + $wilayah->laporanPas()->count()
            + $wilayah->attendanceReports()->count()
            + $wilayah->blesscomnSplits()->count();

        foreach (['users', 'jemaat', 'pending_registrations', 'ignite_submissions', 'ignite_attendances'] as $table) {
            $relatedCount += \Illuminate\Support\Facades\DB::table($table)->where('wilayah_id', $wilayah->id)->count();
        }

        if ($relatedCount > 0) {
            throw ValidationException::withMessages([
                'wilayah' => ['Wilayah tidak dapat dihapus karena masih dipakai oleh data operasional.'],
            ]);
        }

        $wilayah->delete();

        return response()->json(status: 204);
    }
}
