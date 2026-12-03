<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Notification;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Notification::ensureNotificationTable();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep existing notifications table intact to avoid losing user data
    }
};
