<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * First sign-in: the admin panel makes a one-time setup code (stored hashed) that the club hands to the rider.
 * The rider enters email + code in the app and creates a password. A password reset makes a new code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_riders', function (Blueprint $table) {
            $table->string('setup_code_hash')->nullable()->after('password');
            $table->timestamp('setup_code_expires_at')->nullable()->after('setup_code_hash');
            $table->unsignedTinyInteger('setup_code_attempts')->default(0)->after('setup_code_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_riders', function (Blueprint $table) {
            $table->dropColumn(['setup_code_hash', 'setup_code_expires_at', 'setup_code_attempts']);
        });
    }
};
