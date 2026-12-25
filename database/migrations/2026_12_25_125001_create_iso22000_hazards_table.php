<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_hazards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('process_step');
            $table->string('product');
            $table->string('hazard_type', 32);
            $table->string('hazard_name');
            $table->text('source')->nullable();
            $table->text('cause')->nullable();
            $table->string('severity', 64)->nullable();
            $table->string('likelihood', 64)->nullable();
            $table->text('risk_evaluation')->nullable();
            $table->text('evaluation_justification')->nullable();
            $table->text('existing_control_measures')->nullable();
            $table->text('additional_control_measures')->nullable();
            $table->string('control_decision', 32)->default('undecided');
            $table->text('decision_justification')->nullable();
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedInteger('current_revision')->default(1);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'hazard_type']);
        });

        DB::statement("ALTER TABLE iso22000_hazards ADD CONSTRAINT iso22000_hazards_type_check CHECK (hazard_type IN ('biological', 'chemical', 'physical', 'allergen'))");
        DB::statement("ALTER TABLE iso22000_hazards ADD CONSTRAINT iso22000_hazards_decision_check CHECK (control_decision IN ('undecided', 'ccp', 'oprp', 'prp', 'not_significant'))");
        DB::statement("ALTER TABLE iso22000_hazards ADD CONSTRAINT iso22000_hazards_status_check CHECK (status IN ('draft', 'submitted', 'reviewed', 'archived'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_hazards');
    }
};
