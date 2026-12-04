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
        Schema::create('mtop_permits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('mtop_application_id')
                ->unique()
                ->constrained('mtop_applications')
                ->cascadeOnDelete();

            $table->foreignId('operator_id')
                ->constrained('operators')
                ->cascadeOnDelete();

            $table->foreignId('driver_id')
                ->nullable()
                ->constrained('drivers')
                ->nullOnDelete();

            $table->foreignId('vehicle_id')
                ->constrained('vehicles')
                ->cascadeOnDelete();

            $table->foreignId('franchise_id')
                ->constrained('franchises')
                ->cascadeOnDelete();

            $table->string('mtop_number', 100);
            $table->string('franchise_number', 100);
            $table->string('operating_zone');
            $table->date('date_issued');
            $table->date('expiration_date');
            $table->enum('permit_type', ['new', 'renewal'])->default('new');
            $table->enum('status', ['registered', 'superseded'])->default('registered');

            $table->foreignId('registered_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('registered_at')->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'status']);
            $table->index(['driver_id', 'status']);
            $table->index(['mtop_number']);
            $table->index(['expiration_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mtop_permits');
    }
};

