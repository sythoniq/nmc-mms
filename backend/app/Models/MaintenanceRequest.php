<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MaintenanceRequest extends Model
{
	public function machinery() {
		return $this->belongsTo(Machinery::class);
	}

	use HasFactory;
}
