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
        Schema::table('barbers', function (Blueprint $table) {
            $table->enum('title', ['Barber', 'Sr. Barber', 'Barber Apprentice', 'Stylist']);
            $table->enum('availability', ['Available', 'Busy', 'Off Day','Sick Leave']);
            $table->date('date_started')->default('2010-01-01');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barbers', function (Blueprint $table) {
            $table->dropColumn('title');
            $table->dropColumn('availability');
            $table->dropColumn('date_started');
        });
    }
};
