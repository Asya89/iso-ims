<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso27001_risks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('asset_name');
            $table->string('asset_owner');
            $table->text('threat');
            $table->text('vulnerability');
            $table->string('confidentiality_impact', 32)->nullable();
            $table->string('integrity_impact', 32)->nullable();
            $table->string('availability_impact', 32)->nullable();
            $table->string('likelihood', 64)->nullable();
            $table->string('consequence', 64)->nullable();
            $table->text('existing_controls')->nullable();
            $table->foreignId('risk_owner_id')->constrained('users')->restrictOnDelete();
            $table->text('treatment_plan')->nullable();
            $table->string('initial_risk', 64)->nullable();
            $table->string('residual_risk', 64)->nullable();
            $table->text('annex_a_references')->nullable();
            $table->text('soa_reference')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedInteger('current_revision')->default(1);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
        });

        DB::statement("ALTER TABLE iso27001_risks ADD CONSTRAINT iso27001_risks_status_check CHECK (status IN ('draft', 'submitted', 'reviewed', 'archived'))");
        DB::statement("ALTER TABLE iso27001_risks ADD CONSTRAINT iso27001_risks_cia_c_check CHECK (confidentiality_impact IS NULL OR confidentiality_impact IN ('low', 'medium', 'high'))");
        DB::statement("ALTER TABLE iso27001_risks ADD CONSTRAINT iso27001_risks_cia_i_check CHECK (integrity_impact IS NULL OR integrity_impact IN ('low', 'medium', 'high'))");
        DB::statement("ALTER TABLE iso27001_risks ADD CONSTRAINT iso27001_risks_cia_a_check CHECK (availability_impact IS NULL OR availability_impact IN ('low', 'medium', 'high'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso27001_risks');
    }
};
