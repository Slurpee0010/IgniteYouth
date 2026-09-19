<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait RegionScoped
{
    public static function bootRegionScoped(): void
    {
        static::addGlobalScope('region', function (Builder $query) {
            if (! request()->is('api/*') || ! ($user = request()->user()) || $user->isSuperAdmin()) {
                return;
            }
            if (! $user->wilayah_id) {
                $query->whereRaw('1 = 0');

                return;
            }
            $table = $query->getModel()->getTable();
            if ($table === 'ignite_attendances') {
                $query->whereHas('jemaat', fn ($q) => $q->where('jemaat.wilayah_id', $user->wilayah_id));
            } elseif (in_array($table, ['data_pembimbing', 'data_anak_pa'])) {
                $query->where(function ($q) use ($table, $user) {
                    $q->whereHas('jemaat', fn ($j) => $j->where('jemaat.wilayah_id', $user->wilayah_id))
                        ->orWhere(fn ($legacy) => $legacy->whereNull("{$table}.jemaat_id")->where("{$table}.wilayah_id", $user->wilayah_id));
                });
            } else {
                $query->where("{$table}.wilayah_id", $user->wilayah_id);
            }
        });
    }
}
