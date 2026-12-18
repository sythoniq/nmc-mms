<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the downtime_logs table to satisfy the Downtime Reporting / Management
 * module: recording breakdown/maintenance start dates, restoration dates,
 * calculated downtime durations, root causes, and affected production operations.
 *
 * Keeping downtime in its own table allows tracking standalone machine stoppages
 * as well as downtime tied to a maintenance request or work order.
 */
return new class extends Migration
{
    /**
     * Create the downtime_logs table.
     */
    public function up(): void
    {
        Schema::create('downtime_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('machinery_id')
                ->constrained('machineries')
                ->restrictOnDelete();

            // Optional links to the work order and/or breakdown request that caused or resolved the downtime.
            $table->foreignId('work_order_id')
                ->nullable()
                ->constrained('maintenance_work_orders')
                ->nullOnDelete();

            $table->foreignId('maintenance_request_id')
                ->nullable()
                ->constrained('maintenance_requests')
                ->nullOnDelete();

            $table->foreignId('reported_by')
                ->constrained('users', 'user_id')
                ->restrictOnDelete();

            // Distinguishes unplanned breakdowns from planned preventive shutdowns.
            $table->enum('downtime_type', [
                'breakdown',
                'preventive_maintenance',
                'other',
            ])->default('breakdown');

            // Breakdown/stoppage start time and machine restoration time.
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();

            // Cached duration in minutes once restored; computed dynamically while ongoing.
            $table->unsignedInteger('duration_minutes')->nullable();

            $table->text('cause');
            $table->string('affected_operations')->nullable();
            $table->text('resolution_notes')->nullable();

            $table->timestamps();

            $table->index(['machinery_id', 'started_at']);
            $table->index('ended_at');
        });
    }

    /**
     * Drop the downtime_logs table.
     */
    public function down(): void
    {
        Schema::dropIfExists('downtime_logs');
    }
};
