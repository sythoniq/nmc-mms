<?php 

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\MachineryController;
use App\Http\Controllers\MaintenancePlanController;
use App\Http\Controllers\MaintenanceRequestController;

// Machines
Route::get("/machines", [MachineryController::class, 'getMachines']);
Route::get("/machines/{asset_number}", [MachineryController::class, 'getSpecificMachine']);
Route::post("/machines/new", [MachineryController::class, 'addNewMachine'])->middleware('role:admin,manager');
Route::patch('/machines/{asset_number}/status', [MachineryController::class, 'updateStatus'])->middleware('role:admin,manager');
Route::post('/machines/{asset_number}/hours', [MachineryController::class, 'logHours'])->middleware('role:admin,personnel,manager,technician');

