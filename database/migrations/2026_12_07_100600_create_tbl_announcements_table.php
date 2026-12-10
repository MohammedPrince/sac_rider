<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title_en', 191);
            $table->string('title_ar', 191);
            $table->text('body_en')->nullable();
            $table->text('body_ar')->nullable();
            // Group rides and events: when and where.
            $table->dateTime('event_at')->nullable();
            $table->string('location', 191)->nullable();
            // null = the whole club
            $table->foreignId('group_id')->nullable()->constrained('tbl_groups')->nullOnDelete();
            $table->boolean('is_published')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('tbl_admins')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_announcements');
    }
};
