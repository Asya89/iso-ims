<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_capas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('source', 32);
            $table->foreignId('iso22000_audit_finding_id')->nullable()->constrained('iso22000_audit_findings')->nullOnDelete();
            $table->foreignId('iso22000_hazard_id')->nullable()->constrained('iso22000_hazards')->nullOnDelete();
            $table->text('description');
            $table->text('evidence')->nullable();
            $table->text('immediate_correction')->nullable();
            $table->text('containment')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('corrective_action_plan')->nullable();
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->date('deadline')->nullable();
            $table->text('implementation_evidence')->nullable();
            $table->text('effectiveness_verification')->nullable();
            $table->foreignId('effectiveness_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('effectiveness_verified_at')->nullable();
            $table->text('closure_notes')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedInteger('current_revision')->default(1);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'deadline']);
        });

        DB::statement("ALTER TABLE iso22000_capas ADD CONSTRAINT iso22000_capas_source_check CHECK (source IN ('audit', 'ccp_oprp_deviation', 'prp', 'complaint', 'other'))");
        DB::statement("ALTER TABLE iso22000_capas ADD CONSTRAINT iso22000_capas_status_check CHECK (status IN ('draft', 'open', 'in_progress', 'pending_verification', 'closed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_capas');
    }
};
