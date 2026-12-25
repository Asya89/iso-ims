<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso27001_audit_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso27001_audit_id')->constrained('iso27001_audits')->cascadeOnDelete();
            $table->foreignId('iso27001_audit_checklist_item_id')->nullable()->constrained('iso27001_audit_checklist_items')->nullOnDelete();
            $table->string('classification', 32);
            $table->text('description');
            $table->text('evidence')->nullable();
            $table->string('annex_a_reference')->nullable();
            $table->string('soa_reference')->nullable();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('follow_up')->nullable();
            $table->unsignedBigInteger('iso27001_capa_id')->nullable();
            $table->string('status', 32)->default('open');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE iso27001_audit_findings ADD CONSTRAINT iso27001_audit_findings_classification_check CHECK (classification IN ('conformity', 'nonconformity', 'observation', 'opportunity'))");
        DB::statement("ALTER TABLE iso27001_audit_findings ADD CONSTRAINT iso27001_audit_findings_status_check CHECK (status IN ('open', 'follow_up', 'closed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso27001_audit_findings');
    }
};
