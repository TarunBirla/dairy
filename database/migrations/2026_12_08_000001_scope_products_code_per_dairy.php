<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Product::ensureScopedCodeSchema();
    }

    public function down(): void
    {
        // Keep per-dairy unique index non-destructive
    }
};
