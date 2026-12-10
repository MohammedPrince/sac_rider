<?php

namespace App\Http\Resources\Api;

use App\Models\RiderNotification;
use App\Support\ApiDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One inbox item (RIDER_API.md 4.9). "id" is the notification id, the same as in the push data. @mixin RiderNotification */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $n = $this->notification;

        return [
            'id' => $n->id,
            'type' => $n->type,
            'title_en' => $n->title_en,
            'title_ar' => $n->title_ar,
            'body_en' => $n->body_en,
            'body_ar' => $n->body_ar,
            'link_url' => $n->link_url,
            'announcement_id' => $n->announcement_id,
            'sent_at' => ApiDate::dateTime($this->created_at),
            'read_at' => ApiDate::dateTime($this->read_at),
        ];
    }
}
