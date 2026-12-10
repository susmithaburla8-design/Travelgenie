<?php
/**
 * B. Itinerary Agent
 * Responsibilities:
 *  - Build day-wise schedules from start_date to end_date
 *  - Tune density based on travel pace (Relaxed / Balanced / Fast-paced)
 *  - Scale indicative costs for currency & style
 */

declare(strict_types=1);

class ItineraryAgent
{
    public function generateSchedule(array $context, array $destinationAnalysis): array
    {
        $startDate = new DateTimeImmutable($context['start_date']);
        $totalDays = max(1, min(30, (int) $context['total_days']));
        $pace = $context['travel_pace'] ?? 'Balanced';
        $style = $context['travel_style'] ?? 'Standard';
        $currency = $context['currency'] ?? 'INR';
        $travellers = max(1, (int) ($context['travellers_count'] ?? 1));
        $destName = $destinationAnalysis['destination_name'] ?? ($context['destination'] ?? 'Destination');
        $attractions = $destinationAnalysis['attractions'] ?? [];

        $slotsPerDay = match ($pace) {
            'Relaxed' => 2,
            'Fast-paced' => 4,
            default => 3,
        };

        $styleMultiplier = match ($style) {
            'Budget' => 0.75,
            'Premium' => 1.45,
            'Luxury' => 2.25,
            default => 1.0,
        };

        $slotTimes = [
            ['09:00:00', '11:30:00', 'Morning'],
            ['13:30:00', '16:00:00', 'Afternoon'],
            ['18:00:00', '20:30:00', 'Evening'],
            ['20:45:00', '22:00:00', 'Evening'],
        ];

        $days = [];
        $attrIndex = 0;
        $attrCount = count($attractions);

        for ($d = 1; $d <= $totalDays; $d++) {
            $dateStr = $startDate->modify('+' . ($d - 1) . ' days')->format('Y-m-d');
            $dayTitle = match (true) {
                $d === 1 => "Arrival & First Impressions in {$destName}",
                $d === $totalDays && $totalDays > 1 => "Leisurely Finale & Departure from {$destName}",
                $d % 2 === 0 => "Exploration & Signature Experiences",
                default => "Culture, Local Flavours & Scenic Stops",
            };

            $items = [];
            for ($s = 0; $s < $slotsPerDay; $s++) {
                // Day 1 Morning: Arrival & Check-in
                if ($d === 1 && $s === 0) {
                    $estInr = round(1200 * $styleMultiplier * min($travellers, 4), 2);
                    $items[] = [
                        'activity_name' => 'Arrival & Accommodation Check-in',
                        'place' => $destName . ' Central Stay Area',
                        'time' => '10:30:00',
                        'end_time' => '12:30:00',
                        'estimated_duration_mins' => 120,
                        'category' => 'Arrival & Transit',
                        'estimated_cost' => convert_from_inr($estInr, $currency),
                        'latitude' => $destinationAnalysis['base_lat'] ?? null,
                        'longitude' => $destinationAnalysis['base_lng'] ?? null,
                        'notes' => 'Indicative arrival transfer & check-in window (illustrative).',
                        'sort_order' => 1,
                    ];
                    continue;
                }

                // Final Day Last Slot: Departure
                if ($d === $totalDays && $s === $slotsPerDay - 1 && $totalDays > 1) {
                    $estInr = round(900 * $styleMultiplier, 2);
                    $items[] = [
                        'activity_name' => 'Souvenir Stop & Return Transit',
                        'place' => $destName . ' Transit Hub',
                        'time' => '16:30:00',
                        'end_time' => '18:30:00',
                        'estimated_duration_mins' => 120,
                        'category' => 'Arrival & Transit',
                        'estimated_cost' => convert_from_inr($estInr, $currency),
                        'latitude' => $destinationAnalysis['base_lat'] ?? null,
                        'longitude' => $destinationAnalysis['base_lng'] ?? null,
                        'notes' => 'Allow buffer time before your scheduled departure.',
                        'sort_order' => $s + 1,
                    ];
                    continue;
                }

                if ($attrCount > 0) {
                    $attr = $attractions[$attrIndex % $attrCount];
                    $attrIndex++;
                    $baseCostInr = max(300, (float) ($attr['estimated_cost_inr'] ?? 600));
                    $scaledInr = round($baseCostInr * $styleMultiplier * $travellers, 2);
                    $slot = $slotTimes[$s] ?? $slotTimes[2];

                    $items[] = [
                        'activity_name' => $attr['name'],
                        'place' => $attr['name'] . ', ' . $destName,
                        'time' => $slot[0],
                        'end_time' => $slot[1],
                        'estimated_duration_mins' => (int) ($attr['estimated_duration_mins'] ?? 120),
                        'category' => $attr['category'] ?? 'Sightseeing',
                        'estimated_cost' => convert_from_inr($scaledInr, $currency),
                        'latitude' => $attr['latitude'] ?? ($destinationAnalysis['base_lat'] ?? null),
                        'longitude' => $attr['longitude'] ?? ($destinationAnalysis['base_lng'] ?? null),
                        'notes' => ($attr['description'] ?? 'Suggested attraction') . ' (Indicative estimate)',
                        'sort_order' => $s + 1,
                    ];
                }
            }

            $days[] = [
                'day_number' => $d,
                'date' => $dateStr,
                'title' => $dayTitle,
                'summary' => sprintf('%d planned activities (%s pace)', count($items), $pace),
                'items' => $items,
            ];
        }

        return $days;
    }
}
