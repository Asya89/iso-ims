<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('iso22000_audit_program_id')->nullable()->constrained('iso22000_audit_programs')->nullOnDelete();
            $table->string('title');
            $table->text('scope');
            $table->text('criteria');
            $table->date('planned_start')->nullable();
            $table->date('planned_end')->nullable();
            $table->foreignId('auditor_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->text('report_summary')->nullable();
            $table->text('follow_up')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
        });

        DB::statement("ALTER TABLE iso22000_audits ADD CONSTRAINT iso22000_audits_status_check CHECK (status IN ('draft', 'planned', 'in_progress', 'reported', 'closed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_audits');
    }
};
