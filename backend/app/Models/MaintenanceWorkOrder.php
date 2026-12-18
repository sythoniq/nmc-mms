<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a Maintenance Work Order (either preventive or corrective).
 *
 * Bridges planned preventive schedules (`maintenance_plan_id`) and reported
 * breakdowns (`maintenance_request_id`) to actual execution: assigned personnel,
 * planned dates, start/completion timestamps, materials used, and downtime.
 */
class MaintenanceWorkOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_order_number',
        'machinery_id',
        'maintenance_plan_id',
        'maintenance_request_id',
        'created_by',
        'assigned_to',
        'approved_by',
        'approved_at',
        'title',
        'description',
        'type',
        'priority',
        'status',
        'scheduled_start',
        'scheduled_end',
        'started_at',
        'completed_at',
        'downtime_started_at',
        'downtime_ended_at',
        'downtime_cause',
        'affected_operations',
        'completion_notes',
        'materials_used',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'scheduled_start' => 'datetime',
        'scheduled_end' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'downtime_started_at' => 'datetime',
        'downtime_ended_at' => 'datetime',
    ];

    /**
     * Machine being serviced under this work order.
     */
    public function machinery(): BelongsTo
    {
        return $this->belongsTo(Machinery::class, 'machinery_id', 'id');
    }

    /**
     * Source preventive maintenance plan (when `type` is `preventive`).
     */
    public function maintenancePlan(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlan::class, 'maintenance_plan_id', 'id');
    }

    /**
     * Source breakdown/corrective request (when `type` is `corrective`).
     */
    public function maintenanceRequest(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class, 'maintenance_request_id', 'id');
    }

    /**
     * User who created the work order.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    /**
     * Technician/personnel assigned to execute the work order.
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to', 'user_id');
    }

    /**
     * Manager/admin who approved the work order.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'user_id');
    }

    /**
     * Downtime logs recorded against this work order.
     */
    public function downtimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class, 'work_order_id', 'id');
    }

    /**
     * Generate a unique sequential-friendly work order number such as WO-20261206-0001.
     */
    public static function generateNumber(): string
    {
        $prefix = 'WO-' . now()->format('Ymd') . '-';
        $latest = static::where('work_order_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('work_order_number');

        $nextSeq = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
