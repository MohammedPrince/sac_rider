<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanAssignment extends Model
{
    use LogsActivity;

    protected $table = 'tbl_plan_assignments';

    protected $fillable = ['plan_id', 'rider_id', 'group_id', 'start_date', 'assigned_by'];

    protected function casts(): array
    {
        return ['start_date' => 'date'];
    }

    /** Started by the rider in the app (no admin), as opposed to given by a coach. */
    public function isSelfStarted(): bool
    {
        return $this->rider_id !== null && $this->assigned_by === null;
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_by');
    }
}
