<?php

namespace App\Models;

use App\Enums\JenisBuku;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Buku extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'data_buku';

    protected $fillable = [
        'id_buku',
        'nama_buku',
        'jenis_buku',
        'jumlah_bab',
        'deleted_by',
    ];

    protected $casts = [
        'jenis_buku' => JenisBuku::class,
        'deleted_at' => 'datetime',
    ];

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($search) {
            $builder
                ->where('id_buku', 'like', "%{$search}%")
                ->orWhere('nama_buku', 'like', "%{$search}%");
        });
    }

    public function pembimbings(): HasMany
    {
        return $this->hasMany(Pembimbing::class, 'buku_id');
    }

    public function anakPas(): HasMany
    {
        return $this->hasMany(AnakPa::class, 'buku_id');
    }

    public function laporanPas(): HasMany
    {
        return $this->hasMany(LaporanPa::class, 'buku_id');
    }

    public function deletedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
