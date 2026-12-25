<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('register_record_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('register_record_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->string('field_key', 64);
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('mime_type', 128);
            $table->unsignedInteger('file_size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('uploaded_at');
            $table->timestamps();

            $table->index(['register_record_id', 'field_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('register_record_attachments');
    }
};
