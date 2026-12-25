<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso27001_capa_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso27001_capa_id')->constrained('iso27001_capas')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->string('status', 32);
            $table->json('snapshot');
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->string('change_summary')->nullable();
            $table->timestamps();

            $table->unique(['iso27001_capa_id', 'revision_number'], 'iso27001_capa_review_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso27001_capa_reviews');
    }
};
