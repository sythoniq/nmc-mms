<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents an individual machine or piece of equipment in the Machinery Register.
 *
 * Route model binding resolves by `asset_number` (e.g. AST-00101) rather than
 * the internal auto-incrementing `id`.
 */
class Machinery extends Model
{
    use HasFactory;

    /**
     * Mass-assignable fields covering the Machinery Register specification.
     */
    protected $fillable = [
        'asset_number',
        'machinery_name',
        'category',
        'manufacturer',
        'model',
        'serial_number',
        'location',
        'department',
        'operating_hours',
        'acquisition_date',
        'installation_date',
        'status',
        'description',
    ];

    /**
     * Cast numeric meters and dates.
     */
    protected $casts = [
        'operating_hours' => 'float',
        'acquisition_date' => 'date:Y-m-d',
        'installation_date' => 'date:Y-m-d',
    ];

    /**
     * Maintenance requests (breakdowns / faults) logged against this machine.
     */
    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class, 'machinery_id', 'id');
    }

    /**
     * Legacy singular alias kept for backwards compatibility with existing callers.
     */
    public function maintenanceRequest(): HasMany
    {
        return $this->maintenanceRequests();
    }

    /**
     * Preventive maintenance plans attached to this machine.
     */
    public function maintenancePlans(): HasMany
    {
        return $this->hasMany(MaintenancePlan::class, 'machinery_id', 'id');
    }

    /**
     * Legacy singular alias kept for backwards compatibility with existing callers.
     */
    public function maintenancePlan(): HasMany
    {
        return $this->maintenancePlans();
    }

    /**
     * Work orders (preventive or corrective) associated with this machine.
     */
    public function workOrders(): HasMany
    {
        return $this->hasMany(MaintenanceWorkOrder::class, 'machinery_id', 'id');
    }

    /**
     * Recorded downtime episodes for this machine.
     */
    public function downtimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class, 'machinery_id', 'id');
    }

    /**
     * Use `asset_number` for route model binding URLs.
     */
    public function getRouteKeyName(): string
    {
        return 'asset_number';
    }
}
