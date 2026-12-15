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
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();

            $table->string('recipient_type', 50)->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_name');
            $table->string('mobile_number', 30);

            $table->text('message');
            $table->string('category', 60);

            $table->foreignId('franchise_id')->nullable()->constrained('franchises')->nullOnDelete();
            $table->foreignId('mtop_application_id')->nullable()->constrained('mtop_applications')->nullOnDelete();
            $table->foreignId('mtop_permit_id')->nullable()->constrained('mtop_permits')->nullOnDelete();

            $table->string('sender_name', 30)->nullable();
            $table->string('movider_message_id', 100)->nullable();

            $table->enum('api_status', ['pending', 'accepted', 'failed', 'skipped'])->default('pending');
            $table->enum('delivery_status', ['pending', 'sent', 'delivered', 'failed', 'unknown'])->default('pending');

            $table->boolean('is_trial_mode')->default(false);
            $table->decimal('price', 10, 4)->nullable();
            $table->text('error_message')->nullable();
            $table->json('provider_response')->nullable();

            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->unsignedInteger('retry_count')->default(0);
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_type', 'recipient_id']);
            $table->index('mobile_number');
            $table->index('category');
            $table->index('movider_message_id');
            $table->index('api_status');
            $table->index('delivery_status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};

