<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Machinery;

class MachineryController extends Controller
{

	public function index()
	{
		$machineries = Machinery::all();
		return response()->json([$machineries]);
	}

	/**
		 * Show the form for creating a new resource.
		 */
	public function create()
	{
		//
	}

	/**
		 * Store a newly created resource in storage.
		 */
	public function store(Request $request)
	{
		//
	}

	public function show(string $asset_number)
	{
		$machine = Machinery::findOrFail($asset_number);
		return response()->json([$machine]);
	}

	/**
		 * Show the form for editing the specified resource.
		 */
	public function edit(string $id)
	{
		//
	}

	/**
		 * Update the specified resource in storage.
		 */
	public function update(Request $request, string $id)
	{
		//
	}

	/**
		 * Remove the specified resource from storage.
		 */
	public function destroy(string $id)
	{
		//
	}
}
