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
        Schema::create('mtop_applications', function (Blueprint $table) {
            $table->id();

            $table->string('application_number')->unique();

            // Foreign keys to existing system records (reused, never duplicated)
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

            $table->foreignId('previous_mtop_application_id')
                ->nullable()
                ->constrained('mtop_applications')
                ->nullOnDelete();

            $table->boolean('is_operator_driver')->default(false);

            // Section A: Operator Information
            $table->string('operator_name');
            $table->date('operator_birthdate')->nullable();
            $table->string('operator_gender', 30)->nullable();
            $table->string('operator_address');
            $table->string('operator_barangay', 150)->nullable();
            $table->string('operator_contact_number', 30);
            $table->string('toda_association')->nullable();

            // Section B: Driver Information
            $table->string('driver_name');
            $table->string('driver_license_number', 100)->nullable();
            $table->string('driver_contact_number', 30)->nullable();
            $table->string('driver_address')->nullable();

            // Section C: Vehicle Information
            $table->string('plate_number', 50);
            $table->string('body_number', 100)->nullable();
            $table->string('make_model')->nullable();
            $table->string('year_model', 20)->nullable();
            $table->string('engine_number')->nullable();
            $table->string('chassis_number')->nullable();
            $table->string('or_number', 100)->nullable();
            $table->string('cr_number', 100)->nullable();
            $table->date('insurance_expiration')->nullable();

            // Section D: Franchise and MTOP Information
            $table->string('franchise_number', 100);
            $table->string('mtop_number', 100);
            $table->string('operating_zone');
            $table->date('date_issued');
            $table->date('expiration_date');
            $table->enum('application_type', ['new', 'renewal'])->default('new');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            // Workflow & Audit Metadata
            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('review_remarks')->nullable();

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
        Schema::dropIfExists('mtop_applications');
    }
};

