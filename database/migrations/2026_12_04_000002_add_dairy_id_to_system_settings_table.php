<?php

use App\Models\SystemSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SystemSetting::ensureScopedSettingsSchema();
    }

    public function down(): void
    {
        // Keep per-dairy settings non-destructive
    }
};
