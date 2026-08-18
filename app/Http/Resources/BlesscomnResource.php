<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlesscomnResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_blesscomn' => $this->id_blesscomn,
            'nama_blesscomn' => $this->nama_blesscomn,
            'wilayah_id' => $this->wilayah_id,
            'wilayah_blesscomn' => $this->wilayah?->nama ?? $this->wilayah_blesscomn,
            'tanggal_blesscomn_terbentuk' => optional($this->tanggal_blesscomn_terbentuk)->toDateString(),
            'ketua_blesscomn' => $this->ketua_blesscomn,
            'assistent_blesscomn' => $this->assistent_blesscomn,
            'status_blesscomn' => $this->status_blesscomn?->value ?? $this->status_blesscomn,
            'created_source' => $this->created_source?->value ?? $this->created_source,
            'parent_blesscomn_id' => $this->parent_blesscomn_id,
            'wilayah' => $this->whenLoaded('wilayah', fn () => $this->wilayah ? [
                'id' => $this->wilayah->id,
                'kode' => $this->wilayah->kode,
                'nama' => $this->wilayah->nama,
            ] : null),
            'parent' => $this->whenLoaded('parent', fn () => $this->parent ? [
                'id' => $this->parent->id,
                'id_blesscomn' => $this->parent->id_blesscomn,
                'nama_blesscomn' => $this->parent->nama_blesscomn,
                'wilayah_id' => $this->parent->wilayah_id,
                'wilayah_blesscomn' => $this->parent->wilayah?->nama ?? $this->parent->wilayah_blesscomn,
            ] : null),
            'children_count' => $this->whenCounted('children', (int) $this->children_count),
            'created_by_user' => $this->whenLoaded('createdByUser', fn () => $this->createdByUser ? [
                'id' => $this->createdByUser->id,
                'name' => $this->createdByUser->name,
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
