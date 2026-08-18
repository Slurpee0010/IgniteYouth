<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function pembimbings(): HasMany
    {
        return $this->hasMany(Pembimbing::class);
    }

    public function blesscomns(): HasMany
    {
        return $this->hasMany(Blesscomn::class);
    }

    public function anakPas(): HasMany
    {
        return $this->hasMany(AnakPa::class);
    }

    public function laporanPas(): HasMany
    {
        return $this->hasMany(LaporanPa::class);
    }

    public function attendanceReports(): HasMany
    {
        return $this->hasMany(AttendanceReport::class);
    }

    public function blesscomnSplits(): HasMany
    {
        return $this->hasMany(BlesscomnSplit::class);
    }
}
