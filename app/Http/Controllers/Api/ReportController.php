<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {
    }

    public function activity(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-reports'), 403);

        return response()->json([
            'data' => $this->reportService->activityReport($request->all()),
        ]);
    }

    public function splits(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-reports'), 403);

        return response()->json([
            'data' => $this->reportService->splitReport($request->all()),
        ]);
    }

    public function averageAttendance(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-reports'), 403);

        return response()->json([
            'data' => $this->reportService->averageAttendance($request->all()),
        ]);
    }

    public function newcomers(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-reports'), 403);

        return response()->json([
            'data' => $this->reportService->newcomersReport($request->all()),
        ]);
    }

    public function inactive(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-reports'), 403);

        $payload = $this->reportService->inactiveReport($request->all());

        return response()->json([
            'data' => $payload['items'],
            'meta' => [
                'thresholds' => $payload['thresholds'],
            ],
        ]);
    }

    public function deleted(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-reports'), 403);

        return response()->json([
            'data' => $this->reportService->deletedReport($request->all()),
        ]);
    }

    public function newBlesscomn(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-reports'), 403);

        return response()->json([
            'data' => $this->reportService->newBlesscomnReport($request->all()),
        ]);
    }
}
