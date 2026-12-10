<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Website visitor counter. One row per visitor per day; no IP address or user agent is stored, only a
| one-way hash that changes every day (so visitors cannot be followed from one day to the next).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_site_visits', function (Blueprint $table) {
            $table->id();
            $table->date('visited_on');
            $table->char('visitor_hash', 64);
            $table->unsignedInteger('hits')->default(1);
            $table->timestamps();

            $table->unique(['visited_on', 'visitor_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_site_visits');
    }
};
