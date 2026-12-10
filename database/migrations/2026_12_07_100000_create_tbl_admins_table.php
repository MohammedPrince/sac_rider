<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('username', 150)->unique();
            $table->string('email', 191)->nullable()->unique();
            $table->string('password');
            // super_admin: everything; coach: workouts, plans, riders, groups; viewer: read only.
            $table->enum('role', ['super_admin', 'coach', 'viewer'])->default('coach')->index();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_admins');
    }
};
