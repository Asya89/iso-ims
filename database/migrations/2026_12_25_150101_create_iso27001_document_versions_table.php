<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso27001_document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso27001_document_id')->constrained('iso27001_documents')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('file_size');
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('locked')->default(false);
            $table->text('change_summary')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('uploaded_at');
            $table->string('external_signature_provider')->nullable();
            $table->string('external_signature_reference')->nullable();
            $table->string('external_signature_status')->nullable();
            $table->timestamps();

            $table->unique(['iso27001_document_id', 'version_number'], 'iso27001_document_version_unique');
        });

        DB::statement("ALTER TABLE iso27001_document_versions ADD CONSTRAINT iso27001_document_versions_status_check CHECK (status IN ('draft', 'pending', 'approved', 'rejected', 'obsolete'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso27001_document_versions');
    }
};
