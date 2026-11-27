<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Machinery extends Model
{
    use HasFactory;

    public function maintenanceRequest()
    {
        return $this->hasMany(
            MaintenanceRequest::class,
            'machinery_id',
            'id'
        );
    }

    public function maintenancePlan()
    {
        return $this->hasMany(
            MaintenancePlan::class,
            'machinery_id',
            'id'
        );
    }

    public function getRouteKeyName()
    {
        return 'asset_number';
    }
}

