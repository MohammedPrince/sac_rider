<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use App\Support\WorkoutSteps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workout extends Model
{
    use SoftDeletes, LogsActivity, HasTranslations;

    protected $table = 'tbl_workouts';

    protected $fillable = [
        'title_en',
        'title_ar',
        'type',
        'description_en',
        'description_ar',
        'visibility',
        'steps',
        'total_seconds',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(PlanItem::class);
    }

    /** Steps with repeats unrolled (charts, the app's player). */
    public function flatSteps(): array
    {
        return WorkoutSteps::flatten($this->steps ?? []);
    }
}
