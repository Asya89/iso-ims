<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso27001_register_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso27001_register_template_id')->constrained('iso27001_register_templates')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->json('schema');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['iso27001_register_template_id', 'version_number'], 'iso27001_template_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso27001_register_template_versions');
    }
};
