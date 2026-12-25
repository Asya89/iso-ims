<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso27001_audit_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso27001_audit_id')->constrained('iso27001_audits')->cascadeOnDelete();
            $table->string('clause_reference')->nullable();
            $table->string('annex_a_reference')->nullable();
            $table->string('soa_reference')->nullable();
            $table->text('question');
            $table->string('result', 32)->default('pending');
            $table->text('evidence')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE iso27001_audit_checklist_items ADD CONSTRAINT iso27001_audit_checklist_result_check CHECK (result IN ('pending', 'conforming', 'nonconforming', 'not_applicable'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso27001_audit_checklist_items');
    }
};
