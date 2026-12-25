<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('iso22000_register_record_id')
                ->nullable()
                ->after('register_record_id')
                ->constrained('iso22000_register_records')
                ->nullOnDelete();
            $table->foreignId('iso27001_register_record_id')
                ->nullable()
                ->after('iso22000_register_record_id')
                ->constrained('iso27001_register_records')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('iso27001_register_record_id');
            $table->dropConstrainedForeignId('iso22000_register_record_id');
        });
    }
};
