<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Update all basecamps with status = 'active' to have is_active = 1
        DB::table('basecamps')
            ->where('status', 'active')
            ->update(['is_active' => 1]);

        // Update all basecamps with status != 'active' to have is_active = 0
        DB::table('basecamps')
            ->where('status', '!=', 'active')
            ->update(['is_active' => 0]);
    }

    public function down(): void
    {
        // No down migration needed as this is a data correction
    }
};
