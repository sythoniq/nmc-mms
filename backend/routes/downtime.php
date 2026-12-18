<?php

use App\Http\Controllers\DowntimeController;
use Illuminate\Support\Facades\Route;

/*
| Provides fleet-wide downtime listing, period availability & trend summary,
| updating/restoring open downtime events, and deleting erroneous entries.
| Static `/downtime/summary` is defined before parameterized `{downtime_id}`.
*/

Route::get('/downtime', [DowntimeController::class, 'index']);
Route::get('/downtime/summary', [DowntimeController::class, 'summary']);
Route::get('/downtime/{downtime_id}', [DowntimeController::class, 'show']);
Route::patch('/downtime/{downtime_id}', [DowntimeController::class, 'update'])
    ->middleware('role:admin,manager,technician');
Route::post('/downtime/{downtime_id}/restore', [DowntimeController::class, 'restore'])
    ->middleware('role:admin,manager,technician');
Route::delete('/downtime/{downtime_id}', [DowntimeController::class, 'destroy'])
    ->middleware('role:admin,manager');
