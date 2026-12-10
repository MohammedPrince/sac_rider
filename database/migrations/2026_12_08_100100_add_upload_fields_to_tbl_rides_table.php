<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Idempotent upload from the app, best 20 minutes, time in power zones.
        Schema::table('tbl_rides', function (Blueprint $table) {
            // Nullable so rows made outside the app stay valid; the API always fills it.
            $table->string('client_ride_id', 40)->nullable()->after('rider_id');
            $table->unsignedSmallInteger('best_20min_power')->nullable()->after('normalized_power');
            $table->json('zone_seconds')->nullable()->after('best_20min_power');
            $table->unique(['rider_id', 'client_ride_id']);
        });
    }

    public function down(): void
    {
        Schema::table('tbl_rides', function (Blueprint $table) {
            $table->dropUnique(['rider_id', 'client_ride_id']);
            $table->dropColumn(['client_ride_id', 'best_20min_power', 'zone_seconds']);
        });
    }
};
