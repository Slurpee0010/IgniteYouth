<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaRelationship extends Model
{
    protected $guarded = ['id'];

    public function jemaat()
    {
        return $this->belongsTo(Jemaat::class)->withTrashed();
    }

    public function mentor()
    {
        return $this->belongsTo(Jemaat::class, 'mentor_id')->withTrashed();
    }
}
