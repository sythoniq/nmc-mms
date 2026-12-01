<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Machinery;
use App\Models\MaintenanceRequest;

class MaintenanceRequestController extends Controller
{
	public function getAllMaintenanceRequests() {
		$requests = MaintenanceRequest::all();

		return response()->json(['success' => true, 'requests' => $requests]);
	}

	public function addNewMaintenanceRequest(Request $request, string $asset_number) {
		$validated = $request->validate([
			'title' => 'required|string|max:255',
			'description' => 'required|string|max:255',
			'priority' => 'sometimes|in:low,medium,high,critical',
			'status' => 'sometimes|in:pending,approved,rejected,cancelled',
		]);

		$machine = Machinery::where('asset_number', $asset_number)->firstOrFail();
		$maintenance = MaintenanceRequest::create([
			'machinery_id' => $machine['id'],
			'reported_by' => 7,
			'title' => $validated['title'],
			'description' => $validated['description'],
			'priority' => $validated['priority'] ?? 'medium',
			'status' => $validated['status'] ?? 'pending',
			'reported_at' => now()
		]);

		return response()->json(['success' => true, 'request' => $maintenance], 200);
	}

	public function getSpecificMaintenanceRequest(string $request_id) {
		$request = MaintenanceRequest::findOrFail($request_id);

		return response()->json(['success' => true, 'request' => $request]);
	}

	public function deleteMaintenanceRequest(string $request_id) {
		$request = MaintenanceRequest::findOrFail($request_id);

		$request->delete();

		return response()->json([ 'success' => true, 'message' => "Request deleted" ], 200);
	}
}
