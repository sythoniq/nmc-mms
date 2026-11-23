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
		Schema::create('maintenance_plans', function (Blueprint $table) {
			$table->id();

			$table->foreignId('machinery_id')
 				->constrained()
 				->restrictOnDelete();

			$table->string('plan_name');
			$table->text('description')->nullable();

			$table->enum('schedule_type', [
				'calendar',
				'operating_hours'
			]);

			// Calendar scheduling
			$table->unsignedInteger('interval_days')->nullable();
			$table->date('next_due_date')->nullable();

			// Operating-hour scheduling
			$table->decimal('interval_hours', 12, 2)->nullable();
			$table->decimal('next_due_hours', 12, 2)->nullable();

			$table->date('last_performed_date')->nullable();

			$table->boolean('is_active')->default(true);

			$table->foreignId('created_by')
 				->constrained('users', 'user_id')
 				->restrictOnDelete();

			$table->timestamps();

			$table->index(['machinery_id', 'is_active']);
	});    
}

/**
 * Reverse the migrations.
 */
public function down(): void
{
	Schema::dropIfExists('maintenance_plans');
		}
};
