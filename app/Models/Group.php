<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Group extends Model
{
    use SoftDeletes, LogsActivity, HasTranslations;

    protected $table = 'tbl_groups';

    protected $fillable = ['name_en', 'name_ar', 'description', 'coach_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function riders(): BelongsToMany
    {
        return $this->belongsToMany(Rider::class, 'tbl_group_rider')->withTimestamps();
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'coach_id');
    }

    /** ActivityLogger label. */
    public function getNameAttribute(): string
    {
        return (string) $this->name_en;
    }
}
