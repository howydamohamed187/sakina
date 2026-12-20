<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('customers')
            ->where('status', 'pending')
            ->update(['status' => 'active']);

        DB::table('customers')
            ->where('status', '!=', 'suspended')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Existing verification requirements are not restored.
    }
};
