<?php

use App\Models\Dairy;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Dairy::ensureBranchSetup();
    }

    public function down(): void
    {
        // Non-destructive down to preserve live multi-dairy & branch operational records
    }
};
