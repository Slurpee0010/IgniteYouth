<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IgniteAttendance extends Model
{
    use \App\Models\Concerns\RegionScoped;

    protected $guarded = ['id'];

    protected $casts = ['hadir' => 'boolean', 'version' => 'integer'];

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class)->withTrashed();
    }

    public function session()
    {
        return $this->belongsTo(IgniteSession::class, 'ignite_session_id');
    }

    public function postalLocation()
    {
        return $this->belongsTo(PostalLocation::class);
    }
}
