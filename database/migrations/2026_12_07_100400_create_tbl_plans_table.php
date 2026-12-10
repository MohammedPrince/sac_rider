<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_plans', function (Blueprint $table) {
            $table->id();
            $table->string('title_en', 150);
            $table->string('title_ar', 150);
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->enum('level', ['beginner', 'intermediate', 'advanced'])->default('beginner');
            $table->unsignedTinyInteger('weeks')->default(8);
            $table->string('rides_per_week', 20)->nullable();
            // Least equipment a rider needs for the plan.
            $table->enum('equipment', ['phone', 'heart_rate', 'power'])->default('phone');
            $table->enum('visibility', ['public', 'members', 'assigned'])->default('public')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('tbl_admins')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tbl_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('tbl_plans')->cascadeOnDelete();
            $table->unsignedTinyInteger('week');
            // 1 = Monday ... 7 = Sunday
            $table->unsignedTinyInteger('day');
            $table->foreignId('workout_id')->constrained('tbl_workouts')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['plan_id', 'week', 'day']);
        });

        Schema::create('tbl_plan_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('tbl_plans')->cascadeOnDelete();
            // Either one rider or a whole group.
            $table->foreignId('rider_id')->nullable()->constrained('tbl_riders')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('tbl_groups')->cascadeOnDelete();
            $table->date('start_date');
            $table->foreignId('assigned_by')->nullable()->constrained('tbl_admins')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_plan_assignments');
        Schema::dropIfExists('tbl_plan_items');
        Schema::dropIfExists('tbl_plans');
    }
};
