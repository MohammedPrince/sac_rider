<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use SoftDeletes, LogsActivity, HasTranslations;

    public const MAX_WEEKS = 16;

    protected $table = 'tbl_plans';

    protected $fillable = [
        'title_en',
        'title_ar',
        'description_en',
        'description_ar',
        'level',
        'weeks',
        'rides_per_week',
        'equipment',
        'visibility',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanItem::class)->orderBy('week')->orderBy('day');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PlanAssignment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /** [week][day] => workout_id, for the plan grid. */
    public function grid(): array
    {
        $grid = [];
        foreach ($this->items as $item) {
            $grid[$item->week][$item->day] = $item->workout_id;
        }

        return $grid;
    }
}
