<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        User::ensureThemeSchema();
    }

    public function down(): void
    {
        // Keep theme_mode preference columns non-destructively
    }
};
