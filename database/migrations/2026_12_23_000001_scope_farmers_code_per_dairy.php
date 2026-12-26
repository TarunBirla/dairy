<?php

use App\Models\Farmer;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Farmer::ensureScopedCodeSchema();
    }

    public function down(): void
    {
        // Preserve per-dairy unique farmer_code index
    }
};
