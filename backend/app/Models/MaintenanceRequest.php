<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a Breakdown / Corrective Maintenance Request reported for a machine.
 *
 * Captures the fault description, priority, optional breakdown timestamp,
 * assigned technician, approval/rejection review state, corrective action taken,
 * and final closure timestamp.
 */
class MaintenanceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'machinery_id',
        'reported_by',
        'assigned_to',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'title',
        'description',
        'fault_category',
        'is_breakdown',
        'priority',
        'status',
        'reported_at',
        'breakdown_occurred_at',
        'corrective_action',
        'closed_at',
    ];

    protected $casts = [
        'is_breakdown' => 'boolean',
        'reported_at' => 'datetime',
        'breakdown_occurred_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    /**
     * The machine experiencing the fault or breakdown.
     */
    public function machinery(): BelongsTo
    {
        return $this->belongsTo(Machinery::class, 'machinery_id', 'id');
    }

    /**
     * User who reported the breakdown or maintenance request.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by', 'user_id');
    }

    /**
     * Technician assigned to investigate/resolve the fault.
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to', 'user_id');
    }

    /**
     * Manager/admin who reviewed (approved or rejected) this request.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'user_id');
    }

    /**
     * Corrective work orders spawned from this breakdown request.
     */
    public function workOrders(): HasMany
    {
        return $this->hasMany(MaintenanceWorkOrder::class, 'maintenance_request_id', 'id');
    }

    /**
     * Downtime episodes linked to this breakdown request.
     */
    public function downtimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class, 'maintenance_request_id', 'id');
    }
}
