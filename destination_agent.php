<?php
/**
 * A. Destination Agent
 * Responsibilities:
 *  - Analyse the requested destination
 *  - Match against MySQL destinations & attractions
 *  - Provide local insights and interest-aligned activity candidates
 */

declare(strict_types=1);

class DestinationAgent
{
    public function analyse(PDO $pdo, array $context): array
    {
        $destName = trim((string) ($context['destination'] ?? ''));
        $country = trim((string) ($context['country'] ?? ''));
        $interests = $context['interests'] ?? [];

        // Lookup destination in MySQL
        $stmt = $pdo->prepare(
            'SELECT * FROM destinations
             WHERE LOWER(name) LIKE LOWER(?) OR LOWER(country) LIKE LOWER(?)
             ORDER BY (LOWER(name) = LOWER(?)) DESC, is_featured DESC
             LIMIT 1'
        );
        $likeDest = '%' . $destName . '%';
        $likeCountry = '%' . ($country ?: $destName) . '%';
        $stmt->execute([$likeDest, $likeCountry, $destName]);
        $destRecord = $stmt->fetch() ?: null;

        $attractions = [];
        if ($destRecord) {
            $aStmt = $pdo->prepare('SELECT * FROM attractions WHERE destination_id = ? ORDER BY attraction_id ASC');
            $aStmt->execute([(int) $destRecord['destination_id']]);
            $attractions = $aStmt->fetchAll();
        }

        // Score attractions by user interests
        $scored = [];
        foreach ($attractions as $attr) {
            $score = 1;
            $haystack = strtolower($attr['category'] . ' ' . $attr['name'] . ' ' . $attr['description']);
            foreach ($interests as $interest) {
                if (stripos($haystack, strtolower((string) $interest)) !== false) {
                    $score += 3;
                }
            }
            $attr['relevance_score'] = $score;
            $scored[] = $attr;
        }
        usort($scored, static fn($a, $b) => $b['relevance_score'] <=> $a['relevance_score']);

        // If destination has no seeded attractions, synthesize clearly labelled illustrative candidates
        if (empty($scored)) {
            $baseLat = $destRecord['latitude'] ?? 20.5937;
            $baseLng = $destRecord['longitude'] ?? 78.9629;
            $scored = $this->buildIllustrativeCandidates($destName ?: 'Destination', $interests, (float) $baseLat, (float) $baseLng);
        }

        return [
            'destination_id' => $destRecord['destination_id'] ?? null,
            'destination_name' => $destRecord['name'] ?? $destName,
            'country' => $destRecord['country'] ?? ($country ?: 'Custom Region'),
            'category' => $destRecord['category'] ?? ($interests[0] ?? 'Exploration'),
            'local_insights' => $destRecord['local_insights'] ?? 'Verify local opening hours and seasonal weather before booking transit or entry tickets.',
            'estimated_daily_cost_inr' => (float) ($destRecord['estimated_daily_cost_inr'] ?? 4500),
            'base_lat' => (float) ($destRecord['latitude'] ?? 20.5937),
            'base_lng' => (float) ($destRecord['longitude'] ?? 78.9629),
            'attractions' => $scored,
            'data_source' => $destRecord ? 'curated_mysql_catalog' : 'illustrative_template',
        ];
    }

    private function buildIllustrativeCandidates(string $destName, array $interests, float $lat, float $lng): array
    {
        $interestLabel = !empty($interests) ? implode(', ', array_slice($interests, 0, 3)) : 'Sightseeing & Culture';
        return [
            [
                'name' => $destName . ' Heritage & City Center Walk',
                'category' => 'Culture & Heritage',
                'description' => 'Illustrative introductory walk covering historic landmarks and central neighbourhoods.',
                'estimated_duration_mins' => 150,
                'estimated_cost_inr' => 400,
                'best_time_slot' => 'Morning',
                'latitude' => $lat + 0.012,
                'longitude' => $lng + 0.010,
            ],
            [
                'name' => $destName . ' Signature Scenic Viewpoint',
                'category' => 'Sightseeing',
                'description' => 'Illustrative sightseeing stop aligned with ' . $interestLabel . '.',
                'estimated_duration_mins' => 120,
                'estimated_cost_inr' => 600,
                'best_time_slot' => 'Afternoon',
                'latitude' => $lat - 0.015,
                'longitude' => $lng + 0.018,
            ],
            [
                'name' => 'Regional Culinary & Market Trail in ' . $destName,
                'category' => 'Food & Dining',
                'description' => 'Sample regional dishes and explore artisan stalls in the evening.',
                'estimated_duration_mins' => 120,
                'estimated_cost_inr' => 950,
                'best_time_slot' => 'Evening',
                'latitude' => $lat + 0.008,
                'longitude' => $lng - 0.014,
            ],
            [
                'name' => $destName . ' Outdoor & Nature Excursion',
                'category' => 'Adventure',
                'description' => 'Half-day nature or outdoor activity tailored to your trip preferences.',
                'estimated_duration_mins' => 180,
                'estimated_cost_inr' => 1400,
                'best_time_slot' => 'Morning',
                'latitude' => $lat + 0.025,
                'longitude' => $lng + 0.022,
            ],
            [
                'name' => $destName . ' Relaxed Waterfront / Park Sunset',
                'category' => 'Relaxation',
                'description' => 'Unwind at a scenic local promenade or sunset viewpoint.',
                'estimated_duration_mins' => 90,
                'estimated_cost_inr' => 300,
                'best_time_slot' => 'Evening',
                'latitude' => $lat - 0.009,
                'longitude' => $lng - 0.011,
            ],
        ];
    }
}
