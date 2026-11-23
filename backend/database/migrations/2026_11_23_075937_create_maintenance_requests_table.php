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
		Schema::create('maintenance_requests', function (Blueprint $table) {
			$table->id();

			$table->foreignId('machinery_id')
				->constrained()
 				->restrictOnDelete();

			$table->foreignId('reported_by')
 				->constrained('users', 'user_id')
 				->restrictOnDelete();

			$table->string('title');
			$table->text('description');

			$table->enum('priority', [
				'low',
				'medium',
				'high',
				'critical'
			])->default('medium');

			$table->enum('status', [
				'pending',
				'approved',
				'rejected',
				'converted',
				'cancelled'
			])->default('pending');

			$table->dateTime('reported_at');

			$table->timestamps();

			$table->index(['machinery_id', 'status']);
	});
}

/**
 * Reverse the migrations.
 */
public function down(): void
{
	Schema::dropIfExists('maintenance_requests');
		}
};
