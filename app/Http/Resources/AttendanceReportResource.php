<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'blesscomn_id' => $this->blesscomn_id,
            'wilayah_id' => $this->wilayah_id,
            'tanggal_blesscomn' => optional($this->tanggal_blesscomn)->toDateString(),
            'wilayah_blesscomn_snapshot' => $this->wilayah_blesscomn_snapshot,
            'jumlah_kehadiran_pria' => $this->jumlah_kehadiran_pria,
            'jumlah_kehadiran_wanita' => $this->jumlah_kehadiran_wanita,
            'total_priadanwanita' => $this->total_priadanwanita,
            'jumlah_orangbaru_pria' => $this->jumlah_orangbaru_pria,
            'jumlah_orangbaru_wanita' => $this->jumlah_orangbaru_wanita,
            'total_orangbaru_priadanwanita' => $this->total_orangbaru_priadanwanita,
            'grandtotal' => $this->grandtotal,
            'wilayah' => $this->whenLoaded('wilayah', fn () => $this->wilayah ? [
                'id' => $this->wilayah->id,
                'kode' => $this->wilayah->kode,
                'nama' => $this->wilayah->nama,
            ] : null),
            'blesscomn' => $this->whenLoaded('blesscomn', fn () => $this->blesscomn ? [
                'id' => $this->blesscomn->id,
                'id_blesscomn' => $this->blesscomn->id_blesscomn,
                'nama_blesscomn' => $this->blesscomn->nama_blesscomn,
                'wilayah_id' => $this->blesscomn->wilayah_id,
                'wilayah_blesscomn' => $this->blesscomn->wilayah?->nama ?? $this->blesscomn->wilayah_blesscomn,
            ] : null),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ] : null),
            'created_at' => optional($this->created_at)->toDateTimeString(),
            'updated_at' => optional($this->updated_at)->toDateTimeString(),
        ];
    }
}
