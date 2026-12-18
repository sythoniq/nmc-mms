<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Represents a machine downtime event for the Downtime Reporting module.
 *
 * Tracks when a machine went down (`started_at`), when it was restored
 * (`ended_at`), total duration in minutes, root cause, and which production
 * operations were impacted.
 */
class DowntimeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'machinery_id',
        'work_order_id',
        'maintenance_request_id',
        'reported_by',
        'downtime_type',
        'started_at',
        'ended_at',
        'duration_minutes',
        'cause',
        'affected_operations',
        'resolution_notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    /**
     * Machine that experienced the downtime.
     */
    public function machinery(): BelongsTo
    {
        return $this->belongsTo(Machinery::class, 'machinery_id', 'id');
    }

    /**
     * Optional work order associated with resolving the downtime.
     */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(MaintenanceWorkOrder::class, 'work_order_id', 'id');
    }

    /**
     * Optional breakdown request that triggered this downtime event.
     */
    public function maintenanceRequest(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class, 'maintenance_request_id', 'id');
    }

    /**
     * User who logged the downtime event.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by', 'user_id');
    }

    /**
     * Calculate duration in minutes for this log, optionally clipped to a window
     * `[windowStart, windowEnd]` so period-based availability reports only count
     * downtime falling inside the requested timeframe.
     */
    public function durationMinutesInWindow(?Carbon $windowStart = null, ?Carbon $windowEnd = null): float
    {
        $endBoundary = $windowEnd ?? now();
        $effectiveStart = $this->started_at->copy();
        $effectiveEnd = ($this->ended_at ?? $endBoundary)->copy();

        if ($windowStart && $effectiveStart->lt($windowStart)) {
            $effectiveStart = $windowStart->copy();
        }
        if ($effectiveEnd->gt($endBoundary)) {
            $effectiveEnd = $endBoundary->copy();
        }

        if ($effectiveEnd->lte($effectiveStart)) {
            return 0.0;
        }

        return round($effectiveStart->diffInSeconds($effectiveEnd) / 60, 2);
    }
}
