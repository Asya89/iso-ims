<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_audit_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso22000_audit_id')->constrained('iso22000_audits')->cascadeOnDelete();
            $table->string('area', 32);
            $table->string('process_name')->nullable();
            $table->text('question');
            $table->string('result', 32)->default('pending');
            $table->text('evidence')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE iso22000_audit_checklist_items ADD CONSTRAINT iso22000_audit_checklist_area_check CHECK (area IN ('process', 'haccp', 'prp', 'ccp', 'oprp'))");
        DB::statement("ALTER TABLE iso22000_audit_checklist_items ADD CONSTRAINT iso22000_audit_checklist_result_check CHECK (result IN ('pending', 'conforming', 'nonconforming', 'not_applicable'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_audit_checklist_items');
    }
};
