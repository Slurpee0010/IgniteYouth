<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WilayahResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'blesscomns_count' => $this->whenCounted('blesscomns', (int) $this->blesscomns_count),
            'pembimbings_count' => $this->whenCounted('pembimbings', (int) $this->pembimbings_count),
            'anak_pas_count' => $this->whenCounted('anakPas', (int) $this->anak_pas_count),
            'laporan_pas_count' => $this->whenCounted('laporanPas', (int) $this->laporan_pas_count),
            'attendance_reports_count' => $this->whenCounted('attendanceReports', (int) $this->attendance_reports_count),
            'blesscomn_splits_count' => $this->whenCounted('blesscomnSplits', (int) $this->blesscomn_splits_count),
        ];
    }
}
