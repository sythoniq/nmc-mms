<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends maintenance_work_orders to store technician assignment, manager
 * approval metadata, materials used notes, and downtime context.
 */
return new class extends Migration
{
    /**
     * Add assignment, approval, materials, and downtime context columns.
     */
    public function up(): void
    {
        Schema::table('maintenance_work_orders', function (Blueprint $table) {
            // Assigned maintenance technician/personnel responsible for executing the work order.
            $table->foreignId('assigned_to')
                ->nullable()
                ->after('created_by')
                ->constrained('users', 'user_id')
                ->nullOnDelete();

            // Manager/admin who approved the work order.
            $table->foreignId('approved_by')
                ->nullable()
                ->after('assigned_to')
                ->constrained('users', 'user_id')
                ->nullOnDelete();

            $table->dateTime('approved_at')->nullable()->after('approved_by');

            // Free-text or structured description of materials/parts consumed during repair
            // (until dedicated spare parts inventory & cost tracking are added later).
            $table->text('materials_used')->nullable()->after('completion_notes');

            // Root cause and production impact captured alongside downtime timestamps.
            $table->text('downtime_cause')->nullable()->after('downtime_ended_at');
            $table->string('affected_operations')->nullable()->after('downtime_cause');
        });
    }

    /**
     * Roll back the added work order columns.
     */
    public function down(): void
    {
        Schema::table('maintenance_work_orders', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropForeign(['approved_by']);
            $table->dropColumn([
                'assigned_to',
                'approved_by',
                'approved_at',
                'materials_used',
                'downtime_cause',
                'affected_operations',
            ]);
        });
    }
};
