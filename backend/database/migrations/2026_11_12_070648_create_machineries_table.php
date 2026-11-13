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
			$table->id('asset_number');
			$table->string('machine_description');
			$table->string('machine_manufacturer');
			$table->string('serial_number');
			$table->string('machine_model');
			$table->string('department');
			$table->string('operational_status');
			$table->string('location');
			$table->date('acquisition_date');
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
