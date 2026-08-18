<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlesscomnSplitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'blesscomn_asal_id' => $this->blesscomn_asal_id,
            'blesscomn_baru_id' => $this->blesscomn_baru_id,
            'nama_blesscomn_baru' => $this->nama_blesscomn_baru,
            'wilayah_id' => $this->wilayah_id,
            'wilayah_blesscomn_baru' => $this->wilayah?->nama ?? $this->wilayah_blesscomn_baru,
            'tanggal_blesscomn_terbentuk' => optional($this->tanggal_blesscomn_terbentuk)->toDateString(),
            'ketua_blesscomn_baru' => $this->ketua_blesscomn_baru,
            'assistent_blesscomn_baru' => $this->assistent_blesscomn_baru,
            'wilayah' => $this->whenLoaded('wilayah', fn () => $this->wilayah ? [
                'id' => $this->wilayah->id,
                'kode' => $this->wilayah->kode,
                'nama' => $this->wilayah->nama,
            ] : null),
            'source_blesscomn' => $this->whenLoaded('sourceBlesscomn', fn () => $this->sourceBlesscomn ? [
                'id' => $this->sourceBlesscomn->id,
                'id_blesscomn' => $this->sourceBlesscomn->id_blesscomn,
                'nama_blesscomn' => $this->sourceBlesscomn->nama_blesscomn,
                'wilayah_id' => $this->sourceBlesscomn->wilayah_id,
                'wilayah_blesscomn' => $this->sourceBlesscomn->wilayah?->nama ?? $this->sourceBlesscomn->wilayah_blesscomn,
            ] : null),
            'new_blesscomn' => $this->whenLoaded('newBlesscomn', fn () => $this->newBlesscomn ? [
                'id' => $this->newBlesscomn->id,
                'id_blesscomn' => $this->newBlesscomn->id_blesscomn,
                'nama_blesscomn' => $this->newBlesscomn->nama_blesscomn,
                'wilayah_id' => $this->newBlesscomn->wilayah_id,
                'wilayah_blesscomn' => $this->newBlesscomn->wilayah?->nama ?? $this->newBlesscomn->wilayah_blesscomn,
            ] : null),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ] : null),
            'created_at' => optional($this->created_at)->toDateTimeString(),
        ];
    }
}
