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
		Schema::create('machineries', function (Blueprint $table) {
			$table->id();
			$table->string('asset_number')->unique();

			$table->string('machinery_name');
			$table->string('category')->nullable();

			$table->string('manufacturer')->nullable();
			$table->string('model')->nullable();
			$table->string('serial_number')->nullable()->unique();

			$table->string('location')->nullable();

			$table->decimal('operating_hours', 12, 2)->default(0);
			$table->date('installation_date')->nullable();

			$table->enum('status', [
				'operational',
				'under_maintenance',
				'out_of_service',
				'decommissioned'
			])->default('operational');

			$table->text('description')->nullable();

			$table->timestamps();
		});
	}

	/**
		 * Reverse the migrations.
		 */
	public function down(): void
	{
		Schema::dropIfExists('machineries');
	}
};
