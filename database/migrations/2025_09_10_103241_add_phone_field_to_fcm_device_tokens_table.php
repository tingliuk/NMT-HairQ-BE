<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('fcm_device_tokens', function (Blueprint $table) {
            $table->string('phone'); // User's phone number for identification (for anonymous and registered users)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fcm_device_tokens', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
};
