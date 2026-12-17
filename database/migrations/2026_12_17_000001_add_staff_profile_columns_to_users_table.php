<?php

use App\Models\StaffAttendance;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        StaffAttendance::ensureStaffTables();
    }

    public function down(): void
    {
        // Preserve staff profile columns on rollback
    }
};
