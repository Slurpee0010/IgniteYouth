<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pembimbing extends Model
{
    use \App\Models\Concerns\RegionScoped;
    use \App\Models\Concerns\SharedIdentity;
    use HasFactory;
    use SoftDeletes;

    protected $with = ['jemaat'];

    protected $table = 'data_pembimbing';

    protected $fillable = [
        'jemaat_id',
        'active_identity',
        'nama',
        'email',
        'nomor_wa',
        'wilayah_id',
        'blesscomn_id',
        'parent_pembimbing_id',
        'buku_id',
        'buku_lainnya',
        'deleted_by',
    ];

    protected $casts = [
        'active_identity' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($search) {
            $builder->whereHas('jemaat', fn (Builder $person) => $person
                ->where('nama', 'like', "%{$search}%")->orWhere('nama_panggilan', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")->orWhere('nomor_wa', 'like', "%{$search}%"))
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('jemaat_id')->where('nama', 'like', "%{$search}%"));
        });
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function blesscomn(): BelongsTo
    {
        return $this->belongsTo(Blesscomn::class)->withTrashed();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_pembimbing_id')->withTrashed();
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_pembimbing_id');
    }

    public function anakPa(): HasMany
    {
        return $this->hasMany(AnakPa::class, 'pembimbing_id');
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'buku_id')->withTrashed();
    }

    public function laporanPa(): HasMany
    {
        return $this->hasMany(LaporanPa::class, 'pembimbing_id');
    }

    public function deletedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
