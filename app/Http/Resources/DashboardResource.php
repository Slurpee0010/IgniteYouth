<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'filters' => $this->filters ?? [],
            'summary' => $this->summary ?? [],
            'trend' => $this->trend ?? [],
            'blesscomn_status_distribution' => $this->blesscomn_status_distribution ?? [],
            'pemuridan_activity_distribution' => $this->pemuridan_activity_distribution ?? [],
            'wilayah_breakdown' => $this->wilayah_breakdown ?? [],
            'top_blesscomns' => $this->top_blesscomns ?? [],
            'top_pembimbing' => $this->top_pembimbing ?? [],
            'recent_activity' => $this->recent_activity ?? [],
            'thresholds' => $this->thresholds ?? [],
        ];
    }
}
