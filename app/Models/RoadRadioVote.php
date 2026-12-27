<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoadRadioVote extends Model
{
    protected $guarded = ['id'];

    public function alert()
    {
        return $this->belongsTo(RoadRadioAlert::class, 'alert_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
