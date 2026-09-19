<?php

namespace App\Models;

use App\Enums\BlesscomnCreationSource;
use App\Enums\BlesscomnStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Blesscomn extends Model
{
    use \App\Models\Concerns\RegionScoped;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'id_blesscomn',
        'nama_blesscomn',
        'wilayah_id',
        'wilayah_blesscomn',
        'tanggal_blesscomn_terbentuk',
        'ketua_blesscomn',
        'assistent_blesscomn',
        'parent_blesscomn_id',
        'status_blesscomn',
        'created_source',
        'created_by',
        'deleted_by',
    ];

    protected $casts = [
        'tanggal_blesscomn_terbentuk' => 'date',
        'status_blesscomn' => BlesscomnStatus::class,
        'created_source' => BlesscomnCreationSource::class,
        'deleted_at' => 'datetime',
    ];

    public function getKetuaBlesscomnAttribute($legacy)
    {
        return $this->leaderName('ketua', 'ketua_blesscomn', $legacy);
    }

    public function getAssistentBlesscomnAttribute($legacy)
    {
        return $this->leaderName('asisten', 'assistent_blesscomn', $legacy);
    }

    private function leaderName(string $role, string $source, $legacy)
    {
        $member = $this->memberships()->where('active', 1)->where('peran', $role)->with('jemaat')->first();
        if ($member) {
            return $member->jemaat?->nama;
        }
        if ($this->memberships()->where('peran', $role)->exists() || \Illuminate\Support\Facades\DB::table('jemaat_legacy_links')->where('source', $source)->where('source_id', $this->id)->exists()) {
            return null;
        }

        return $legacy;
    }

    public function memberships()
    {
        return $this->hasMany(BlesscomnMembership::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_blesscomn_id')->withTrashed();
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_blesscomn_id');
    }

    public function attendanceReports(): HasMany
    {
        return $this->hasMany(AttendanceReport::class);
    }

    public function splitRequests(): HasMany
    {
        return $this->hasMany(BlesscomnSplit::class, 'blesscomn_asal_id');
    }

    public function splitOrigin(): HasMany
    {
        return $this->hasMany(BlesscomnSplit::class, 'blesscomn_baru_id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deletedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
