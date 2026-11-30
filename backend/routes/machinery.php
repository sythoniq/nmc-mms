<?php 

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\MachineryController;
use App\Http\Controllers\MaintenancePlanController;
use App\Http\Controllers\MaintenanceRequestController;

// Machines
Route::get("/machines", [MachineryController::class, 'getMachines']);
Route::get("/machines/{asset_number}", [MachineryController::class, 'getSpecificMachine']);
Route::post("/machines/new", [MachineryController::class, 'addNewMachine']);
Route::patch('/machines/{asset_number}/status', [MachineryController::class, 'updateStatus']);
Route::post('/machines/{asset_number}/hours', [MachineryController::class, 'logHours']);

// Requests
Route::get('/maintenance/requests', [MaintenanceRequestController::class, 'index']);
Route::post('/maintenance/requests', [MaintenanceRequestController::class, 'store']);
Route::get('/maintenance/requests/{id}', [MaintenanceRequestController::class, 'show']);

// Plans
Route::get('/maintenance/plans', [MaintenancePlanController::class, 'index']);
Route::post('/maintenance/plans', [MaintenancePlanController::class, 'store'])->middleware('role:admin,manager');
