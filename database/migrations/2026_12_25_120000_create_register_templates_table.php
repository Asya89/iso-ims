<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('register_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standard_id')->constrained()->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('name_hy');
            $table->text('description')->nullable();
            $table->text('description_hy')->nullable();
            $table->string('status', 32)->default('available')->index();
            $table->boolean('is_mandatory')->default(false);
            $table->unsignedInteger('current_version')->default(1);
            $table->timestamps();

            $table->unique(['standard_id', 'code']);
        });

        DB::statement("ALTER TABLE register_templates ADD CONSTRAINT register_templates_status_check CHECK (status IN ('draft', 'available'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('register_templates');
    }
};
