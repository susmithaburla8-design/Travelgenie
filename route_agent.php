<?php
/**
 * D. Route Agent
 * Responsibilities:
 *  - Sequence destination stops cleanly
 *  - Prepare coordinates for Leaflet / Maps API display
 *  - Provide non-live route overview without fabricating live traffic/times
 */

declare(strict_types=1);

class RouteAgent
{
    public function buildRouteSequence(array $days, array $destinationAnalysis): array
    {
        $stops = [];
        $sequence = 1;
        $baseLat = (float) ($destinationAnalysis['base_lat'] ?? 20.5937);
        $baseLng = (float) ($destinationAnalysis['base_lng'] ?? 78.9629);

        foreach ($days as $day) {
            foreach ($day['items'] as $item) {
                $lat = isset($item['latitude']) && $item['latitude'] !== null ? (float) $item['latitude'] : ($baseLat + ($sequence * 0.008));
                $lng = isset($item['longitude']) && $item['longitude'] !== null ? (float) $item['longitude'] : ($baseLng + ($sequence * 0.006));
                $stops[] = [
                    'sequence' => $sequence++,
                    'day_number' => $day['day_number'],
                    'date' => $day['date'],
                    'activity_name' => $item['activity_name'],
                    'place' => $item['place'],
                    'time' => $item['time'],
                    'category' => $item['category'],
                    'latitude' => round($lat, 6),
                    'longitude' => round($lng, 6),
                ];
            }
        }

        return [
            'stop_count' => count($stops),
            'stops' => $stops,
            'maps_api_configured' => tg_env('MAPS_API_KEY', '') !== '',
            'disclaimer' => 'Stop sequence uses stored or illustrative destination coordinates. Live traffic and real-time transit durations are not fabricated.',
        ];
    }
}
