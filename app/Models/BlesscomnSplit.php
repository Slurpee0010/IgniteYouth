<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlesscomnSplit extends Model
{
    use \App\Models\Concerns\RegionScoped;
    use HasFactory;

    protected $fillable = [
        'blesscomn_asal_id',
        'blesscomn_baru_id',
        'nama_blesscomn_baru',
        'wilayah_id',
        'wilayah_blesscomn_baru',
        'tanggal_blesscomn_terbentuk',
        'ketua_blesscomn_baru',
        'assistent_blesscomn_baru',
        'created_by',
    ];

    protected $casts = [
        'tanggal_blesscomn_terbentuk' => 'date',
    ];

    public function sourceBlesscomn(): BelongsTo
    {
        return $this->belongsTo(Blesscomn::class, 'blesscomn_asal_id')->withTrashed();
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function newBlesscomn(): BelongsTo
    {
        return $this->belongsTo(Blesscomn::class, 'blesscomn_baru_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
