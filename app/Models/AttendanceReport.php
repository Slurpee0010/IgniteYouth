<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceReport extends Model
{
    use \App\Models\Concerns\RegionScoped;
    use HasFactory;

    protected $fillable = [
        'blesscomn_id',
        'wilayah_id',
        'tanggal_blesscomn',
        'wilayah_blesscomn_snapshot',
        'jumlah_kehadiran_pria',
        'jumlah_kehadiran_wanita',
        'total_priadanwanita',
        'jumlah_orangbaru_pria',
        'jumlah_orangbaru_wanita',
        'total_orangbaru_priadanwanita',
        'grandtotal',
        'created_by',
    ];

    protected $casts = [
        'tanggal_blesscomn' => 'date',
    ];

    public function blesscomn(): BelongsTo
    {
        return $this->belongsTo(Blesscomn::class);
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
