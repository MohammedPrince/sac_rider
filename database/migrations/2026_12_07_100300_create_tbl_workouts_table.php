<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_workouts', function (Blueprint $table) {
            $table->id();
            $table->string('title_en', 150);
            $table->string('title_ar', 150);
            $table->string('type', 30)->index();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            // public: visitors can view; members: signed-in riders; assigned: only riders given it.
            $table->enum('visibility', ['public', 'members', 'assigned'])->default('members')->index();
            // [{kind, duration, low, high, cue_en, cue_ar}, {kind: repeat, times, steps: [...]}]
            // low/high = % of the rider's threshold (FTP, threshold HR or RPE scale).
            $table->json('steps');
            $table->unsignedInteger('total_seconds')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('tbl_admins')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_workouts');
    }
};
