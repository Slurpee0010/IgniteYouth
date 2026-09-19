<?php

namespace App\Models\Concerns;

use App\Models\Jemaat;

trait SharedIdentity
{
    public function scopeOrderPersonal($query, string $field = 'nama', string $direction = 'asc')
    {
        if (! in_array($field, ['nama', 'email', 'nomor_wa'], true)) {
            return $query->orderBy($field, $direction);
        }
        $table = $this->getTable();
        $direction = $direction === 'desc' ? 'desc' : 'asc';

        return $query->orderByRaw("CASE WHEN {$table}.jemaat_id IS NULL THEN {$table}.{$field} ELSE (SELECT jemaat.{$field} FROM jemaat WHERE jemaat.id = {$table}.jemaat_id) END {$direction}");
    }

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class)->withTrashed();
    }

    public function getNamaAttribute($legacy)
    {
        return $this->jemaat_id ? $this->jemaat?->nama : $legacy;
    }

    public function getEmailAttribute($legacy)
    {
        return $this->jemaat_id ? $this->jemaat?->email : $legacy;
    }

    public function getNomorWaAttribute($legacy)
    {
        return $this->jemaat_id ? $this->jemaat?->nomor_wa : $legacy;
    }
}
