<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iso27001_audit_findings', function (Blueprint $table) {
            $table->foreign('iso27001_capa_id')
                ->references('id')
                ->on('iso27001_capas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('iso27001_audit_findings', function (Blueprint $table) {
            $table->dropForeign(['iso27001_capa_id']);
        });
    }
};
