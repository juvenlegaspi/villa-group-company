<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YatiraEquipmentLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['log_date' => 'date', 'started_at' => 'datetime', 'ended_at' => 'datetime', 'hours' => 'decimal:2', 'meter_start' => 'decimal:2', 'meter_end' => 'decimal:2', 'meter_difference' => 'decimal:2', 'refuel_liters' => 'decimal:2'];
    }

    public function equipment()
    {
        return $this->belongsTo(YatiraEquipment::class, 'equipment_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
