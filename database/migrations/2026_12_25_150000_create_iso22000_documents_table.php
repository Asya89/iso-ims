<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('code', 64);
            $table->text('description')->nullable();
            $table->string('category', 32)->index();
            $table->string('status', 32)->default('draft')->index();
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->unsignedInteger('current_revision')->default(1);
            $table->foreignId('legacy_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'code']);
            $table->unique(['organization_id', 'legacy_document_id']);
            $table->index(['organization_id', 'status']);
        });

        DB::statement("ALTER TABLE iso22000_documents ADD CONSTRAINT iso22000_documents_status_check CHECK (status IN ('draft', 'pending', 'approved', 'rejected', 'obsolete'))");
        DB::statement("ALTER TABLE iso22000_documents ADD CONSTRAINT iso22000_documents_category_check CHECK (category IN ('policy', 'procedure', 'work_instruction', 'record', 'form', 'manual', 'other'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_documents');
    }
};
