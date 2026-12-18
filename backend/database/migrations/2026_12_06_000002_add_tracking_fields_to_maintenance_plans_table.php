<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enhances maintenance_plans so preventive maintenance supports:
 * 1. Tracking the machine's operating-hour meter reading at last service.
 * 2. Configurable alert lead-time windows (days or hours) to flag upcoming
 *    preventive maintenance before it becomes overdue.
 */
return new class extends Migration
{
    /**
     * Add lead-time thresholds and last_performed_hours to maintenance_plans.
     */
    public function up(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            // Days before next_due_date when a calendar plan is flagged as "upcoming".
            $table->unsignedInteger('lead_time_days')->default(7)->after('next_due_date');

            // Operating hours before next_due_hours when an hour-based plan is flagged as "upcoming".
            $table->decimal('lead_time_hours', 12, 2)->default(24)->after('next_due_hours');

            // Machine operating_hours reading when this plan was last completed.
            $table->decimal('last_performed_hours', 12, 2)->nullable()->after('last_performed_date');
        });
    }

    /**
     * Roll back the preventive maintenance tracking columns.
     */
    public function down(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->dropColumn([
                'lead_time_days',
                'lead_time_hours',
                'last_performed_hours',
            ]);
        });
    }
};
