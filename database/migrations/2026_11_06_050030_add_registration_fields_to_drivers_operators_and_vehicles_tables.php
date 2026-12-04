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
        // 1. Add fields to drivers table
        Schema::table('drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('drivers', 'driver_id_number')) {
                $table->string('driver_id_number')->nullable()->after('driver_id');
            }
            if (!Schema::hasColumn('drivers', 'toda_association')) {
                $table->string('toda_association')->nullable()->after('driver_id_number');
            }
        });

        // 2. Add field to operators table
        Schema::table('operators', function (Blueprint $table) {
            if (!Schema::hasColumn('operators', 'toda_association')) {
                $table->string('toda_association')->nullable()->after('operator_id');
            }
        });

        // 3. Add fields to vehicles table
        Schema::table('vehicles', function (Blueprint $table) {
            if (!Schema::hasColumn('vehicles', 'franchise_number')) {
                $table->string('franchise_number')->nullable()->after('plate_number');
            }
            if (!Schema::hasColumn('vehicles', 'lto_number')) {
                $table->string('lto_number')->nullable()->after('franchise_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('vehicles', 'franchise_number')) {
                $columnsToDrop[] = 'franchise_number';
            }
            if (Schema::hasColumn('vehicles', 'lto_number')) {
                $columnsToDrop[] = 'lto_number';
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });

        Schema::table('operators', function (Blueprint $table) {
            if (Schema::hasColumn('operators', 'toda_association')) {
                $table->dropColumn('toda_association');
            }
        });

        Schema::table('drivers', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('drivers', 'driver_id_number')) {
                $columnsToDrop[] = 'driver_id_number';
            }
            if (Schema::hasColumn('drivers', 'toda_association')) {
                $columnsToDrop[] = 'toda_association';
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
