<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_register_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('iso22000_register_template_id')->constrained('iso22000_register_templates')->restrictOnDelete();
            $table->foreignId('iso22000_register_template_version_id')->constrained('iso22000_register_template_versions')->restrictOnDelete();
            $table->date('record_date');
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->json('schema_snapshot');
            $table->json('data');
            $table->unsignedInteger('current_revision')->default(1);
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->date('retain_until')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'record_date']);
            $table->index(['organization_id', 'iso22000_register_template_id'], 'iso22000_records_org_template_index');
        });

        DB::statement("ALTER TABLE iso22000_register_records ADD CONSTRAINT iso22000_register_records_status_check CHECK (status IN ('draft', 'submitted', 'reviewed', 'archived'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_register_records');
    }
};
