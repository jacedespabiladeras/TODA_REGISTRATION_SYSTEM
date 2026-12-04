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
        Schema::create('mtop_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('mtop_application_id')
                ->constrained('mtop_applications')
                ->cascadeOnDelete();

            $table->enum('document_type', [
                'certificate_of_roadworthiness',
                'certificate_of_franchise',
                'previous_mtop',
            ]);

            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);

            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_remarks')->nullable();

            $table->timestamps();

            $table->unique(['mtop_application_id', 'document_type'], 'mtop_app_doc_type_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mtop_documents');
    }
};

