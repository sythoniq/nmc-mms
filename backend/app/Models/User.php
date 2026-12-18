<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Represents a system user in the NMC Machinery Maintenance Management System.
 *
 * Uses the custom `user_id` primary key and `user_email` / `user_hash` / `user_role`
 * columns from the existing schema, without `created_at` / `updated_at` timestamps.
 */
#[Table(key: 'user_id', keyType: 'int', timestamps: false)]
class User extends Authenticatable
{
    use HasFactory;

    /**
     * Mass-assignable attributes used during registration and user management.
     */
    protected $fillable = [
        'user_email',
        'user_hash',
        'user_role',
    ];

    /**
     * Never expose password hashes when serializing User models to JSON.
     */
    protected $hidden = [
        'user_hash',
    ];

    /**
     * Breakdown / maintenance requests submitted by this user.
     */
    public function reportedRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class, 'reported_by', 'user_id');
    }

    /**
     * Breakdown / maintenance requests assigned to this technician.
     */
    public function assignedRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class, 'assigned_to', 'user_id');
    }

    /**
     * Work orders assigned to this user for execution.
     */
    public function assignedWorkOrders(): HasMany
    {
        return $this->hasMany(MaintenanceWorkOrder::class, 'assigned_to', 'user_id');
    }

    /**
     * Preventive maintenance plans created by this user.
     */
    public function createdPlans(): HasMany
    {
        return $this->hasMany(MaintenancePlan::class, 'created_by', 'user_id');
    }

    /**
     * Downtime logs reported by this user.
     */
    public function reportedDowntimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class, 'reported_by', 'user_id');
    }
}
