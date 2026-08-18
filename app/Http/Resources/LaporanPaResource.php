<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LaporanPaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $loadedAnakPas = $this->relationLoaded('anakPas')
            ? $this->anakPas
                ->map(fn ($anakPa) => [
                    'id' => $anakPa->id,
                    'nama' => $anakPa->nama,
                ])
                ->values()
            : collect();

        $anakPaItems = $loadedAnakPas->isNotEmpty()
            ? $loadedAnakPas->all()
            : ($this->relationLoaded('anakPa') && $this->anakPa
                ? [[
                    'id' => $this->anakPa->id,
                    'nama' => $this->anakPa->nama,
                ]]
                : $this->whenLoaded('anakPas'));

        return [
            'id' => $this->id,
            'wilayah_id' => $this->wilayah_id,
            'pembimbing_id' => $this->pembimbing_id,
            'anak_pa_id' => $this->anak_pa_id,
            'anak_pa_ids' => $loadedAnakPas->isNotEmpty()
                ? $loadedAnakPas->pluck('id')->all()
                : ($this->anak_pa_id ? [$this->anak_pa_id] : []),
            'buku_id' => $this->buku_id,
            'bab' => $this->bab,
            'tanggal_pa' => optional($this->tanggal_pa)->toDateString(),
            'wilayah' => $this->whenLoaded('wilayah', fn () => $this->wilayah ? [
                'id' => $this->wilayah->id,
                'kode' => $this->wilayah->kode,
                'nama' => $this->wilayah->nama,
            ] : null),
            'pembimbing' => $this->whenLoaded('pembimbing', fn () => $this->pembimbing ? [
                'id' => $this->pembimbing->id,
                'nama' => $this->pembimbing->nama,
            ] : null),
            'anak_pa' => $this->whenLoaded('anakPa', fn () => $this->anakPa ? [
                'id' => $this->anakPa->id,
                'nama' => $this->anakPa->nama,
            ] : null),
            'anak_pas' => $anakPaItems,
            'buku' => $this->whenLoaded('buku', fn () => $this->buku ? [
                'id' => $this->buku->id,
                'id_buku' => $this->buku->id_buku,
                'nama_buku' => $this->buku->nama_buku,
                'jumlah_bab' => $this->buku->jumlah_bab,
            ] : null),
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
