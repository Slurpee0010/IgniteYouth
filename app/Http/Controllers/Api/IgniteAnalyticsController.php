<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IgniteAnalyticsService;
use Illuminate\Http\Request;

class IgniteAnalyticsController extends Controller
{
    public function __invoke(Request $r, IgniteAnalyticsService $service)
    {
        abort_unless($r->user()->can('view-ignite'), 403);
        $d = $r->validate(['start' => 'required|date_format:Y-m-d', 'end' => 'required|date_format:Y-m-d|after_or_equal:start', 'wilayah_id' => 'nullable|integer|exists:wilayahs,id']);

        return response()->json(['data' => $service->summarize($d['start'], $d['end'], $d['wilayah_id'] ?? null)]);
    }
}
