<?php

namespace App\Http\Controllers;

use App\Models\Machinery;
use App\Models\MaintenancePlan;
use Illuminate\Http\Request;

class MaintenancePlanController extends Controller
{
	public function getAllMaintenancePlans() {
		$plans = MaintenancePlan::with('machinery:id,asset_number')->get();

		return response()->json([
			"success" => true,
			"plans" => $plans
		]);
	}

	public function getMaintenancePlan(Request $request) {
		$machinery = Machinery::where('asset_number', $request->route('asset_number'))->firstOrFail();
		$plans = $machinery->maintenancePlan()->get();

		return response()->json([
			'success' => true,
			'plans' => $plans
		]);
	}

	public function newMaintenancePlan() {

	}
}
