<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update the role name from 'client' to 'customer' in the roles table
        DB::table('roles')->where('name', 'client')->update(['name' => 'customer']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert the role name from 'customer' back to 'client'
        DB::table('roles')->where('name', 'customer')->update(['name' => 'client']);
    }
};
