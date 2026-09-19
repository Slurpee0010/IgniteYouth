<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PembimbingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'jemaat_id' => $this->jemaat_id,
            'mentor_id' => $this->jemaat?->mentorship?->mentor_id,
            'nama' => $this->nama,
            'email' => $this->email,
            'nomor_wa' => $this->nomor_wa,
            'wilayah_id' => $this->wilayah_id,
            'blesscomn_id' => $this->blesscomn_id,
            'parent_pembimbing_id' => $this->parent_pembimbing_id,
            'buku_id' => $this->buku_id,
            'buku_lainnya' => $this->buku_lainnya,
            'wilayah' => $this->whenLoaded('wilayah', fn () => $this->wilayah ? [
                'id' => $this->wilayah->id,
                'kode' => $this->wilayah->kode,
                'nama' => $this->wilayah->nama,
            ] : null),
            'blesscomn' => $this->whenLoaded('blesscomn', fn () => $this->blesscomn ? [
                'id' => $this->blesscomn->id,
                'id_blesscomn' => $this->blesscomn->id_blesscomn,
                'nama_blesscomn' => $this->blesscomn->nama_blesscomn,
                'wilayah_blesscomn' => $this->blesscomn->wilayah_blesscomn,
            ] : null),
            'parent' => $this->whenLoaded('parent', fn () => $this->parent ? [
                'id' => $this->parent->id,
                'nama' => $this->parent->nama,
            ] : null),
            'buku' => $this->whenLoaded('buku', fn () => $this->buku ? [
                'id' => $this->buku->id,
                'id_buku' => $this->buku->id_buku,
                'nama_buku' => $this->buku->nama_buku,
                'jumlah_bab' => $this->buku->jumlah_bab,
            ] : null),
            'anak_pa_count' => $this->whenCounted('anakPa', (int) $this->anak_pa_count),
            'anak_pa' => $this->whenLoaded('anakPa', fn () => $this->anakPa->map(fn ($anakPa) => [
                'id' => $anakPa->id,
                'nama' => $anakPa->nama,
                'wilayah_id' => $anakPa->wilayah_id,
                'pembimbing_id' => $anakPa->pembimbing_id,
            ])->values()),
            'deleted_by_user' => $this->whenLoaded('deletedByUser', fn () => $this->deletedByUser ? [
                'id' => $this->deletedByUser->id,
                'name' => $this->deletedByUser->name,
            ] : null),
            'created_at' => optional($this->created_at)->toDateTimeString(),
            'updated_at' => optional($this->updated_at)->toDateTimeString(),
            'deleted_at' => optional($this->deleted_at)->toDateTimeString(),
        ];
    }
}
