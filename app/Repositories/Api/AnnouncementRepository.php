<?php

namespace App\Repositories\Api;

use App\Models\Announcement;
use App\Models\Rider;
use Illuminate\Database\Eloquent\Collection;

class AnnouncementRepository
{
    /**
     * Published announcements: club-wide for visitors, plus the rider's groups.
     * Upcoming events first (soonest first), then everything else newest first.
     */
    public function visible(?Rider $rider, int $limit = 50): Collection
    {
        $groupIds = $rider?->groupIds() ?? [];
        $now = now();

        return Announcement::query()
            ->where('is_published', true)
            ->where(fn($q) => $q->whereNull('group_id')->orWhereIn('group_id', $groupIds))
            ->orderByRaw('CASE WHEN event_at >= ? THEN 0 ELSE 1 END', [$now])
            ->orderByRaw('CASE WHEN event_at >= ? THEN event_at END ASC', [$now])
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
