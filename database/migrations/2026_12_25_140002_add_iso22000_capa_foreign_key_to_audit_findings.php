<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iso22000_audit_findings', function (Blueprint $table) {
            $table->foreign('iso22000_capa_id')
                ->references('id')
                ->on('iso22000_capas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('iso22000_audit_findings', function (Blueprint $table) {
            $table->dropForeign(['iso22000_capa_id']);
        });
    }
};
