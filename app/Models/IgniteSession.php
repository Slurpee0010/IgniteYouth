<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IgniteSession extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date:Y-m-d'];

    public function attendances()
    {
        return $this->hasMany(IgniteAttendance::class);
    }
}
