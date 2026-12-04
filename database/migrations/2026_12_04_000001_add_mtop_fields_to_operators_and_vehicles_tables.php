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
        Schema::table('operators', function (Blueprint $table) {
            if (!Schema::hasColumn('operators', 'birthdate')) {
                $table->date('birthdate')->nullable()->after('last_name');
            }
            if (!Schema::hasColumn('operators', 'gender')) {
                $table->string('gender', 30)->nullable()->after('birthdate');
            }
            if (!Schema::hasColumn('operators', 'barangay')) {
                $table->string('barangay', 150)->nullable()->after('address');
            }
        });

        Schema::table('vehicles', function (Blueprint $table) {
            if (!Schema::hasColumn('vehicles', 'body_number')) {
                $table->string('body_number', 100)->nullable()->after('plate_number');
            }
            if (!Schema::hasColumn('vehicles', 'year_model')) {
                $table->string('year_model', 20)->nullable()->after('model');
            }
            if (!Schema::hasColumn('vehicles', 'or_number')) {
                $table->string('or_number', 100)->nullable()->after('lto_number');
            }
            if (!Schema::hasColumn('vehicles', 'cr_number')) {
                $table->string('cr_number', 100)->nullable()->after('or_number');
            }
            if (!Schema::hasColumn('vehicles', 'insurance_expiration')) {
                $table->date('insurance_expiration')->nullable()->after('registration_expiration');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('vehicles', 'body_number') ? 'body_number' : null,
                Schema::hasColumn('vehicles', 'year_model') ? 'year_model' : null,
                Schema::hasColumn('vehicles', 'or_number') ? 'or_number' : null,
                Schema::hasColumn('vehicles', 'cr_number') ? 'cr_number' : null,
                Schema::hasColumn('vehicles', 'insurance_expiration') ? 'insurance_expiration' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('operators', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('operators', 'birthdate') ? 'birthdate' : null,
                Schema::hasColumn('operators', 'gender') ? 'gender' : null,
                Schema::hasColumn('operators', 'barangay') ? 'barangay' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

