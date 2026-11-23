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
		Schema::create('maintenance_costs', function (Blueprint $table) {
			$table->id();

			$table->foreignId('work_order_id')
 				->constrained('maintenance_work_orders')
 				->cascadeOnDelete();

			$table->foreignId('recorded_by')
 				->constrained('users', 'user_id')
 				->restrictOnDelete();

			$table->enum('category', [
				'labour',
				'materials',
				'contractor',
				'transport',
				'other'
			]);

			$table->string('description')->nullable();

			$table->decimal('amount', 12, 2);

			$table->string('currency', 3)->default('KES');

			$table->date('expense_date');

			$table->timestamps();

			$table->index('work_order_id');
	});
}

/**
 * Reverse the migrations.
 */
public function down(): void
{
	Schema::dropIfExists('maintenance_costs');
		}
};
