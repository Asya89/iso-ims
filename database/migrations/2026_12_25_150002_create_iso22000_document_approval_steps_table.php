<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_document_approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso22000_document_id')->constrained('iso22000_documents')->cascadeOnDelete();
            $table->foreignId('iso22000_document_version_id')->constrained('iso22000_document_versions')->cascadeOnDelete();
            $table->string('role', 32);
            $table->unsignedInteger('sequence');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 32)->default('pending');
            $table->text('comments')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['iso22000_document_version_id', 'sequence'], 'iso22000_document_approval_sequence_unique');
            $table->index(['iso22000_document_version_id', 'decision']);
        });

        DB::statement("ALTER TABLE iso22000_document_approval_steps ADD CONSTRAINT iso22000_document_approval_role_check CHECK (role IN ('reviewer', 'approver'))");
        DB::statement("ALTER TABLE iso22000_document_approval_steps ADD CONSTRAINT iso22000_document_approval_decision_check CHECK (decision IN ('pending', 'approved', 'rejected'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_document_approval_steps');
    }
};
