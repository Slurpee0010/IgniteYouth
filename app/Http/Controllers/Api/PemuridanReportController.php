<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PemuridanReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PemuridanReportController extends Controller
{
    public function __construct(
        private readonly PemuridanReportService $pemuridanReportService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('view-pemuridan-reports'), 403);

        return response()->json([
            'data' => $this->pemuridanReportService->index($request->all()),
        ]);
    }
}
