<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('ru_property_blocked')) {
            Schema::table('ru_property_blocked', function (Blueprint $table) {
                if (!Schema::hasColumn('property_blocked', 'booking_id')) {
                    $table->unsignedBigInteger('booking_id')->nullable()->after('property_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('ru_property_blocked')) {
            Schema::table('ru_property_blocked', function (Blueprint $table) {
                if (Schema::hasColumn('ru_property_blocked', 'booking_id')) {
                    $table->dropColumn('booking_id');
                }
            });
        }
    }
};
