<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso22000_register_record_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso22000_register_record_id')->constrained('iso22000_register_records')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->string('status', 32);
            $table->date('record_date');
            $table->foreignId('responsible_user_id')->constrained('users')->restrictOnDelete();
            $table->json('data');
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->string('change_summary')->nullable();
            $table->timestamps();

            $table->unique(['iso22000_register_record_id', 'revision_number'], 'iso22000_record_revision_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso22000_register_record_revisions');
    }
};
