<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    use \App\Models\Concerns\RegionScoped;

    protected $guarded = ['id'];

    protected $casts = ['profile' => 'array', 'candidate_ids' => 'array'];

    protected $hidden = ['candidate_ids', 'resolved_jemaat_id'];
}
