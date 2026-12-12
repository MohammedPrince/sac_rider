<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The club's member number from Baserow (SDAMTCC2026102): ties a rider to the member list and to the CSV import. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_riders', function (Blueprint $table) {
            $table->string('member_code', 30)->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_riders', function (Blueprint $table) {
            $table->dropUnique(['member_code']);
            $table->dropColumn('member_code');
        });
    }
};
