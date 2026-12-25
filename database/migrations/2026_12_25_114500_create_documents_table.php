<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('code', 64);
            $table->text('description')->nullable();
            $table->string('category', 32)->index();
            $table->string('status', 32)->default('active')->index();
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'status']);
        });

        DB::statement("ALTER TABLE documents ADD CONSTRAINT documents_status_check CHECK (status IN ('active', 'archived'))");
        DB::statement("ALTER TABLE documents ADD CONSTRAINT documents_category_check CHECK (category IN ('policy', 'procedure', 'work_instruction', 'record', 'form', 'manual', 'other'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
