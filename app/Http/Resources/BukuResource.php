<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BukuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_buku' => $this->id_buku,
            'nama_buku' => $this->nama_buku,
            'jenis_buku' => $this->jenis_buku?->value ?? $this->jenis_buku,
            'jumlah_bab' => $this->jumlah_bab,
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
