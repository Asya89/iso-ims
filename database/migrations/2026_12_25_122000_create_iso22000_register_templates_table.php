<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_register_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('name_hy');
            $table->text('description')->nullable();
            $table->text('description_hy')->nullable();
            $table->string('status', 32)->default('available')->index();
            $table->boolean('is_mandatory')->default(false);
            $table->unsignedInteger('current_version')->default(1);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE iso22000_register_templates ADD CONSTRAINT iso22000_register_templates_status_check CHECK (status IN ('draft', 'available'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_register_templates');
    }
};
