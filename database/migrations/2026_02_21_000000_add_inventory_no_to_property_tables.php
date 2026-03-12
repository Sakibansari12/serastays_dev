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
        // Add inventory_no to property_bookings table
        if (Schema::hasTable('property_bookings') && !Schema::hasColumn('property_bookings', 'inventory_no')) {
            Schema::table('property_bookings', function (Blueprint $table) {
                $table->string('inventory_no')->nullable()->after('property_id');
            });
        }

        // Add inventory_no to ru_property_blocked table
        if (Schema::hasTable('ru_property_blocked') && !Schema::hasColumn('ru_property_blocked', 'inventory_no')) {
            Schema::table('ru_property_blocked', function (Blueprint $table) {
                $table->string('inventory_no')->nullable()->after('property_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop inventory_no from property_bookings table
        if (Schema::hasTable('property_bookings') && Schema::hasColumn('property_bookings', 'inventory_no')) {
            Schema::table('property_bookings', function (Blueprint $table) {
                $table->dropColumn('inventory_no');
            });
        }

        // Drop inventory_no from ru_property_blocked table
        if (Schema::hasTable('ru_property_blocked') && Schema::hasColumn('ru_property_blocked', 'inventory_no')) {
            Schema::table('ru_property_blocked', function (Blueprint $table) {
                $table->dropColumn('inventory_no');
            });
        }
    }
};
