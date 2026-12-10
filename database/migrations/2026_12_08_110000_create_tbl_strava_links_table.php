<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // A rider's Strava connection. Tokens are encrypted (model casts) and never leave the server.
        Schema::create('tbl_strava_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rider_id')->unique()->constrained('tbl_riders')->cascadeOnDelete();
            $table->unsignedBigInteger('athlete_id');
            $table->string('athlete_name', 100);
            $table->text('access_token');
            $table->text('refresh_token');
            $table->timestamp('expires_at');
            $table->string('scope', 100);
            $table->boolean('auto_upload')->default(true);
            $table->timestamps();
        });

        Schema::table('tbl_rides', function (Blueprint $table) {
            $table->unsignedBigInteger('strava_upload_id')->nullable()->after('stream_path');
            $table->unsignedBigInteger('strava_activity_id')->nullable()->after('strava_upload_id');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_rides', function (Blueprint $table) {
            $table->dropColumn(['strava_upload_id', 'strava_activity_id']);
        });

        Schema::dropIfExists('tbl_strava_links');
    }
};
