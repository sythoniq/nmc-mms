<?php

use App\Http\Controllers\MaintenancePlanController;
use App\Http\Controllers\MaintenanceRequestController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;


// --- Breakdown / Corrective Maintenance Requests ---
Route::get('/maintenance/requests', [MaintenanceRequestController::class, 'getAllMaintenanceRequests']);
Route::post('/maintenance/{asset_number}/requests', [MaintenanceRequestController::class, 'addNewMaintenanceRequest'])
	->middleware('role:admin,manager,technician,personnel');
Route::get('/maintenance/requests/{request_id}', [MaintenanceRequestController::class, 'getSpecificMaintenanceRequest']);
Route::patch('/maintenance/requests/{request_id}', [MaintenanceRequestController::class, 'updateMaintenanceRequest'])
	->middleware('role:admin,manager,technician');
Route::post('/maintenance/requests/{request_id}/assign', [MaintenanceRequestController::class, 'assignTechnician'])
	->middleware('role:admin,manager');
Route::post('/maintenance/requests/{request_id}/approve', [MaintenanceRequestController::class, 'approveRequest'])
	->middleware('role:admin,manager');
Route::post('/maintenance/requests/{request_id}/reject', [MaintenanceRequestController::class, 'rejectRequest'])
	->middleware('role:admin,manager');
Route::post('/maintenance/requests/{request_id}/close', [MaintenanceRequestController::class, 'closeRequest'])
	->middleware('role:admin,manager,technician');
Route::delete('/maintenance/requests/{request_id}/delete', [MaintenanceRequestController::class, 'deleteMaintenanceRequest'])
	->middleware('role:admin,manager');
Route::delete('/maintenance/requests/{request_id}', [MaintenanceRequestController::class, 'deleteMaintenanceRequest'])
	->middleware('role:admin,manager');

// --- Preventive Maintenance Plans, Schedules & Alerts ---
Route::get('/maintenance/plans', [MaintenancePlanController::class, 'getAllMaintenancePlans']);
Route::get('/maintenance/plans/alerts', [MaintenancePlanController::class, 'getAlerts']);
Route::get('/maintenance/alerts', [MaintenancePlanController::class, 'getAlerts']);
Route::get('/maintenance/schedules', [MaintenancePlanController::class, 'getSchedules']);
Route::post('/maintenance/{asset_number}/plans', [MaintenancePlanController::class, 'addNewMaintenancePlan'])
	->middleware('role:admin,manager');
Route::get('/maintenance/plans/{plan_id}', [MaintenancePlanController::class, 'getSpecificMaintenancePlan']);
Route::patch('/maintenance/plans/{plan_id}', [MaintenancePlanController::class, 'updateMaintenancePlan'])
	->middleware('role:admin,manager');
Route::delete('/maintenance/plans/{plan_id}', [MaintenancePlanController::class, 'deleteMaintenancePlan'])
	->middleware('role:admin,manager');
Route::post('/maintenance/plans/{plan_id}/work-order', [MaintenancePlanController::class, 'generateWorkOrder'])
	->middleware('role:admin,manager');
Route::post('/maintenance/plans/{plan_id}/complete', [MaintenancePlanController::class, 'markCompleted'])
	->middleware('role:admin,manager,technician');

// --- Maintenance Work Orders ---
Route::get('/maintenance/work-orders', [WorkOrderController::class, 'index']);
Route::post('/maintenance/work-orders', [WorkOrderController::class, 'store'])
	->middleware('role:admin,manager');
Route::get('/maintenance/work-orders/{work_order_id}', [WorkOrderController::class, 'show']);
Route::patch('/maintenance/work-orders/{work_order_id}', [WorkOrderController::class, 'update'])
	->middleware('role:admin,manager,technician');
Route::post('/maintenance/work-orders/{work_order_id}/approve', [WorkOrderController::class, 'approve'])
	->middleware('role:admin,manager');
Route::post('/maintenance/work-orders/{work_order_id}/reject', [WorkOrderController::class, 'reject'])
	->middleware('role:admin,manager');
Route::post('/maintenance/work-orders/{work_order_id}/start', [WorkOrderController::class, 'start'])
	->middleware('role:admin,manager,technician');
Route::post('/maintenance/work-orders/{work_order_id}/complete', [WorkOrderController::class, 'complete'])
	->middleware('role:admin,manager,technician');
Route::delete('/maintenance/work-orders/{work_order_id}', [WorkOrderController::class, 'destroy'])
	->middleware('role:admin,manager');
