<?php

namespace App\Support\Strava;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * A ride as GPX 1.1, the same file the app exports (SAC_App lib/features/share/gpx_export.dart):
 * heart rate and cadence in gpxtpx:TrackPointExtension, power as <power>. No hidden ends:
 * the rider's own Strava privacy zones handle that.
 */
class GpxBuilder
{
    /** @param array<int, array<int, int|float>> $points [lat, lon, seconds] or [lat, lon, seconds, hr, cadence, power] */
    public static function build(DateTimeInterface $startedAt, array $points, string $name): string
    {
        $start = Carbon::instance($startedAt)->utc();

        $gpx = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<gpx version="1.1" creator="SAC Rider" xmlns="http://www.topografix.com/GPX/1/1" '
            . 'xmlns:gpxtpx="http://www.garmin.com/xmlschemas/TrackPointExtension/v1">' . "\n"
            . '  <metadata><time>' . self::time($start) . '</time></metadata>' . "\n"
            . "  <trk>\n"
            . '    <name>' . htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</name>\n"
            . "    <type>cycling</type>\n"
            . "    <trkseg>\n";

        foreach ($points as $p) {
            $time = $start->copy()->addMilliseconds((int) round($p[2] * 1000));
            $gpx .= sprintf(
                '      <trkpt lat="%.7F" lon="%.7F"><time>%s</time>%s</trkpt>' . "\n",
                $p[0],
                $p[1],
                self::time($time),
                self::sensors($p),
            );
        }

        return $gpx . "    </trkseg>\n  </trk>\n</gpx>\n";
    }

    private static function sensors(array $p): string
    {
        if (count($p) < 6) {
            return '';
        }
        [$hr, $cad, $power] = [(int) round($p[3]), (int) round($p[4]), (int) round($p[5])];
        if ($hr <= 0 && $cad <= 0 && $power <= 0) {
            return '';
        }

        $xml = '<extensions>';
        if ($power > 0) {
            $xml .= "<power>{$power}</power>";
        }
        if ($hr > 0 || $cad > 0) {
            $xml .= '<gpxtpx:TrackPointExtension>'
                . ($hr > 0 ? "<gpxtpx:hr>{$hr}</gpxtpx:hr>" : '')
                . ($cad > 0 ? "<gpxtpx:cad>{$cad}</gpxtpx:cad>" : '')
                . '</gpxtpx:TrackPointExtension>';
        }

        return $xml . '</extensions>';
    }

    private static function time(Carbon $time): string
    {
        return $time->format('Y-m-d\TH:i:s.v\Z');
    }
}
