<?php

namespace App\Http\Controllers;

use App\Models\Machinery;
use App\Models\MaintenancePlan;
use Illuminate\Http\Request;

class MaintenancePlanController extends Controller
{
	public function getAllMaintenancePlans() {
		$plans = MaintenancePlan::all();

		return response()->json(['success' => true, 'plans' => $plans], 200);
	}

	public function addNewMaintenancePlan(string $asset_number) {
		$machine = Machinery::where('asset_number', $asset_number)->firstOrFail();	

		// exclude_unless is here as a conditional validation check whereby if the value isnt provided then its not going to be in the validated object...
		$validated = $request->validate([
			'plan_name' => 'required|string|max:255',
			'description' => 'sometimes|nullable|string|max:255',
			'schedule_type' => 'required|in:calender,operating_hours',
			'interval_days' => 'exclude_unless:schedule_type,calendar|required|integer|min:1',
			'interval_hours' => 'exclude_unless:schedule_type,operating_hours|required|integer|min:0.01'
		]);

		$plan = MaintenancePlan::create([
			'machinery_id' => $machine['id'],
			'plan_name' => $validated['plan_name'],
			'description' => $validated['description'],
			'schedule_type' => $validated['schedule_type'],
			'interval_days' => $validated['interval_days'] ?? null,
			'interval_hours' => $validated['interval_hours'] ?? null
		]);

		return response()->json(['success' => true, 'plan' => $plan]);
	}

	public function getSpecificMaintenancePlan(string $plan_id) {
		$plan = MaintenancePlan::findOrFail($plan_id);

		return response()->json(['success' => true, 'plan' => $plan]);
	}
}
