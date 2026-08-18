<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DashboardResource;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {
    }

    public function index(Request $request): DashboardResource
    {
        abort_unless($request->user()?->can('view-dashboard'), 403);

        return new DashboardResource((object) $this->dashboardService->summary($request->all()));
    }
}
