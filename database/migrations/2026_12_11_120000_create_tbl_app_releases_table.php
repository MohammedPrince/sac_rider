<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * APK files uploaded in the admin panel (App & downloads). The one marked current in tbl_app_settings
 * (android_release_id) is served at /download/android and linked from the landing page and from the app's
 * update prompt. Update rules (minimum version, force) live in tbl_app_settings too (App\Support\AppReleases).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_app_releases', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 20)->default('android');
            $table->string('version', 20);
            // storage/app/private/apks/<file_name>; never public, served through the download route.
            $table->string('file_name', 120);
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64);
            $table->string('notes_en', 1000)->nullable();
            $table->string('notes_ar', 1000)->nullable();
            $table->unsignedInteger('downloads')->default(0);
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->unique(['platform', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_app_releases');
    }
};
