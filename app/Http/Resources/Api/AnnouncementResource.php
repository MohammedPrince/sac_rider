<?php

namespace App\Http\Resources\Api;

use App\Models\Announcement;
use App\Support\ApiDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Announcement */
class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title_en' => $this->title_en,
            'title_ar' => $this->title_ar,
            'body_en' => $this->body_en,
            'body_ar' => $this->body_ar,
            'event_at' => ApiDate::dateTime($this->event_at),
            'location' => $this->location,
        ];
    }
}
