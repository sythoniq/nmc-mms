<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	/**
	 * Run the migrations.
	 */
	public function up(): void
	{
		Schema::create('maintenance_work_orders', function (Blueprint $table) {
			$table->id();

			$table->string('work_order_number')->unique();

			$table->foreignId('machinery_id')
 				->constrained()
 				->restrictOnDelete();

			// Could be from the preventive maintenance plans or a corrective maintenance... so this will specify where exactly the work order is originating from in case of need to backtrace.. -_-
			$table->foreignId('maintenance_plan_id')
 				->nullable()
 				->constrained()
 				->restrictOnDelete();

			$table->foreignId('maintenance_request_id')
 				->nullable()
 				->constrained()
 				->restrictOnDelete();

			$table->foreignId('created_by')
 				->constrained('users', 'user_id')
 				->restrictOnDelete();

			$table->string('title');
			$table->text('description')->nullable();

			$table->enum('priority', [
				'low',
				'medium',
				'high',
				'critical'
			])->default('medium');

			$table->enum('status', [
				'pending_approval',
				'approved',
				'rejected',
				'in_progress',
				'completed',
				'cancelled'
			])->default('pending_approval');

			$table->dateTime('scheduled_start')->nullable();
			$table->dateTime('scheduled_end')->nullable();

			$table->dateTime('started_at')->nullable();
			$table->dateTime('completed_at')->nullable();

			// Actual downtime interval, if applicable.
			$table->dateTime('downtime_started_at')->nullable();
			$table->dateTime('downtime_ended_at')->nullable();

			$table->text('completion_notes')->nullable();

			$table->timestamps();

			$table->index(['machinery_id', 'status']);
	});
}

/**
 * Reverse the migrations.
 */
public function down(): void
{
	Schema::dropIfExists('maintenance_work_orders');
		}
};
