<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A message sent to riders: one inbox row each (RiderNotification) and a push to their phones. */
class Notification extends Model
{
    use SoftDeletes, LogsActivity, HasTranslations;

    public const TYPES = ['general', 'announcement', 'training'];
    public const AUDIENCES = ['all', 'approved', 'groups', 'riders'];

    protected $table = 'tbl_notifications';

    protected $fillable = [
        'type',
        'announcement_id',
        'title_en',
        'title_ar',
        'body_en',
        'body_ar',
        'link_url',
        'audience_type',
        'audience_ids',
        'status',
        'recipients_count',
        'devices_count',
        'push_sent',
        'push_failed',
        'sent_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'audience_ids' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(RiderNotification::class);
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
