<?php

use App\Models\SubscriptionPlan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SubscriptionPlan::ensurePlansTableAndSeed();
    }

    public function down(): void
    {
        // Non-destructive on existing plans
    }
};
