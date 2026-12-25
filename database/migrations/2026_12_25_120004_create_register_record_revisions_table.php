<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('register_record_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('register_record_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->string('status', 32);
            $table->date('record_date');
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->json('data');
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->string('change_summary')->nullable();
            $table->timestamps();

            $table->unique(['register_record_id', 'revision_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('register_record_revisions');
    }
};
