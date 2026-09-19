<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlesscomnMembership extends Model
{
    protected $guarded = ['id'];

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class)->withTrashed();
    }

    public function blesscomn()
    {
        return $this->belongsTo(Blesscomn::class)->withTrashed();
    }
}
