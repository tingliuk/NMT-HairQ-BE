<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * 
     * Removes the fcm_token column from customers table as we're now using
     * the fcm_device_tokens table exclusively for FCM token management.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Check if column exists before dropping (for safety)
            if (Schema::hasColumn('customers', 'fcm_token')) {
                $table->dropColumn('fcm_token');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('fcm_token')->nullable()->after('haircut_notes');
        });
    }
};
