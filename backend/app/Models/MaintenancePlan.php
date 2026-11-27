<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MaintenancePlan extends Model
{
    use HasFactory;

    public function machinery()
    {
        return $this->belongsTo(
            Machinery::class,
            'machinery_id',
            'id'
        );
    }
}

