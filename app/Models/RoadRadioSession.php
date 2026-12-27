<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoadRadioSession extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'last_latitude' => 'double',
            'last_longitude' => 'double',
            'is_active' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
