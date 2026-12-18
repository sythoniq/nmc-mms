<?php

namespace App\Http\Controllers;

use App\Models\Machinery;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Handles registering machines with unique asset numbers, querying/filtering
 * the equipment inventory, updating machine metadata and operational status,
 * and logging operating-hour meter readings used by preventive maintenance plans.
 */
class MachineryController extends Controller
{
    /**
     * List registered machines with optional filtering by status, department,
     * category, location, or a free-text search across asset number, name,
     * manufacturer, model, and serial number.
     */
    public function getMachines(Request $request): JsonResponse
    {
        $query = Machinery::query()->orderBy('asset_number');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('department')) {
            $query->where('department', $request->query('department'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->filled('location')) {
            $query->where('location', $request->query('location'));
        }

        if ($request->filled('search')) {
            $term = '%' . $request->query('search') . '%';
            $query->where(function ($sub) use ($term) {
                $sub->where('asset_number', 'like', $term)
                    ->orWhere('machinery_name', 'like', $term)
                    ->orWhere('manufacturer', 'like', $term)
                    ->orWhere('model', 'like', $term)
                    ->orWhere('serial_number', 'like', $term);
            });
        }

        return response()->json([
            'success' => true,
            'machines' => $query->get(),
        ], 200);
    }

    /**
     * Fetch a single machine by its unique `asset_number`, along with its
     * preventive plans, recent breakdown requests, work orders, and downtime logs.
     */
    public function getSpecificMachine(string $asset_number): JsonResponse
    {
        $machine = Machinery::with([
            'maintenancePlans',
            'maintenanceRequests' => fn ($q) => $q->latest('reported_at')->limit(10),
            'workOrders' => fn ($q) => $q->latest()->limit(10),
            'downtimeLogs' => fn ($q) => $q->latest('started_at')->limit(10),
        ])->where('asset_number', $asset_number)->firstOrFail();

        return response()->json([
            'success' => true,
            'machine' => $machine,
        ], 200);
    }

    /**
     * Register a new machine in the Machinery Register.
     *
     * Validates all specification fields (asset number, name, category,
     * manufacturer, model, serial number, location, department, acquisition and
     * installation dates, operating hours, status, and description).
     */
    public function addNewMachine(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'asset_number' => 'required|string|max:255|unique:machineries,asset_number',
            'machinery_name' => 'required|string|max:255',
            'category' => 'sometimes|nullable|string|max:255',
            'manufacturer' => 'sometimes|nullable|string|max:255',
            'model' => 'sometimes|nullable|string|max:255',
            'serial_number' => 'sometimes|nullable|string|max:255|unique:machineries,serial_number',
            'location' => 'sometimes|nullable|string|max:255',
            'department' => 'sometimes|nullable|string|max:255',
            'operating_hours' => 'sometimes|numeric|min:0',
            'acquisition_date' => 'sometimes|nullable|date',
            'installation_date' => 'sometimes|nullable|date',
            'status' => 'sometimes|in:operational,under_maintenance,out_of_service',
            'description' => 'sometimes|nullable|string',
        ]);

        $machine = Machinery::create([
            'asset_number' => $validated['asset_number'],
            'machinery_name' => $validated['machinery_name'],
            'category' => $validated['category'] ?? null,
            'manufacturer' => $validated['manufacturer'] ?? null,
            'model' => $validated['model'] ?? null,
            'serial_number' => $validated['serial_number'] ?? null,
            'location' => $validated['location'] ?? null,
            'department' => $validated['department'] ?? null,
            'operating_hours' => $validated['operating_hours'] ?? 0,
            'acquisition_date' => $validated['acquisition_date'] ?? null,
            'installation_date' => $validated['installation_date'] ?? null,
            'status' => $validated['status'] ?? 'operational',
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'machine' => $machine,
        ], 201);
    }

    /**
     * Update an existing machine's register details.
     *
     * Uniqueness rules on `asset_number` and `serial_number` ignore the current
     * machine record so partial updates succeed cleanly.
     */
    public function updateMachine(Request $request, string $asset_number): JsonResponse
    {
        $machine = Machinery::where('asset_number', $asset_number)->firstOrFail();

        $validated = $request->validate([
            'asset_number' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('machineries', 'asset_number')->ignore($machine->id),
            ],
            'machinery_name' => 'sometimes|required|string|max:255',
            'category' => 'sometimes|nullable|string|max:255',
            'manufacturer' => 'sometimes|nullable|string|max:255',
            'model' => 'sometimes|nullable|string|max:255',
            'serial_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                Rule::unique('machineries', 'serial_number')->ignore($machine->id),
            ],
            'location' => 'sometimes|nullable|string|max:255',
            'department' => 'sometimes|nullable|string|max:255',
            'operating_hours' => 'sometimes|numeric|min:0',
            'acquisition_date' => 'sometimes|nullable|date',
            'installation_date' => 'sometimes|nullable|date',
            'status' => 'sometimes|in:operational,under_maintenance,out_of_service',
            'description' => 'sometimes|nullable|string',
        ]);

        $machine->fill($validated);
        $machine->save();

        return response()->json([
            'success' => true,
            'machine' => $machine->fresh(),
        ], 200);
    }

    /**
     * Delete a machine from the register.
     *
     * Because maintenance plans, requests, work orders, and downtime logs enforce
     * `restrictOnDelete`, machines with historical records cannot be deleted
     * silently and return a 409 conflict explaining why.
     */
    public function deleteMachine(string $asset_number): JsonResponse
    {
        $machine = Machinery::where('asset_number', $asset_number)->firstOrFail();

        try {
            $machine->delete();
        } catch (QueryException) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete machine with existing maintenance or downtime history. Mark it out_of_service instead.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Machine deleted',
        ], 200);
    }

    /**
     * Update only the machine's operational status (`operational`,
     * `under_maintenance`, or `out_of_service`).
     */
    public function updateStatus(Request $request, string $asset_number): JsonResponse
    {
        $machine = Machinery::where('asset_number', $asset_number)->firstOrFail();

        $validated = $request->validate([
            'status' => 'required|in:operational,under_maintenance,out_of_service',
        ]);

        $machine->status = $validated['status'];
        $machine->save();

        return response()->json([
            'success' => true,
            'machine' => $machine,
        ], 200);
    }

    /**
     * Add newly run operating hours to the machine's meter reading and
     * immediately surface any active operating-hour preventive plans that have
     * become `upcoming` or `overdue`.
     */
    public function logHours(Request $request, string $asset_number): JsonResponse
    {
        $machine = Machinery::where('asset_number', $asset_number)->firstOrFail();

        $validated = $request->validate([
            'hours' => 'required|numeric|min:0.01',
        ]);

        $machine->increment('operating_hours', (float) $validated['hours']);
        $machine->refresh();

        // Evaluate operating-hour preventive plans right after updating the meter
        // so callers immediately see whether any maintenance thresholds were crossed.
        $triggeredAlerts = $machine->maintenancePlans()
            ->where('is_active', true)
            ->where('schedule_type', 'operating_hours')
            ->with('machinery')
            ->get()
            ->map(function ($plan) {
                $status = $plan->evaluateScheduleStatus();
                $plan->setAttribute('schedule_status', $status);

                return $plan;
            })
            ->filter(fn ($plan) => $plan->schedule_status['is_overdue'] || $plan->schedule_status['is_upcoming'])
            ->values();

        return response()->json([
            'success' => true,
            'machine' => $machine,
            'triggered_alerts' => $triggeredAlerts,
        ], 200);
    }
}
