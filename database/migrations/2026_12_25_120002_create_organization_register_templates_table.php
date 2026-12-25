<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_register_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('register_template_id')->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('retention_days')->nullable();
            $table->json('field_overrides')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'register_template_id'], 'org_register_template_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_register_templates');
    }
};
