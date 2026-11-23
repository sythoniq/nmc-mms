<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Models\Machinery;

class MaintenanceRequestController extends Controller
{
	public function getMaintenanceRequest(Machinery $machinery) {
		$requests = $machinery->maintenanceRequest()->get();

		return response()->json([
			"success" => true,
			"requests" => $requests
		], 200):
	}
}
