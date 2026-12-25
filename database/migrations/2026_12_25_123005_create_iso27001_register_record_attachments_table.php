<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso27001_register_record_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso27001_register_record_id')->constrained('iso27001_register_records')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->string('field_key', 64);
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('mime_type', 128);
            $table->unsignedInteger('file_size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('uploaded_at');
            $table->timestamps();

            $table->index(['iso27001_register_record_id', 'field_key'], 'iso27001_attachment_record_field_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso27001_register_record_attachments');
    }
};
