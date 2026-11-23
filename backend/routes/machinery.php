<?php 

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\MachineryController;
use App\Http\Controllers\MaintenanceRequestController;


Route::get("/machines", [MachineryController::class, 'getMachines']);
Route::get("/machines/{asset_number}", [MachineryController::class, 'getSpecificMachine']);
Route::post("/machines/new", [MachineryController::class, 'addNewMachine'])


Route::get("/machines/{asset_number}/maintenance/requests", [MachineryController::class, "getMaintenanceRequests"]);
