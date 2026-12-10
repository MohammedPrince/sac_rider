<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifications to riders: the in-app inbox (one row per rider) and push to their phones (FCM).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('general');            // general | announcement | training
            $table->foreignId('announcement_id')->nullable()->constrained('tbl_announcements')->nullOnDelete();
            $table->string('title_en', 191);
            $table->string('title_ar', 191);
            $table->text('body_en')->nullable();
            $table->text('body_ar')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->string('audience_type', 20);                         // all | approved | groups | riders
            $table->json('audience_ids')->nullable();                    // group or rider ids
            $table->string('status', 20)->default('queued');             // queued | sending | sent | failed
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('devices_count')->default(0);
            $table->unsignedInteger('push_sent')->default(0);
            $table->unsignedInteger('push_failed')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('tbl_admins')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tbl_rider_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('tbl_notifications')->cascadeOnDelete();
            $table->foreignId('rider_id')->constrained('tbl_riders')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['notification_id', 'rider_id']);
            $table->index(['rider_id', 'read_at']);
        });

        // Phones that receive push. The FCM token is encrypted; token_hash (sha256) finds it without decrypting.
        Schema::create('tbl_rider_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rider_id')->constrained('tbl_riders')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->text('fcm_token');
            $table->string('platform', 10);                              // android | ios
            $table->string('device_name', 100)->nullable();
            $table->string('lang', 2)->default('ar');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->index(['rider_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_rider_devices');
        Schema::dropIfExists('tbl_rider_notifications');
        Schema::dropIfExists('tbl_notifications');
    }
};
