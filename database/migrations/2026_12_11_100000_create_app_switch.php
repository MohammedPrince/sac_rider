<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * App on/off from the admin panel (App\Support\AppSwitch):
 * tbl_app_settings holds the switch for every rider; tbl_riders.app_enabled turns the app off for one rider.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('tbl_riders', function (Blueprint $table) {
            $table->boolean('app_enabled')->default(true)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_riders', function (Blueprint $table) {
            $table->dropColumn('app_enabled');
        });
        Schema::dropIfExists('tbl_app_settings');
    }
};
