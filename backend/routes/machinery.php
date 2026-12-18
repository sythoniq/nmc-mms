<?php

use App\Http\Controllers\DowntimeController;
use App\Http\Controllers\MachineryController;
use Illuminate\Support\Facades\Route;

/*
 All routes here r wrapped in `auth.jwt` by `routes/api.php`.
 Write operations are restricted by `role:...`.
*/

// List & search registered machines; register a new machine.
Route::get('/machines', [MachineryController::class, 'getMachines']);
Route::post('/machines/new', [MachineryController::class, 'addNewMachine'])->middleware('role:admin,manager');
Route::post('/machines', [MachineryController::class, 'addNewMachine'])->middleware('role:admin,manager');

// Single-machine lookup, update, and deletion by unique `asset_number`.
Route::get('/machines/{asset_number}', [MachineryController::class, 'getSpecificMachine']);
Route::put('/machines/{asset_number}', [MachineryController::class, 'updateMachine'])->middleware('role:admin,manager');
Route::patch('/machines/{asset_number}', [MachineryController::class, 'updateMachine'])->middleware('role:admin,manager');
Route::delete('/machines/{asset_number}', [MachineryController::class, 'deleteMachine'])->middleware('role:admin,manager');

// Operational status transitions and operating-hour meter logging.
Route::patch('/machines/{asset_number}/status', [MachineryController::class, 'updateStatus'])->middleware('role:admin,manager,technician');
Route::post('/machines/{asset_number}/hours', [MachineryController::class, 'logHours'])->middleware('role:admin,personnel,manager,technician');

// Machine-scoped downtime logging & availability KPIs.
Route::get('/machines/{asset_number}/availability', [DowntimeController::class, 'machineAvailability']);
Route::post('/machines/{asset_number}/downtime', [DowntimeController::class, 'store'])->middleware('role:admin,manager,technician,personnel');
