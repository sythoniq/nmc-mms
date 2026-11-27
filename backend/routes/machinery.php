<?php 

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\MachineryController;
use App\Http\Controllers\MaintenancePlanController;
use App\Http\Controllers\MaintenanceRequestController;


Route::get("/machines", [MachineryController::class, 'getMachines']);
Route::get("/machines/{asset_number}", [MachineryController::class, 'getSpecificMachine']);
Route::post("/machines/new", [MachineryController::class, 'addNewMachine']);


Route::get("/machines/{asset_number}/maintenance/requests", [MaintenanceRequestController::class, "getMaintenanceRequest"]);
Route::get("/machines/maintenance/requests", [MaintenanceRequestController::class, "getAllMaintenanceRequests"]);
Route::post("/machines/maintenance/requests/new", [MaintenanceRequestController::class, "newMaintenanceRequest"]);

Route::get("/machines/maintenance/plans", [MaintenancePlanController::class, "getAllMaintenancePlans"]);
Route::get("/machines/{asset_number}/maintenance/plans", [MaintenancePlanController::class, "getMaintenancePlan"]);
Route::post("/machines/maintenance/plans/new", [MaintenancePlanController::class, "newMaintenancePlan"]);
