<?php

namespace App\Http\Controllers;

use App\Models\DowntimeLog;
use App\Models\Machinery;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Records machine stoppage events (breakdown dates, restoration dates, causes,
 * affected operations, durations) and computes machine availability percentages
 * and downtime trends over a configurable reporting window.
 */
class DowntimeController extends Controller
{
    /**
     * List downtime logs with optional filtering by `asset_number`,
     * `downtime_type`, `ongoing` (`true`/`false`), and date window (`from`/`to`).
     */
    public function index(Request $request): JsonResponse
    {
        $query = DowntimeLog::with(['machinery', 'workOrder', 'maintenanceRequest', 'reporter'])
            ->latest('started_at');

        if ($request->filled('asset_number')) {
            $assetNumber = $request->query('asset_number');
            $query->whereHas('machinery', fn ($q) => $q->where('asset_number', $assetNumber));
        }

        if ($request->filled('downtime_type')) {
            $query->where('downtime_type', $request->query('downtime_type'));
        }

        if ($request->has('ongoing')) {
            $ongoing = filter_var($request->query('ongoing'), FILTER_VALIDATE_BOOLEAN);
            if ($ongoing) {
                $query->whereNull('ended_at');
            } else {
                $query->whereNotNull('ended_at');
            }
        }

        if ($request->filled('from')) {
            $from = Carbon::parse($request->query('from'))->startOfDay();
            $query->where(function ($q) use ($from) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>=', $from);
            });
        }

        if ($request->filled('to')) {
            $to = Carbon::parse($request->query('to'))->endOfDay();
            $query->where('started_at', '<=', $to);
        }

        return response()->json([
            'success' => true,
            'downtime_logs' => $query->get(),
        ], 200);
    }

    /**
     * Record a new downtime event for a machine identified by `asset_number`.
     *
     * If `ended_at` is omitted, the stoppage is treated as ongoing and the
     * machine's operational status is automatically updated (`out_of_service` for
     * breakdowns, `under_maintenance` for preventive shutdowns).
     */
    public function store(Request $request, string $asset_number): JsonResponse
    {
        $machine = Machinery::where('asset_number', $asset_number)->firstOrFail();

        $validated = $request->validate([
            'downtime_type' => 'sometimes|in:breakdown,preventive_maintenance,other',
            'started_at' => 'sometimes|nullable|date',
            'ended_at' => 'sometimes|nullable|date|after_or_equal:started_at',
            'cause' => 'required|string',
            'affected_operations' => 'sometimes|nullable|string|max:255',
            'resolution_notes' => 'sometimes|nullable|string',
            'work_order_id' => 'sometimes|nullable|integer|exists:maintenance_work_orders,id',
            'maintenance_request_id' => 'sometimes|nullable|integer|exists:maintenance_requests,id',
        ]);

        $startedAt = isset($validated['started_at']) ? Carbon::parse($validated['started_at']) : now();
        $endedAt = isset($validated['ended_at']) ? Carbon::parse($validated['ended_at']) : null;
        $downtimeType = $validated['downtime_type'] ?? 'breakdown';

        $durationMinutes = $endedAt
            ? (int) round($startedAt->diffInSeconds($endedAt) / 60)
            : null;

        $log = DB::transaction(function () use ($request, $machine, $validated, $downtimeType, $startedAt, $endedAt, $durationMinutes) {
            $log = DowntimeLog::create([
                'machinery_id' => $machine->id,
                'work_order_id' => $validated['work_order_id'] ?? null,
                'maintenance_request_id' => $validated['maintenance_request_id'] ?? null,
                'reported_by' => $request->user()->user_id,
                'downtime_type' => $downtimeType,
                'started_at' => $startedAt,
                'ended_at' => $endedAt,
                'duration_minutes' => $durationMinutes,
                'cause' => $validated['cause'],
                'affected_operations' => $validated['affected_operations'] ?? null,
                'resolution_notes' => $validated['resolution_notes'] ?? null,
            ]);

            // Update machine status while downtime is still ongoing.
            if (! $endedAt) {
                $machine->status = $downtimeType === 'preventive_maintenance'
                    ? 'under_maintenance'
                    : 'out_of_service';
                $machine->save();
            }

            return $log;
        });

        return response()->json([
            'success' => true,
            'downtime_log' => $log->load(['machinery', 'reporter']),
        ], 201);
    }

    /**
     * Fetch a single downtime log by ID.
     */
    public function show(string $downtime_id): JsonResponse
    {
        $log = DowntimeLog::with(['machinery', 'workOrder', 'maintenanceRequest', 'reporter'])
            ->findOrFail($downtime_id);

        return response()->json([
            'success' => true,
            'downtime_log' => $log,
        ], 200);
    }

    /**
     * Update cause, affected operations, timestamps, or resolution notes for an
     * existing downtime log and recompute duration if restored.
     */
    public function update(Request $request, string $downtime_id): JsonResponse
    {
        $log = DowntimeLog::findOrFail($downtime_id);

        $validated = $request->validate([
            'downtime_type' => 'sometimes|in:breakdown,preventive_maintenance,other',
            'started_at' => 'sometimes|date',
            'ended_at' => 'sometimes|nullable|date',
            'cause' => 'sometimes|required|string',
            'affected_operations' => 'sometimes|nullable|string|max:255',
            'resolution_notes' => 'sometimes|nullable|string',
        ]);

        $log->fill($validated);

        if ($log->ended_at && $log->ended_at->lt($log->started_at)) {
            return response()->json([
                'success' => false,
                'message' => 'ended_at must be greater than or equal to started_at.',
            ], 422);
        }

        $log->duration_minutes = $log->ended_at
            ? (int) round($log->started_at->diffInSeconds($log->ended_at) / 60)
            : null;

        $log->save();

        return response()->json([
            'success' => true,
            'downtime_log' => $log->fresh(['machinery', 'reporter']),
        ], 200);
    }

    /**
     * Record machine restoration (`ended_at`), compute total downtime duration,
     * and restore the machine's operational status if no other downtime logs are open.
     */
    public function restore(Request $request, string $downtime_id): JsonResponse
    {
        $log = DowntimeLog::with('machinery')->findOrFail($downtime_id);

        if ($log->ended_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'This downtime event has already been restored.',
            ], 422);
        }

        $validated = $request->validate([
            'ended_at' => 'sometimes|nullable|date',
            'resolution_notes' => 'sometimes|nullable|string',
            'machine_status' => 'sometimes|in:operational,under_maintenance,out_of_service',
        ]);

        $endedAt = isset($validated['ended_at']) ? Carbon::parse($validated['ended_at']) : now();

        if ($endedAt->lt($log->started_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Restoration time cannot precede downtime started_at.',
            ], 422);
        }

        DB::transaction(function () use ($log, $validated, $endedAt) {
            $log->ended_at = $endedAt;
            $log->duration_minutes = (int) round($log->started_at->diffInSeconds($endedAt) / 60);
            if (isset($validated['resolution_notes'])) {
                $log->resolution_notes = $validated['resolution_notes'];
            }
            $log->save();

            $machine = $log->machinery;
            if ($machine) {
                if (isset($validated['machine_status'])) {
                    $machine->status = $validated['machine_status'];
                    $machine->save();
                } else {
                    $stillDown = DowntimeLog::where('machinery_id', $machine->id)
                        ->whereNull('ended_at')
                        ->exists();

                    if (! $stillDown) {
                        $machine->status = 'operational';
                        $machine->save();
                    }
                }
            }
        });

        return response()->json([
            'success' => true,
            'downtime_log' => $log->fresh(['machinery', 'reporter']),
        ], 200);
    }

    /**
     * Delete a downtime log record.
     */
    public function destroy(string $downtime_id): JsonResponse
    {
        $log = DowntimeLog::findOrFail($downtime_id);
        $log->delete();

        return response()->json([
            'success' => true,
            'message' => 'Downtime log deleted',
        ], 200);
    }

    /**
     * Calculate fleet-wide (or single-machine) downtime totals, machine availability
     * percentage, and daily downtime trends across a reporting period.
     *
     * Formula:
     *   Availability (%) = max(0, ((Scheduled Hours - Downtime Hours) / Scheduled Hours) * 100)
     */
    public function summary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => 'sometimes|date',
            'to' => 'sometimes|date|after_or_equal:from',
            'asset_number' => 'sometimes|string|exists:machineries,asset_number',
            'scheduled_hours_per_machine' => 'sometimes|numeric|min:0.01',
        ]);

        $windowEnd = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now();
        $windowStart = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : $windowEnd->copy()->subDays(30)->startOfDay();

        $periodHours = max(1.0, round($windowStart->diffInSeconds($windowEnd) / 3600, 2));
        $scheduledHoursPerMachine = isset($validated['scheduled_hours_per_machine'])
            ? (float) $validated['scheduled_hours_per_machine']
            : $periodHours;

        $machinesQuery = Machinery::query();
        if (isset($validated['asset_number'])) {
            $machinesQuery->where('asset_number', $validated['asset_number']);
        }
        $machines = $machinesQuery->get();

        $logs = DowntimeLog::with('machinery')
            ->whereIn('machinery_id', $machines->pluck('id'))
            ->where('started_at', '<=', $windowEnd)
            ->where(function ($q) use ($windowStart) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>=', $windowStart);
            })
            ->get();

        $perMachine = $machines->map(function (Machinery $machine) use ($logs, $windowStart, $windowEnd, $scheduledHoursPerMachine) {
            $machineLogs = $logs->where('machinery_id', $machine->id);
            $downtimeMinutes = round($machineLogs->sum(
                fn (DowntimeLog $log) => $log->durationMinutesInWindow($windowStart, $windowEnd)
            ), 2);
            $downtimeHours = round($downtimeMinutes / 60, 2);
            $availability = round(
                max(0.0, (($scheduledHoursPerMachine - $downtimeHours) / $scheduledHoursPerMachine) * 100),
                2
            );

            return [
                'machinery_id' => $machine->id,
                'asset_number' => $machine->asset_number,
                'machinery_name' => $machine->machinery_name,
                'department' => $machine->department,
                'incident_count' => $machineLogs->count(),
                'breakdown_count' => $machineLogs->where('downtime_type', 'breakdown')->count(),
                'downtime_minutes' => $downtimeMinutes,
                'downtime_hours' => $downtimeHours,
                'scheduled_hours' => $scheduledHoursPerMachine,
                'availability_percentage' => $availability,
            ];
        })->values();

        $totalDowntimeMinutes = round($perMachine->sum('downtime_minutes'), 2);
        $totalDowntimeHours = round($totalDowntimeMinutes / 60, 2);
        $totalScheduledHours = round($scheduledHoursPerMachine * max(1, $machines->count()), 2);
        $fleetAvailability = $machines->isEmpty()
            ? 100.0
            : round(max(0.0, (($totalScheduledHours - $totalDowntimeHours) / $totalScheduledHours) * 100), 2);

        // Group downtime incidents by start date to expose downtime trend data.
        $dailyTrends = $logs->groupBy(fn (DowntimeLog $log) => $log->started_at->toDateString())
            ->map(function ($dayLogs, string $date) use ($windowStart, $windowEnd) {
                $minutes = round($dayLogs->sum(
                    fn (DowntimeLog $log) => $log->durationMinutesInWindow($windowStart, $windowEnd)
                ), 2);

                return [
                    'date' => $date,
                    'incident_count' => $dayLogs->count(),
                    'downtime_minutes' => $minutes,
                    'downtime_hours' => round($minutes / 60, 2),
                ];
            })
            ->sortBy('date')
            ->values();

        return response()->json([
            'success' => true,
            'period' => [
                'from' => $windowStart->toIso8601String(),
                'to' => $windowEnd->toIso8601String(),
                'scheduled_hours_per_machine' => $scheduledHoursPerMachine,
            ],
            'fleet_summary' => [
                'machine_count' => $machines->count(),
                'total_incidents' => $logs->count(),
                'breakdown_incidents' => $logs->where('downtime_type', 'breakdown')->count(),
                'preventive_incidents' => $logs->where('downtime_type', 'preventive_maintenance')->count(),
                'ongoing_incidents' => $logs->whereNull('ended_at')->count(),
                'total_downtime_minutes' => $totalDowntimeMinutes,
                'total_downtime_hours' => $totalDowntimeHours,
                'availability_percentage' => $fleetAvailability,
            ],
            'machines' => $perMachine,
            'daily_trends' => $dailyTrends,
        ], 200);
    }

    /**
     * Convenience endpoint returning downtime & availability metrics for one machine.
     */
    public function machineAvailability(Request $request, string $asset_number): JsonResponse
    {
        $request->merge(['asset_number' => $asset_number]);

        return $this->summary($request);
    }
}
