<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_riders', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->string('phone', 30)->unique();
            $table->string('email', 191)->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('city', 100)->nullable();
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->date('birth_date')->nullable();
            // Training profile: drives zones and estimated power.
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->enum('bike_type', ['road', 'mtb', 'hybrid', 'other'])->default('road');
            $table->unsignedSmallInteger('ftp_watts')->nullable();
            $table->unsignedSmallInteger('threshold_hr')->nullable();
            $table->unsignedSmallInteger('max_hr')->nullable();
            $table->enum('language', ['en', 'ar'])->default('ar');
            // pending until a club admin approves the account.
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('tbl_admins')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_riders');
    }
};
