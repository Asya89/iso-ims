<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso27001_audit_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->text('objectives')->nullable();
            $table->string('status', 32)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'year']);
        });

        DB::statement("ALTER TABLE iso27001_audit_programs ADD CONSTRAINT iso27001_audit_programs_status_check CHECK (status IN ('draft', 'approved'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso27001_audit_programs');
    }
};
