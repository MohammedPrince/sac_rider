<?php

namespace App\Http\Resources\Api;

use App\Models\Rider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Rider */
class RiderResource extends JsonResource
{
    /** Sign-in answer: identity only. */
    public bool $brief = false;

    public static function brief(Rider $rider): self
    {
        $resource = new self($rider);
        $resource->brief = true;

        return $resource;
    }

    public function toArray(Request $request): array
    {
        $identity = [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'status' => $this->status,
        ];

        if ($this->brief) {
            return $identity;
        }

        return $identity + [
            'weight_kg' => $this->weight_kg === null ? null : (float) $this->weight_kg,
            'bike_type' => $this->bike_type,
            'ftp_watts' => $this->ftp_watts,
            'threshold_hr' => $this->threshold_hr,
            'max_hr' => $this->max_hr,
            'language' => $this->language,
        ];
    }
}
