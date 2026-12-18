<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends maintenance_requests to capture the full Corrective Maintenance /
 * Breakdown Reporting lifecycle from Section 3.3 of the specification:
 * fault category, breakdown timestamp, technician assignment, review metadata,
 * corrective actions taken, and closure date.
 */
return new class extends Migration
{
    /**
     * Add breakdown, assignment, review, and closure fields to maintenance_requests.
     */
    public function up(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            // Optional classification of the fault (e.g., mechanical, electrical, hydraulic).
            $table->string('fault_category')->nullable()->after('description');

            // Indicates whether the reported fault caused an unplanned machine breakdown.
            $table->boolean('is_breakdown')->default(true)->after('fault_category');

            // Actual timestamp when the breakdown occurred (may precede reported_at).
            $table->dateTime('breakdown_occurred_at')->nullable()->after('reported_at');

            // Technician assigned to investigate or resolve the breakdown.
            $table->foreignId('assigned_to')
                ->nullable()
                ->after('reported_by')
                ->constrained('users', 'user_id')
                ->nullOnDelete();

            // Manager/admin who approved or rejected the request.
            $table->foreignId('reviewed_by')
                ->nullable()
                ->after('assigned_to')
                ->constrained('users', 'user_id')
                ->nullOnDelete();

            $table->dateTime('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('rejection_reason')->nullable()->after('reviewed_at');

            // Summary of corrective action performed and date the fault was closed.
            $table->text('corrective_action')->nullable()->after('rejection_reason');
            $table->dateTime('closed_at')->nullable()->after('corrective_action');
        });
    }

    /**
     * Roll back the added corrective maintenance columns.
     */
    public function down(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn([
                'fault_category',
                'is_breakdown',
                'breakdown_occurred_at',
                'assigned_to',
                'reviewed_by',
                'reviewed_at',
                'rejection_reason',
                'corrective_action',
                'closed_at',
            ]);
        });
    }
};
