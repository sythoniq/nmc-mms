<?php

namespace App\Http\Controllers;

use App\Models\DowntimeLog;
use App\Models\Machinery;
use App\Models\MaintenancePlan;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceWorkOrder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller for Maintenance Work Orders (Spec Section 3.4).
 *
 * Manages the full lifecycle of preventive and corrective work orders:
 * creation, approval/rejection, starting work (including machine status and
 * downtime tracking), and completing work (automatically advancing preventive
 * maintenance plans, closing linked breakdown requests, and closing downtime).
 */
class WorkOrderController extends Controller
{
    /**
     * List work orders with optional filtering by `status`, `type`, `priority`,
     * `asset_number`, or `assigned_to`.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MaintenanceWorkOrder::with([
            'machinery',
            'maintenancePlan',
            'maintenanceRequest',
            'creator',
            'assignee',
            'approver',
        ])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->query('priority'));
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->query('assigned_to'));
        }

        if ($request->filled('asset_number')) {
            $assetNumber = $request->query('asset_number');
            $query->whereHas('machinery', fn ($q) => $q->where('asset_number', $assetNumber));
        }

        return response()->json([
            'success' => true,
            'work_orders' => $query->get(),
        ], 200);
    }

    /**
     * Create a new preventive or corrective work order.
     *
     * Supports targeting a machine by `asset_number` or `machinery_id`, and
     * enforces that a preventive work order does not simultaneously link to a
     * corrective request (and vice versa).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'asset_number' => 'required_without:machinery_id|string|exists:machineries,asset_number',
            'machinery_id' => 'required_without:asset_number|integer|exists:machineries,id',
            'maintenance_plan_id' => 'sometimes|nullable|integer|exists:maintenance_plans,id',
            'maintenance_request_id' => 'sometimes|nullable|integer|exists:maintenance_requests,id',
            'assigned_to' => 'sometimes|nullable|integer|exists:users,user_id',
            'title' => 'required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'type' => 'required|in:preventive,corrective',
            'priority' => 'sometimes|in:low,medium,high,critical',
            'scheduled_start' => 'sometimes|nullable|date',
            'scheduled_end' => 'sometimes|nullable|date|after_or_equal:scheduled_start',
            'materials_used' => 'sometimes|nullable|string',
        ]);

        if (! empty($validated['maintenance_plan_id']) && ! empty($validated['maintenance_request_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'A work order may reference either maintenance_plan_id or maintenance_request_id, not both.',
            ], 422);
        }

        $machine = isset($validated['machinery_id'])
            ? Machinery::findOrFail($validated['machinery_id'])
            : Machinery::where('asset_number', $validated['asset_number'])->firstOrFail();

        if (! empty($validated['maintenance_plan_id'])) {
            $plan = MaintenancePlan::findOrFail($validated['maintenance_plan_id']);
            if ($plan->machinery_id !== $machine->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'The supplied maintenance_plan_id does not belong to this machine.',
                ], 422);
            }
        }

        if (! empty($validated['maintenance_request_id'])) {
            $req = MaintenanceRequest::findOrFail($validated['maintenance_request_id']);
            if ($req->machinery_id !== $machine->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'The supplied maintenance_request_id does not belong to this machine.',
                ], 422);
            }
        }

        $workOrder = MaintenanceWorkOrder::create([
            'work_order_number' => MaintenanceWorkOrder::generateNumber(),
            'machinery_id' => $machine->id,
            'maintenance_plan_id' => $validated['maintenance_plan_id'] ?? null,
            'maintenance_request_id' => $validated['maintenance_request_id'] ?? null,
            'created_by' => $request->user()->user_id,
            'assigned_to' => $validated['assigned_to'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'priority' => $validated['priority'] ?? 'medium',
            'status' => 'pending_approval',
            'scheduled_start' => $validated['scheduled_start'] ?? null,
            'scheduled_end' => $validated['scheduled_end'] ?? null,
            'materials_used' => $validated['materials_used'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'work_order' => $workOrder->load(['machinery', 'maintenancePlan', 'maintenanceRequest', 'assignee']),
        ], 201);
    }

    /**
     * Show a single work order looked up by numeric `id` or `work_order_number`.
     */
    public function show(string $work_order_id): JsonResponse
    {
        $workOrder = $this->findWorkOrder($work_order_id);
        $workOrder->load([
            'machinery',
            'maintenancePlan',
            'maintenanceRequest',
            'creator',
            'assignee',
            'approver',
            'downtimeLogs',
        ]);

        return response()->json([
            'success' => true,
            'work_order' => $workOrder,
        ], 200);
    }

    /**
     * Update work order details such as assigned personnel, planned dates,
     * description, priority, or materials used.
     */
    public function update(Request $request, string $work_order_id): JsonResponse
    {
        $workOrder = $this->findWorkOrder($work_order_id);

        $validated = $request->validate([
            'assigned_to' => 'sometimes|nullable|integer|exists:users,user_id',
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'priority' => 'sometimes|in:low,medium,high,critical',
            'status' => 'sometimes|in:pending_approval,approved,rejected,in_progress,completed,cancelled',
            'scheduled_start' => 'sometimes|nullable|date',
            'scheduled_end' => 'sometimes|nullable|date',
            'materials_used' => 'sometimes|nullable|string',
            'completion_notes' => 'sometimes|nullable|string',
            'downtime_cause' => 'sometimes|nullable|string',
            'affected_operations' => 'sometimes|nullable|string|max:255',
        ]);

        $workOrder->fill($validated);
        $workOrder->save();

        return response()->json([
            'success' => true,
            'work_order' => $workOrder->fresh(['machinery', 'maintenancePlan', 'maintenanceRequest', 'assignee']),
        ], 200);
    }

    /**
     * Approve a pending work order so a technician can begin execution.
     */
    public function approve(Request $request, string $work_order_id): JsonResponse
    {
        $workOrder = $this->findWorkOrder($work_order_id);

        if ($workOrder->status !== 'pending_approval') {
            return response()->json([
                'success' => false,
                'message' => "Only pending_approval work orders can be approved (current status: {$workOrder->status}).",
            ], 422);
        }

        $validated = $request->validate([
            'assigned_to' => 'sometimes|nullable|integer|exists:users,user_id',
        ]);

        if (array_key_exists('assigned_to', $validated)) {
            $workOrder->assigned_to = $validated['assigned_to'];
        }

        $workOrder->status = 'approved';
        $workOrder->approved_by = $request->user()->user_id;
        $workOrder->approved_at = now();
        $workOrder->save();

        return response()->json([
            'success' => true,
            'work_order' => $workOrder->fresh(['machinery', 'assignee', 'approver']),
        ], 200);
    }

    /**
     * Reject a pending work order.
     */
    public function reject(Request $request, string $work_order_id): JsonResponse
    {
        $workOrder = $this->findWorkOrder($work_order_id);

        if ($workOrder->status !== 'pending_approval') {
            return response()->json([
                'success' => false,
                'message' => "Only pending_approval work orders can be rejected (current status: {$workOrder->status}).",
            ], 422);
        }

        $validated = $request->validate([
            'completion_notes' => 'sometimes|nullable|string',
        ]);

        $workOrder->status = 'rejected';
        $workOrder->approved_by = $request->user()->user_id;
        $workOrder->approved_at = now();
        if (isset($validated['completion_notes'])) {
            $workOrder->completion_notes = $validated['completion_notes'];
        }
        $workOrder->save();

        return response()->json([
            'success' => true,
            'work_order' => $workOrder->fresh(['machinery', 'approver']),
        ], 200);
    }

    /**
     * Start execution on an approved (or pending) work order.
     *
     * Marks the machine as `under_maintenance` and optionally opens a
     * corresponding DowntimeLog when `record_downtime` is enabled.
     */
    public function start(Request $request, string $work_order_id): JsonResponse
    {
        $workOrder = $this->findWorkOrder($work_order_id);

        if (! in_array($workOrder->status, ['approved', 'pending_approval'], true)) {
            return response()->json([
                'success' => false,
                'message' => "Cannot start a work order in status '{$workOrder->status}'.",
            ], 422);
        }

        $validated = $request->validate([
            'started_at' => 'sometimes|nullable|date',
            'record_downtime' => 'sometimes|boolean',
            'downtime_started_at' => 'sometimes|nullable|date',
            'downtime_cause' => 'sometimes|nullable|string',
            'affected_operations' => 'sometimes|nullable|string|max:255',
        ]);

        $startedAt = isset($validated['started_at']) ? Carbon::parse($validated['started_at']) : now();
        $recordDowntime = $validated['record_downtime'] ?? false;

        DB::transaction(function () use ($request, $workOrder, $validated, $startedAt, $recordDowntime) {
            $workOrder->status = 'in_progress';
            $workOrder->started_at = $startedAt;

            if ($recordDowntime || isset($validated['downtime_started_at'])) {
                $dtStart = isset($validated['downtime_started_at'])
                    ? Carbon::parse($validated['downtime_started_at'])
                    : $startedAt;

                $workOrder->downtime_started_at = $dtStart;
                $workOrder->downtime_cause = $validated['downtime_cause'] ?? $workOrder->downtime_cause ?? $workOrder->title;
                $workOrder->affected_operations = $validated['affected_operations'] ?? $workOrder->affected_operations;

                DowntimeLog::create([
                    'machinery_id' => $workOrder->machinery_id,
                    'work_order_id' => $workOrder->id,
                    'maintenance_request_id' => $workOrder->maintenance_request_id,
                    'reported_by' => $request->user()->user_id,
                    'downtime_type' => $workOrder->type === 'preventive' ? 'preventive_maintenance' : 'breakdown',
                    'started_at' => $dtStart,
                    'cause' => $workOrder->downtime_cause,
                    'affected_operations' => $workOrder->affected_operations,
                ]);
            }

            $workOrder->save();

            // Place the machine under maintenance while work is actively underway.
            $machine = $workOrder->machinery;
            if ($machine && $machine->status !== 'out_of_service') {
                $machine->status = 'under_maintenance';
                $machine->save();
            }
        });

        return response()->json([
            'success' => true,
            'work_order' => $workOrder->fresh(['machinery', 'downtimeLogs', 'assignee']),
        ], 200);
    }

    /**
     * Complete a work order, recording actual completion date, materials used,
     * and completion notes.
     *
     * Side effects performed atomically inside a DB transaction:
     * 1. Closes any open DowntimeLog associated with this work order.
     * 2. Advances `next_due_date` / `next_due_hours` on the linked MaintenancePlan
     *    if this was a preventive work order.
     * 3. Closes the linked MaintenanceRequest with corrective action notes if this
     *    was a corrective work order.
     * 4. Restores machine status to `operational` if no other open downtime logs exist.
     */
    public function complete(Request $request, string $work_order_id): JsonResponse
    {
        $workOrder = $this->findWorkOrder($work_order_id);

        if (in_array($workOrder->status, ['completed', 'cancelled', 'rejected'], true)) {
            return response()->json([
                'success' => false,
                'message' => "Work order is already '{$workOrder->status}'.",
            ], 422);
        }

        $validated = $request->validate([
            'completed_at' => 'sometimes|nullable|date',
            'downtime_ended_at' => 'sometimes|nullable|date',
            'completion_notes' => 'sometimes|nullable|string',
            'materials_used' => 'sometimes|nullable|string',
            'machine_status' => 'sometimes|in:operational,under_maintenance,out_of_service',
        ]);

        $completedAt = isset($validated['completed_at']) ? Carbon::parse($validated['completed_at']) : now();

        DB::transaction(function () use ($workOrder, $validated, $completedAt) {
            $workOrder->status = 'completed';
            $workOrder->started_at = $workOrder->started_at ?? $completedAt;
            $workOrder->completed_at = $completedAt;
            $workOrder->completion_notes = $validated['completion_notes'] ?? $workOrder->completion_notes;
            $workOrder->materials_used = $validated['materials_used'] ?? $workOrder->materials_used;

            $downtimeEndedAt = isset($validated['downtime_ended_at'])
                ? Carbon::parse($validated['downtime_ended_at'])
                : ($workOrder->downtime_started_at ? $completedAt : null);

            if ($downtimeEndedAt) {
                $workOrder->downtime_ended_at = $downtimeEndedAt;
            }

            $workOrder->save();

            // Close any open downtime logs tied to this work order (or its request).
            $openDowntimes = DowntimeLog::whereNull('ended_at')
                ->where(function ($q) use ($workOrder) {
                    $q->where('work_order_id', $workOrder->id);
                    if ($workOrder->maintenance_request_id) {
                        $q->orWhere('maintenance_request_id', $workOrder->maintenance_request_id);
                    }
                })
                ->get();

            foreach ($openDowntimes as $log) {
                $end = $downtimeEndedAt ?? $completedAt;
                $log->ended_at = $end;
                $log->duration_minutes = max(0, (int) round($log->started_at->diffInSeconds($end) / 60));
                $log->resolution_notes = $workOrder->completion_notes;
                $log->save();
            }

            // Advance preventive schedule if this work order came from a plan.
            if ($workOrder->maintenance_plan_id && $workOrder->maintenancePlan) {
                $workOrder->maintenancePlan->loadMissing('machinery');
                $workOrder->maintenancePlan->markPerformed($completedAt);
            }

            // Close linked breakdown request with corrective action details.
            if ($workOrder->maintenance_request_id && $workOrder->maintenanceRequest) {
                $req = $workOrder->maintenanceRequest;
                $req->corrective_action = $workOrder->completion_notes ?? $req->corrective_action ?? 'Resolved via work order ' . $workOrder->work_order_number;
                $req->closed_at = $completedAt;
                $req->save();
            }

            // Restore machine status unless caller specifies otherwise or another stoppage is open.
            $machine = $workOrder->machinery;
            if ($machine) {
                if (isset($validated['machine_status'])) {
                    $machine->status = $validated['machine_status'];
                    $machine->save();
                } else {
                    $hasOtherOpenDowntime = DowntimeLog::where('machinery_id', $machine->id)
                        ->whereNull('ended_at')
                        ->exists();

                    if (! $hasOtherOpenDowntime) {
                        $machine->status = 'operational';
                        $machine->save();
                    }
                }
            }
        });

        return response()->json([
            'success' => true,
            'work_order' => $workOrder->fresh([
                'machinery',
                'maintenancePlan',
                'maintenanceRequest',
                'downtimeLogs',
                'assignee',
            ]),
        ], 200);
    }

    /**
     * Delete a work order.
     */
    public function destroy(string $work_order_id): JsonResponse
    {
        $workOrder = $this->findWorkOrder($work_order_id);
        $workOrder->delete();

        return response()->json([
            'success' => true,
            'message' => 'Work order deleted',
        ], 200);
    }

    /**
     * Resolve a work order by numeric ID or string `work_order_number`.
     */
    private function findWorkOrder(string $identifier): MaintenanceWorkOrder
    {
        if (ctype_digit($identifier)) {
            return MaintenanceWorkOrder::findOrFail((int) $identifier);
        }

        return MaintenanceWorkOrder::where('work_order_number', $identifier)->firstOrFail();
    }
}
