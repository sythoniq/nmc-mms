<?php

namespace App\Models;

use App\Models\Machinery;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MaintenanceRequest extends Model
{
	use HasFactory;
	protected $fillable = [
		"machinery_id", 'reported_by', 'title', 'description', 'priority', 'status', 'reported_at'
	];

	public function machinery()
	{
		return $this->belongsTo(
			Machinery::class,
			'machinery_id',
			'id'
		);
	}
}

