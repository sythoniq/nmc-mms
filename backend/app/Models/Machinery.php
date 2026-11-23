<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(key: 'asset_number')]
class Machinery extends Model
{
	public function maintenanceRequest() {
		return $this->hasMany(MaintenanceRequest::class);
	}

	public function maintenancePlan() {
		return $this->hasMany(MaintenancePlan::class);
	}
	
	use HasFactory;
}
