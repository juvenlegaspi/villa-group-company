<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YatiraEquipment extends Model
{
    protected $table = 'yatira_equipment';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date_acquired' => 'date', 'acquisition_cost' => 'decimal:2', 'hourly_rate' => 'decimal:2', 'budget_fuel_per_hour' => 'decimal:2', 'monthly_capacity_hours' => 'decimal:2'];
    }

    public function logs()
    {
        return $this->hasMany(YatiraEquipmentLog::class, 'equipment_id');
    }
}
