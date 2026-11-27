<?php

namespace App\Models;

use App\Models\Machinery;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MaintenanceRequest extends Model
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

