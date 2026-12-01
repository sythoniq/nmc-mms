<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Machinery;

class MachineryController extends Controller
{
	public function getMachines()
	{
		$machineries = Machinery::all();
		return response()->json(['success' => true, 'machines' => $machineries], 200);
	}

	public function getSpecificMachine(string $asset_number)
	{
		$machine = Machinery::where('asset_number', $asset_number)->firstOrFail();
		return response()->json(['success' => true, 'machine' => $machine], 200);
	}

	public function addNewMachine(Request $request) 
	{
		$validated = $request->validate([
			'asset_number' => 'required|string|max:255',
			'machinery_name' => 'required|string|max:255',
		]);
		$machine = Machinery::create([
			'asset_number' => $validated['asset_number'],
			'machinery_name' => $validated['machinery_name']
		]);

		return response()->json(['success' => true, 'machine' => $machine], 200);
	}

	public function updateStatus(Request $request, string $asset_number) 
	{
		$machine = Machinery::where('asset_number', $asset_number)->firstOrFail();	
		$validated = $request->validate([
			'status' => 'required|in:operational,under_maintenance,out_of_service'
		]);
		$machine['status'] = $validated['status'];

		return response()->json([ 'success' => true, 'machine' =>  $machine], 200);
	}

	public function logHours(Request $request, string $asset_number) 
	{
		$machine = Machinery::where('asset_number', $asset_number)->firstOrFail();
		$validated = $request->validate([
			'hours' => 'required|numeric'
		]);
		$machine->increment('operating_hours', $validated['hours']);

		return response()->json([ 'success' => true, 'machine' => $machine], 200);
	}
}
