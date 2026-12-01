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
Route::get('/maintenance/requests', [MaintenanceRequestController::class, 'getAllMaintenanceRequests']);
Route::post('/maintenance/{asset_number}/requests', [MaintenanceRequestController::class, 'addNewMaintenanceRequest']);
Route::get('/maintenance/requests/{request_id}', [MaintenanceRequestController::class, 'getSpecificMaintenanceRequest']);
Route::delete('/maintenance/requests/{request_id}/delete', [MaintenanceRequestController::class, 'deleteMaintenanceRequest']);

// Plans
Route::get('/maintenance/plans', [MaintenancePlanController::class, 'getAllMaintenancePlans']);
Route::post('/maintenance/{asset_number}/plans', [MaintenancePlanController::class, 'addNewMaintenancePlan']);
Route::get('/maintenance/plans/{plan_id}', [MaintenancePlanController::class, 'getSpecificMaintenancePlan']);
