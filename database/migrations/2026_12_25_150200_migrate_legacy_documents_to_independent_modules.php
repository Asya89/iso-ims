<?php

use App\Support\Iso22000DocumentMigrator;
use App\Support\Iso27001DocumentMigrator;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(Iso22000DocumentMigrator::class)->migrate();
        app(Iso27001DocumentMigrator::class)->migrate();
    }

    public function down(): void
    {
        // Legacy document rows and files are preserved. Independent copies are left in place.
    }
};
