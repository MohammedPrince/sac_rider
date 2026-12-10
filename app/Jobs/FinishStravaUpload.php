<?php

namespace App\Jobs;

use App\Models\Ride;
use App\Repositories\Api\StravaRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Strava was still processing a GPX upload after ~30 s: keep checking in the background
 * until it has an activity id (or an error), then store it on the ride.
 */
class FinishStravaUpload implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $rideId, public int $attempt = 1)
    {
    }

    public function handle(StravaRepository $strava): void
    {
        $ride = Ride::with('rider.stravaLink')->find($this->rideId);
        if (!$ride) {
            return;
        }

        if (!$strava->finishUpload($ride, $this->attempt)) {
            self::dispatch($this->rideId, $this->attempt + 1)->delay(now()->addSeconds(30));
        }
    }
}
