<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\StoreAttendanceReportRequest;
use App\Http\Requests\Attendance\UpdateAttendanceReportRequest;
use App\Http\Resources\AttendanceReportResource;
use App\Models\AttendanceReport;
use App\Services\AttendanceReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceReportController extends Controller
{
    public function __construct(
        private readonly AttendanceReportService $attendanceReportService,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('view-attendance'), 403);

        $query = AttendanceReport::query()
            ->with([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'blesscomn.wilayah:id,kode,nama',
                'creator:id,name',
            ])
            ->when($request->filled('blesscomn_id'), fn ($builder) => $builder->where('blesscomn_id', $request->integer('blesscomn_id')))
            ->when($request->filled('wilayah_id'), fn ($builder) => $builder->where('wilayah_id', $request->integer('wilayah_id')))
            ->when($request->filled('start_date'), fn ($builder) => $builder->whereDate('tanggal_blesscomn', '>=', $request->date('start_date')->toDateString()))
            ->when($request->filled('end_date'), fn ($builder) => $builder->whereDate('tanggal_blesscomn', '<=', $request->date('end_date')->toDateString()))
            ->when($request->filled('search'), function ($builder) use ($request) {
                $search = $request->string('search')->toString();

                $builder->where(function ($nested) use ($search) {
                    $nested->whereHas('blesscomn', function ($query) use ($search) {
                        $query
                            ->where('id_blesscomn', 'like', "%{$search}%")
                            ->orWhere('nama_blesscomn', 'like', "%{$search}%");
                    })->orWhereHas('wilayah', fn ($query) => $query->where('nama', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tanggal_blesscomn');

        return AttendanceReportResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function store(StoreAttendanceReportRequest $request): AttendanceReportResource
    {
        return new AttendanceReportResource(
            $this->attendanceReportService->create($request->validated(), $request->user()),
        );
    }

    public function show(Request $request, AttendanceReport $attendance): AttendanceReportResource
    {
        abort_unless($request->user()?->can('view-attendance'), 403);

        return new AttendanceReportResource(
            $attendance->load([
                'wilayah:id,kode,nama',
                'blesscomn:id,id_blesscomn,nama_blesscomn,wilayah_id,wilayah_blesscomn',
                'blesscomn.wilayah:id,kode,nama',
                'creator:id,name',
            ]),
        );
    }

    public function update(UpdateAttendanceReportRequest $request, AttendanceReport $attendance): AttendanceReportResource
    {
        return new AttendanceReportResource(
            $this->attendanceReportService->update($attendance, $request->validated(), $request->user()),
        );
    }

    public function destroy(Request $request, AttendanceReport $attendance): JsonResponse
    {
        abort_unless($request->user()?->can('manage-attendance'), 403);

        $this->attendanceReportService->delete($attendance, $request->user());

        return response()->json(status: 204);
    }
}
