<?php

namespace App\Http\Controllers;

use App\Models\DowntimeLog;
use App\Models\Machinery;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceWorkOrder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Allows operations personnel, technicians, and managers to report machine
 * breakdowns and faults, assign technicians, approve/reject requests (optionally
 * spawning a corrective work order and/or downtime log), and record corrective
 * actions & closure dates.
 */
class MaintenanceRequestController extends Controller
{
    /**
     * List maintenance/breakdown requests with optional filters (`status`,
     * `priority`, `asset_number`, `assigned_to`, `is_breakdown`).
     */
    public function getAllMaintenanceRequests(Request $request): JsonResponse
    {
        $query = MaintenanceRequest::with(['machinery', 'reporter', 'assignee', 'reviewer'])
            ->latest('reported_at');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->query('priority'));
        }

        if ($request->filled('asset_number')) {
            $assetNumber = $request->query('asset_number');
            $query->whereHas('machinery', fn ($q) => $q->where('asset_number', $assetNumber));
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->query('assigned_to'));
        }

        if ($request->has('is_breakdown')) {
            $query->where('is_breakdown', filter_var($request->query('is_breakdown'), FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json([
            'success' => true,
            'requests' => $query->get(),
        ], 200);
    }

    /**
     * Report a new machine breakdown or fault for the given `asset_number`.
     *
     * Automatically sets `reported_by` from the authenticated JWT user. When
     * `log_downtime` is true, it also opens a DowntimeLog and updates the
     * machine's operational status inside a single transaction.
     */
    public function addNewMaintenanceRequest(Request $request, string $asset_number): JsonResponse
    {
        $machine = Machinery::where('asset_number', $asset_number)->firstOrFail();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'fault_category' => 'sometimes|nullable|string|max:255',
            'is_breakdown' => 'sometimes|boolean',
            'priority' => 'sometimes|in:low,medium,high,critical',
            'breakdown_occurred_at' => 'sometimes|nullable|date',
            'assigned_to' => 'sometimes|nullable|integer|exists:users,user_id',
            'log_downtime' => 'sometimes|boolean',
            'affected_operations' => 'sometimes|nullable|string|max:255',
        ]);

        $isBreakdown = $validated['is_breakdown'] ?? true;
        $occurredAt = isset($validated['breakdown_occurred_at'])
            ? Carbon::parse($validated['breakdown_occurred_at'])
            : ($isBreakdown ? now() : null);

        $result = DB::transaction(function () use ($request, $machine, $validated, $isBreakdown, $occurredAt) {
            $maintenance = MaintenanceRequest::create([
                'machinery_id' => $machine->id,
                'reported_by' => $request->user()->user_id,
                'assigned_to' => $validated['assigned_to'] ?? null,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'fault_category' => $validated['fault_category'] ?? null,
                'is_breakdown' => $isBreakdown,
                'priority' => $validated['priority'] ?? 'medium',
                'status' => 'pending',
                'reported_at' => now(),
                'breakdown_occurred_at' => $occurredAt,
            ]);

            $downtimeLog = null;
            if ($validated['log_downtime'] ?? false) {
                $downtimeLog = DowntimeLog::create([
                    'machinery_id' => $machine->id,
                    'maintenance_request_id' => $maintenance->id,
                    'reported_by' => $request->user()->user_id,
                    'downtime_type' => $isBreakdown ? 'breakdown' : 'other',
                    'started_at' => $occurredAt ?? now(),
                    'cause' => $validated['title'] . ': ' . $validated['description'],
                    'affected_operations' => $validated['affected_operations'] ?? null,
                ]);

                $machine->status = 'out_of_service';
                $machine->save();
            }

            return [$maintenance, $downtimeLog];
        });

        [$maintenance, $downtimeLog] = $result;
        $maintenance->load(['machinery', 'reporter', 'assignee']);

        return response()->json([
            'success' => true,
            'request' => $maintenance,
            'downtime_log' => $downtimeLog,
        ], 201);
    }

    /**
     * Fetch a single breakdown/maintenance request by ID along with related
     * work orders and downtime logs.
     */
    public function getSpecificMaintenanceRequest(string $request_id): JsonResponse
    {
        $maintenanceRequest = MaintenanceRequest::with([
            'machinery',
            'reporter',
            'assignee',
            'reviewer',
            'workOrders',
            'downtimeLogs',
        ])->findOrFail($request_id);

        return response()->json([
            'success' => true,
            'request' => $maintenanceRequest,
        ], 200);
    }

    /**
     * Update fault details, priority, or corrective action notes on a request.
     */
    public function updateMaintenanceRequest(Request $request, string $request_id): JsonResponse
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($request_id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'fault_category' => 'sometimes|nullable|string|max:255',
            'is_breakdown' => 'sometimes|boolean',
            'priority' => 'sometimes|in:low,medium,high,critical',
            'breakdown_occurred_at' => 'sometimes|nullable|date',
            'assigned_to' => 'sometimes|nullable|integer|exists:users,user_id',
            'corrective_action' => 'sometimes|nullable|string',
        ]);

        $maintenanceRequest->fill($validated);
        $maintenanceRequest->save();

        return response()->json([
            'success' => true,
            'request' => $maintenanceRequest->fresh(['machinery', 'reporter', 'assignee', 'reviewer']),
        ], 200);
    }

    /**
     * Assign a technician to investigate/resolve a breakdown request.
     */
    public function assignTechnician(Request $request, string $request_id): JsonResponse
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($request_id);

        $validated = $request->validate([
            'assigned_to' => 'required|integer|exists:users,user_id',
        ]);

        $maintenanceRequest->assigned_to = $validated['assigned_to'];
        $maintenanceRequest->save();

        return response()->json([
            'success' => true,
            'request' => $maintenanceRequest->fresh(['machinery', 'reporter', 'assignee']),
        ], 200);
    }

    /**
     * Approve a pending maintenance request and optionally auto-generate an
     * approved corrective MaintenanceWorkOrder in the same transaction.
     */
    public function approveRequest(Request $request, string $request_id): JsonResponse
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($request_id);

        if ($maintenanceRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => "Only pending requests can be approved (current status: {$maintenanceRequest->status}).",
            ], 422);
        }

        $validated = $request->validate([
            'assigned_to' => 'sometimes|nullable|integer|exists:users,user_id',
            'create_work_order' => 'sometimes|boolean',
            'scheduled_start' => 'sometimes|nullable|date',
            'scheduled_end' => 'sometimes|nullable|date|after_or_equal:scheduled_start',
        ]);

        [$maintenanceRequest, $workOrder] = DB::transaction(function () use ($request, $maintenanceRequest, $validated) {
            if (array_key_exists('assigned_to', $validated)) {
                $maintenanceRequest->assigned_to = $validated['assigned_to'];
            }

            $maintenanceRequest->status = 'approved';
            $maintenanceRequest->reviewed_by = $request->user()->user_id;
            $maintenanceRequest->reviewed_at = now();
            $maintenanceRequest->save();

            $workOrder = null;
            if ($validated['create_work_order'] ?? true) {
                $workOrder = MaintenanceWorkOrder::create([
                    'work_order_number' => MaintenanceWorkOrder::generateNumber(),
                    'machinery_id' => $maintenanceRequest->machinery_id,
                    'maintenance_plan_id' => null,
                    'maintenance_request_id' => $maintenanceRequest->id,
                    'created_by' => $request->user()->user_id,
                    'assigned_to' => $maintenanceRequest->assigned_to,
                    'approved_by' => $request->user()->user_id,
                    'approved_at' => now(),
                    'title' => $maintenanceRequest->title,
                    'description' => $maintenanceRequest->description,
                    'type' => 'corrective',
                    'priority' => $maintenanceRequest->priority,
                    'status' => 'approved',
                    'scheduled_start' => $validated['scheduled_start'] ?? now(),
                    'scheduled_end' => $validated['scheduled_end'] ?? null,
                ]);
            }

            return [$maintenanceRequest, $workOrder];
        });

        return response()->json([
            'success' => true,
            'request' => $maintenanceRequest->fresh(['machinery', 'reporter', 'assignee', 'reviewer']),
            'work_order' => $workOrder?->load(['machinery', 'assignee']),
        ], 200);
    }

    /**
     * Reject a pending maintenance request with an optional explanation.
     */
    public function rejectRequest(Request $request, string $request_id): JsonResponse
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($request_id);

        if ($maintenanceRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => "Only pending requests can be rejected (current status: {$maintenanceRequest->status}).",
            ], 422);
        }

        $validated = $request->validate([
            'rejection_reason' => 'sometimes|nullable|string',
        ]);

        $maintenanceRequest->status = 'rejected';
        $maintenanceRequest->reviewed_by = $request->user()->user_id;
        $maintenanceRequest->reviewed_at = now();
        $maintenanceRequest->rejection_reason = $validated['rejection_reason'] ?? null;
        $maintenanceRequest->save();

        return response()->json([
            'success' => true,
            'request' => $maintenanceRequest->fresh(['machinery', 'reporter', 'reviewer']),
        ], 200);
    }

    /**
     * Record the corrective action taken and close out a breakdown request.
     */
    public function closeRequest(Request $request, string $request_id): JsonResponse
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($request_id);

        $validated = $request->validate([
            'corrective_action' => 'required|string',
            'closed_at' => 'sometimes|nullable|date',
        ]);

        $maintenanceRequest->corrective_action = $validated['corrective_action'];
        $maintenanceRequest->closed_at = isset($validated['closed_at'])
            ? Carbon::parse($validated['closed_at'])
            : now();

        if ($maintenanceRequest->status === 'pending') {
            $maintenanceRequest->status = 'approved';
            $maintenanceRequest->reviewed_by = $request->user()->user_id;
            $maintenanceRequest->reviewed_at = now();
        }

        $maintenanceRequest->save();

        return response()->json([
            'success' => true,
            'request' => $maintenanceRequest->fresh(['machinery', 'reporter', 'assignee', 'reviewer']),
        ], 200);
    }

    /**
     * Delete a maintenance request record.
     */
    public function deleteMaintenanceRequest(string $request_id): JsonResponse
    {
        $maintenanceRequest = MaintenanceRequest::findOrFail($request_id);
        $maintenanceRequest->delete();

        return response()->json([
            'success' => true,
            'message' => 'Request deleted',
        ], 200);
    }
}
