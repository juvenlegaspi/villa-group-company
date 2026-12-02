<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HaruhayReservationEmail extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['payload', 'recipient'];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array', 'started_at' => 'datetime', 'submitted_at' => 'datetime'];
    }

    public function reservation()
    {
        return $this->belongsTo(HaruhayReservation::class, 'reservation_id');
    }
}
