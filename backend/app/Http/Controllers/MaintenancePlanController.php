<?php

namespace App\Http\Controllers;

use App\Models\Machinery;
use App\Models\MaintenancePlan;
use App\Models\MaintenanceWorkOrder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manages both calendar-based and machine operating-hour-based maintenance plans,
 * computes upcoming and overdue alerts, generates schedules, and spawns preventive
 * work orders from active plans.
 */
class MaintenancePlanController extends Controller
{
    /**
     * List preventive maintenance plans with optional filters (`asset_number`,
     * `schedule_type`, `is_active`, and `alert_status`).
     *
     * Each returned plan includes a `schedule_status` object computed against
     * today's date (for calendar plans) or the machine's live operating hours
     * (for operating-hour plans).
     */
    public function getAllMaintenancePlans(Request $request): JsonResponse
    {
        $query = MaintenancePlan::with(['machinery', 'creator'])->latest();

        if ($request->filled('asset_number')) {
            $assetNumber = $request->query('asset_number');
            $query->whereHas('machinery', fn ($q) => $q->where('asset_number', $assetNumber));
        }

        if ($request->filled('schedule_type')) {
            $query->where('schedule_type', $request->query('schedule_type'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $plans = $query->get()->map(function (MaintenancePlan $plan) {
            $plan->setAttribute('schedule_status', $plan->evaluateScheduleStatus());

            return $plan;
        });

        if ($request->filled('alert_status')) {
            $targetStatus = $request->query('alert_status');
            $plans = $plans->filter(
                fn (MaintenancePlan $plan) => ($plan->schedule_status['alert_status'] ?? null) === $targetStatus
            )->values();
        }

        return response()->json([
            'success' => true,
            'plans' => $plans,
        ], 200);
    }

    /**
     * Create a new calendar-based or operating-hour-based preventive plan for
     * the specified machine.
     *
     * If `next_due_date` (or `next_due_hours`) is omitted, it is automatically
     * derived from `last_performed_date` + `interval_days` (or the machine's
     * current/last-performed `operating_hours` + `interval_hours`).
     */
    public function addNewMaintenancePlan(Request $request, string $asset_number): JsonResponse
    {
        $machine = Machinery::where('asset_number', $asset_number)->firstOrFail();

        $validated = $request->validate([
            'plan_name' => 'required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'schedule_type' => 'required|in:calendar,operating_hours',

            // Calendar-based scheduling fields
            'interval_days' => 'exclude_unless:schedule_type,calendar|required|integer|min:1',
            'next_due_date' => 'exclude_unless:schedule_type,calendar|sometimes|nullable|date',
            'lead_time_days' => 'exclude_unless:schedule_type,calendar|sometimes|integer|min:0',

            // Operating-hour-based scheduling fields
            'interval_hours' => 'exclude_unless:schedule_type,operating_hours|required|numeric|min:0.01',
            'next_due_hours' => 'exclude_unless:schedule_type,operating_hours|sometimes|nullable|numeric|min:0',
            'lead_time_hours' => 'exclude_unless:schedule_type,operating_hours|sometimes|numeric|min:0',

            'last_performed_date' => 'sometimes|nullable|date',
            'last_performed_hours' => 'sometimes|nullable|numeric|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $scheduleType = $validated['schedule_type'];
        $lastPerformedDate = $validated['last_performed_date'] ?? null;
        $lastPerformedHours = $validated['last_performed_hours'] ?? null;

        $nextDueDate = null;
        $nextDueHours = null;

        if ($scheduleType === 'calendar') {
            $baseDate = $lastPerformedDate ? Carbon::parse($lastPerformedDate) : now();
            $nextDueDate = isset($validated['next_due_date'])
                ? Carbon::parse($validated['next_due_date'])->toDateString()
                : $baseDate->copy()->addDays((int) $validated['interval_days'])->toDateString();
        } else {
            $baseHours = $lastPerformedHours !== null
                ? (float) $lastPerformedHours
                : (float) $machine->operating_hours;
            $nextDueHours = isset($validated['next_due_hours'])
                ? round((float) $validated['next_due_hours'], 2)
                : round($baseHours + (float) $validated['interval_hours'], 2);
        }

        $plan = MaintenancePlan::create([
            'machinery_id' => $machine->id,
            'plan_name' => $validated['plan_name'],
            'description' => $validated['description'] ?? null,
            'schedule_type' => $scheduleType,
            'interval_days' => $validated['interval_days'] ?? null,
            'next_due_date' => $nextDueDate,
            'lead_time_days' => $validated['lead_time_days'] ?? 7,
            'interval_hours' => $validated['interval_hours'] ?? null,
            'next_due_hours' => $nextDueHours,
            'lead_time_hours' => $validated['lead_time_hours'] ?? 24,
            'last_performed_date' => $lastPerformedDate,
            'last_performed_hours' => $lastPerformedHours,
            'is_active' => $validated['is_active'] ?? true,
            'created_by' => $request->user()->user_id,
        ]);

        $plan->load(['machinery', 'creator']);
        $plan->setAttribute('schedule_status', $plan->evaluateScheduleStatus());

        return response()->json([
            'success' => true,
            'plan' => $plan,
        ], 201);
    }

    /**
     * Fetch a single preventive maintenance plan by ID with its machine,
     * generated work orders, and live schedule/alert status.
     */
    public function getSpecificMaintenancePlan(string $plan_id): JsonResponse
    {
        $plan = MaintenancePlan::with(['machinery', 'creator', 'workOrders'])
            ->findOrFail($plan_id);

        $plan->setAttribute('schedule_status', $plan->evaluateScheduleStatus());

        return response()->json([
            'success' => true,
            'plan' => $plan,
        ], 200);
    }

    /**
     * Update an existing preventive maintenance plan (name, intervals, due
     * targets, lead times, or active toggle).
     */
    public function updateMaintenancePlan(Request $request, string $plan_id): JsonResponse
    {
        $plan = MaintenancePlan::with('machinery')->findOrFail($plan_id);

        $validated = $request->validate([
            'plan_name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'schedule_type' => 'sometimes|in:calendar,operating_hours',
            'interval_days' => 'sometimes|nullable|integer|min:1',
            'next_due_date' => 'sometimes|nullable|date',
            'lead_time_days' => 'sometimes|integer|min:0',
            'interval_hours' => 'sometimes|nullable|numeric|min:0.01',
            'next_due_hours' => 'sometimes|nullable|numeric|min:0',
            'lead_time_hours' => 'sometimes|numeric|min:0',
            'last_performed_date' => 'sometimes|nullable|date',
            'last_performed_hours' => 'sometimes|nullable|numeric|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $targetType = $validated['schedule_type'] ?? $plan->schedule_type;

        if ($targetType === 'calendar') {
            $intervalDays = $validated['interval_days'] ?? $plan->interval_days;
            if (! $intervalDays) {
                return response()->json([
                    'success' => false,
                    'message' => 'interval_days is required for calendar-based maintenance plans.',
                ], 422);
            }
        } else {
            $intervalHours = $validated['interval_hours'] ?? $plan->interval_hours;
            if (! $intervalHours) {
                return response()->json([
                    'success' => false,
                    'message' => 'interval_hours is required for operating-hour-based maintenance plans.',
                ], 422);
            }
        }

        $plan->fill($validated);

        // If interval changed without an explicit next_due override, recalculate from base.
        if ($targetType === 'calendar' && isset($validated['interval_days']) && ! array_key_exists('next_due_date', $validated)) {
            $base = $plan->last_performed_date ? Carbon::parse($plan->last_performed_date) : now();
            $plan->next_due_date = $base->copy()->addDays((int) $plan->interval_days)->toDateString();
        } elseif ($targetType === 'operating_hours' && isset($validated['interval_hours']) && ! array_key_exists('next_due_hours', $validated)) {
            $baseHours = $plan->last_performed_hours !== null
                ? (float) $plan->last_performed_hours
                : (float) ($plan->machinery?->operating_hours ?? 0);
            $plan->next_due_hours = round($baseHours + (float) $plan->interval_hours, 2);
        }

        $plan->save();
        $plan->refresh()->load(['machinery', 'creator']);
        $plan->setAttribute('schedule_status', $plan->evaluateScheduleStatus());

        return response()->json([
            'success' => true,
            'plan' => $plan,
        ], 200);
    }

    /**
     * Delete a preventive maintenance plan.
     */
    public function deleteMaintenancePlan(string $plan_id): JsonResponse
    {
        $plan = MaintenancePlan::findOrFail($plan_id);
        $plan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Maintenance plan deleted',
        ], 200);
    }

    /**
     * Return upcoming and overdue preventive maintenance alerts across all active
     * plans (both calendar-based and operating-hour-based).
     */
    public function getAlerts(): JsonResponse
    {
        $activePlans = MaintenancePlan::with('machinery')
            ->where('is_active', true)
            ->get()
            ->map(function (MaintenancePlan $plan) {
                $plan->setAttribute('schedule_status', $plan->evaluateScheduleStatus());

                return $plan;
            });

        $overdue = $activePlans->filter(fn ($p) => $p->schedule_status['is_overdue'])->values();
        $upcoming = $activePlans->filter(fn ($p) => $p->schedule_status['is_upcoming'])->values();

        return response()->json([
            'success' => true,
            'summary' => [
                'overdue_count' => $overdue->count(),
                'upcoming_count' => $upcoming->count(),
                'total_active_plans' => $activePlans->count(),
            ],
            'overdue' => $overdue,
            'upcoming' => $upcoming,
        ], 200);
    }

    /**
     * Return the consolidated active maintenance schedule ordered by urgency
     * (overdue plans first, then upcoming, then scheduled).
     */
    public function getSchedules(): JsonResponse
    {
        $priorityRank = [
            'overdue' => 0,
            'upcoming' => 1,
            'scheduled' => 2,
            'unscheduled' => 3,
        ];

        $schedules = MaintenancePlan::with('machinery')
            ->where('is_active', true)
            ->get()
            ->map(function (MaintenancePlan $plan) {
                $plan->setAttribute('schedule_status', $plan->evaluateScheduleStatus());

                return $plan;
            })
            ->sortBy(fn (MaintenancePlan $p) => $priorityRank[$p->schedule_status['alert_status']] ?? 9)
            ->values();

        return response()->json([
            'success' => true,
            'schedules' => $schedules,
        ], 200);
    }

    /**
     * Generate a Preventive Maintenance Work Order directly from an active plan.
     */
    public function generateWorkOrder(Request $request, string $plan_id): JsonResponse
    {
        $plan = MaintenancePlan::with('machinery')->findOrFail($plan_id);

        $validated = $request->validate([
            'assigned_to' => 'sometimes|nullable|integer|exists:users,user_id',
            'priority' => 'sometimes|in:low,medium,high,critical',
            'scheduled_start' => 'sometimes|nullable|date',
            'scheduled_end' => 'sometimes|nullable|date|after_or_equal:scheduled_start',
            'description' => 'sometimes|nullable|string',
            'auto_approve' => 'sometimes|boolean',
        ]);

        $autoApprove = $validated['auto_approve'] ?? true;

        $workOrder = MaintenanceWorkOrder::create([
            'work_order_number' => MaintenanceWorkOrder::generateNumber(),
            'machinery_id' => $plan->machinery_id,
            'maintenance_plan_id' => $plan->id,
            'maintenance_request_id' => null,
            'created_by' => $request->user()->user_id,
            'assigned_to' => $validated['assigned_to'] ?? null,
            'approved_by' => $autoApprove ? $request->user()->user_id : null,
            'approved_at' => $autoApprove ? now() : null,
            'title' => 'PM: ' . $plan->plan_name,
            'description' => $validated['description'] ?? $plan->description,
            'type' => 'preventive',
            'priority' => $validated['priority'] ?? 'medium',
            'status' => $autoApprove ? 'approved' : 'pending_approval',
            'scheduled_start' => $validated['scheduled_start'] ?? ($plan->next_due_date ? Carbon::parse($plan->next_due_date) : now()),
            'scheduled_end' => $validated['scheduled_end'] ?? null,
        ]);

        $workOrder->load(['machinery', 'maintenancePlan', 'assignee']);

        return response()->json([
            'success' => true,
            'work_order' => $workOrder,
        ], 201);
    }

    /**
     * Mark a preventive plan as performed now (or at a specified date/hour meter)
     * and roll forward `next_due_date` / `next_due_hours`.
     */
    public function markCompleted(Request $request, string $plan_id): JsonResponse
    {
        $plan = MaintenancePlan::with('machinery')->findOrFail($plan_id);

        $validated = $request->validate([
            'performed_at' => 'sometimes|nullable|date',
            'performed_hours' => 'sometimes|nullable|numeric|min:0',
        ]);

        $performedAt = isset($validated['performed_at']) ? Carbon::parse($validated['performed_at']) : now();
        $performedHours = isset($validated['performed_hours']) ? (float) $validated['performed_hours'] : null;

        $plan->markPerformed($performedAt, $performedHours);
        $plan->refresh()->load('machinery');
        $plan->setAttribute('schedule_status', $plan->evaluateScheduleStatus());

        return response()->json([
            'success' => true,
            'plan' => $plan,
        ], 200);
    }
}
