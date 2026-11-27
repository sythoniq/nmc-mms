<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Machinery;
use App\Models\MaintenanceRequest;

class MaintenanceRequestController extends Controller
{
	public function getMaintenanceRequest(Request $request) {
		$machinery = Machinery::where('asset_number', $request->route('asset_number'))->firstOrFail();
		$requests = $machinery->maintenanceRequest()->get();

		return response()->json([
			'success' => true,
			'requests' => $requests
		]);
	}

	public function getAllMaintenanceRequests() {
		$requests = MaintenanceRequest::with('machinery:id,asset_number')->get();

		return response()->json([
			'success' => true,
			'requests' => $requests
		]);
	}

	public function newMaintenanceRequest() {
			
	}
}
