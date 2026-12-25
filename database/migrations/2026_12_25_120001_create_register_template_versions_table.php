<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('register_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('register_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->json('schema');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['register_template_id', 'version_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('register_template_versions');
    }
};
