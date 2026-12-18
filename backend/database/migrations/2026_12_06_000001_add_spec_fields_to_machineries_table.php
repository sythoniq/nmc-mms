<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the remaining Machinery Register fields required by Section 3.1 of the
 * NMC MMS specification (department and acquisition date) without modifying the
 * original table creation migration.
 */
return new class extends Migration
{
    /**
     * Add department and acquisition_date columns to the machineries table.
     */
    public function up(): void
    {
        Schema::table('machineries', function (Blueprint $table) {
            // Department that owns or operates the machine (e.g., Milling, Packaging).
            $table->string('department')->nullable()->after('location');

            // Date the machine was acquired/purchased, kept separate from installation_date.
            $table->date('acquisition_date')->nullable()->after('operating_hours');
        });
    }

    /**
     * Roll back the added Machinery Register columns.
     */
    public function down(): void
    {
        Schema::table('machineries', function (Blueprint $table) {
            $table->dropColumn([
                'department',
                'acquisition_date',
            ]);
        });
    }
};
