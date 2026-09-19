<?php

namespace App\Models;

use App\Models\Concerns\RegionScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Jemaat extends Model
{
    use RegionScoped, SoftDeletes;

    protected $table = 'jemaat';

    protected $guarded = ['id'];

    protected $hidden = ['nama_normalized', 'phone_normalized'];

    protected $casts = ['tanggal_lahir' => 'date:Y-m-d'];

    protected static function booted(): void
    {
        static::saving(function (self $j) {
            $j->nama = trim($j->nama);
            $j->nama_normalized = self::normalizeName($j->nama);
            $j->phone_normalized = self::normalizePhone($j->nomor_wa);
            $j->email = $j->email ? Str::lower(trim($j->email)) : null;
        });
    }

    public static function normalizeName(?string $value): string
    {
        return Str::lower(Str::squish((Str::ascii($value ?? '') ?: ($value ?? ''))));
    }

    public static function normalizePhone(?string $value): ?string
    {
        $phone = preg_replace('/\D/', '', $value ?? '');

        return $phone === '' ? null : (str_starts_with($phone, '0') ? '62'.substr($phone, 1) : $phone);
    }

    public function wilayah()
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function postalLocation()
    {
        return $this->belongsTo(PostalLocation::class);
    }

    public function membership()
    {
        return $this->hasOne(BlesscomnMembership::class)->where('active', 1);
    }

    public function mentorship()
    {
        return $this->hasOne(PaRelationship::class)->where('active', 1);
    }

    public function disciples()
    {
        return $this->hasMany(PaRelationship::class, 'mentor_id')->where('active', 1);
    }

    public function pembimbing()
    {
        return $this->hasOne(Pembimbing::class)->where('active_identity', 1);
    }

    public function anakPa()
    {
        return $this->hasOne(AnakPa::class)->where('active_identity', 1);
    }

    public function attendances()
    {
        return $this->hasMany(IgniteAttendance::class);
    }
}
