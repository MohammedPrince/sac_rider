<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Rides recorded by the app (filled by the mobile API).
        Schema::create('tbl_rides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rider_id')->constrained('tbl_riders')->cascadeOnDelete();
            $table->foreignId('workout_id')->nullable()->constrained('tbl_workouts')->nullOnDelete();
            $table->string('title', 150)->nullable();
            $table->dateTime('started_at')->index();
            $table->unsignedInteger('distance_m')->default(0);
            $table->unsignedInteger('moving_seconds')->default(0);
            $table->unsignedInteger('elapsed_seconds')->default(0);
            $table->decimal('avg_speed_kmh', 5, 2)->nullable();
            $table->decimal('max_speed_kmh', 5, 2)->nullable();
            $table->unsignedSmallInteger('avg_power')->nullable();
            $table->unsignedSmallInteger('normalized_power')->nullable();
            // gps_estimate | power_meter | trainer
            $table->string('power_source', 20)->default('gps_estimate');
            $table->unsignedSmallInteger('avg_hr')->nullable();
            $table->unsignedSmallInteger('max_hr')->nullable();
            $table->unsignedSmallInteger('avg_cadence')->nullable();
            $table->unsignedSmallInteger('load_score')->nullable();
            $table->unsignedTinyInteger('compliance_pct')->nullable();
            $table->boolean('is_indoor')->default(false);
            $table->string('stream_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_rides');
    }
};
