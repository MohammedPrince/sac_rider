<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->text('description')->nullable();
            $table->foreignId('coach_id')->nullable()->constrained('tbl_admins')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tbl_group_rider', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('tbl_groups')->cascadeOnDelete();
            $table->foreignId('rider_id')->constrained('tbl_riders')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['group_id', 'rider_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_group_rider');
        Schema::dropIfExists('tbl_groups');
    }
};
