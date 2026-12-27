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
        Schema::create('franchise_sms_notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('franchise_id')
                ->constrained('franchises')
                ->cascadeOnDelete();

            $table->enum('recipient_type', ['operator', 'driver']);
            $table->unsignedBigInteger('recipient_id');
            $table->string('recipient_name');
            $table->string('recipient_number', 30);

            $table->text('message');
            $table->enum('reminder_type', ['30_days', '7_days', '1_day']);
            $table->date('target_expiration_date');

            $table->string('semaphore_message_id', 100)->nullable();
            $table->enum('status', ['skipped', 'queued', 'pending', 'sent', 'failed', 'refunded'])
                ->default('pending');

            $table->text('error_message')->nullable();
            $table->json('provider_response')->nullable();
            $table->unsignedInteger('retry_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['franchise_id', 'target_expiration_date', 'reminder_type', 'recipient_number'],
                'uniq_franchise_sms_cycle'
            );
            $table->index(['status', 'reminder_type']);
            $table->index('semaphore_message_id');
            $table->index('recipient_number');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('franchise_sms_notifications');
    }
};
