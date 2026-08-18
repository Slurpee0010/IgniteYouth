<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaporanPa extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'laporan_pa';

    protected $fillable = [
        'wilayah_id',
        'pembimbing_id',
        'anak_pa_id',
        'buku_id',
        'bab',
        'tanggal_pa',
        'deleted_by',
    ];

    protected $casts = [
        'tanggal_pa' => 'date',
        'deleted_at' => 'datetime',
    ];

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($search) {
            $builder
                ->whereHas('pembimbing', fn (Builder $relation) => $relation->where('nama', 'like', "%{$search}%"))
                ->orWhereHas('anakPa', fn (Builder $relation) => $relation->where('nama', 'like', "%{$search}%"))
                ->orWhereHas('anakPas', fn (Builder $relation) => $relation->where('nama', 'like', "%{$search}%"))
                ->orWhereHas('buku', fn (Builder $relation) => $relation->where('nama_buku', 'like', "%{$search}%"))
                ->orWhereHas('wilayah', fn (Builder $relation) => $relation->where('nama', 'like', "%{$search}%"))
                ->orWhereDate('tanggal_pa', $search);
        });
    }

    public function scopeForWilayah(Builder $query, ?int $wilayahId): Builder
    {
        return $query->when($wilayahId, fn (Builder $builder) => $builder->where('wilayah_id', $wilayahId));
    }

    public function scopeWithinDateRange(Builder $query, ?string $startDate, ?string $endDate): Builder
    {
        return $query
            ->when($startDate, fn (Builder $builder) => $builder->whereDate('tanggal_pa', '>=', $startDate))
            ->when($endDate, fn (Builder $builder) => $builder->whereDate('tanggal_pa', '<=', $endDate));
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(Pembimbing::class, 'pembimbing_id')->withTrashed();
    }

    public function anakPa(): BelongsTo
    {
        return $this->belongsTo(AnakPa::class, 'anak_pa_id')->withTrashed();
    }

    public function anakPas(): BelongsToMany
    {
        return $this->belongsToMany(AnakPa::class, 'laporan_pa_anak_pa', 'laporan_pa_id', 'anak_pa_id')
            ->withTimestamps()
            ->withTrashed();
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'buku_id')->withTrashed();
    }

    public function deletedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
