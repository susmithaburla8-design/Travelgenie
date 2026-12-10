<?php
/**
 * Central TravelGenie Orchestrator
 * Coordinates Destination, Itinerary, Budget, Route, and Group logical agents,
 * resolves conflicts, persists structured plans to MySQL, and supports optional server-side AI API.
 */

declare(strict_types=1);

require_once __DIR__ . '/destination_agent.php';
require_once __DIR__ . '/itinerary_agent.php';
require_once __DIR__ . '/budget_agent.php';
require_once __DIR__ . '/route_agent.php';
require_once __DIR__ . '/group_agent.php';

class TravelGenieOrchestrator
{
    private DestinationAgent $destinationAgent;
    private ItineraryAgent $itineraryAgent;
    private BudgetAgent $budgetAgent;
    private RouteAgent $routeAgent;
    private GroupAgent $groupAgent;

    public function __construct()
    {
        $this->destinationAgent = new DestinationAgent();
        $this->itineraryAgent = new ItineraryAgent();
        $this->budgetAgent = new BudgetAgent();
        $this->routeAgent = new RouteAgent();
        $this->groupAgent = new GroupAgent();
    }

    /**
     * Generates a coordinated travel plan and persists trip, itinerary, budget, and preferences in MySQL.
     */
    public function createSmartTrip(PDO $pdo, int $userId, array $input): array
    {
        $context = $this->validateAndNormalizeContext($input);

        // 1. Destination Agent
        $destAnalysis = $this->destinationAgent->analyse($pdo, $context);

        // 2. Itinerary Agent
        $schedule = $this->itineraryAgent->generateSchedule($context, $destAnalysis);

        // 3. Budget Agent
        $budgetAnalysis = $this->budgetAgent->analyseBudget($context, $destAnalysis, $schedule);

        // Conflict Resolution: If budget overrun and user picked Budget style, trim optional paid slots
        if ($budgetAnalysis['is_over_budget'] && $context['travel_style'] === 'Budget') {
            foreach ($schedule as &$day) {
                if (count($day['items']) > 2) {
                    array_pop($day['items']);
                }
            }
            unset($day);
            $budgetAnalysis = $this->budgetAgent->analyseBudget($context, $destAnalysis, $schedule);
        }

        // 4. Route Agent
        $routePlan = $this->routeAgent->buildRouteSequence($schedule, $destAnalysis);

        $isGroup = $context['travellers_count'] > 1 || !empty($input['is_group_trip']);
        $aiSummary = sprintf(
            'Coordinated by TravelGenie 5-Agent Orchestrator (%s): %d-day %s plan for %s (%d traveller%s, %s pace, est. %s total).',
            tg_env('AI_API_KEY', '') !== '' ? 'AI-Assisted' : 'Rule-Based Engine',
            $context['total_days'],
            $context['travel_style'],
            $destAnalysis['destination_name'],
            $context['travellers_count'],
            $context['travellers_count'] > 1 ? 's' : '',
            $context['travel_pace'],
            format_currency($budgetAnalysis['total_budget'], $budgetAnalysis['currency'])
        );

        $pdo->beginTransaction();
        try {
            $status = $this->inferStatus($context['start_date'], $context['end_date']);
            $tripStmt = $pdo->prepare(
                'INSERT INTO trips (user_id, destination_id, title, country, state_region, destination, additional_destinations, start_date, end_date, total_days, adults_count, children_count, travellers_count, travel_style, travel_pace, status, is_group_trip, notes, ai_summary)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $tripStmt->execute([
                $userId,
                $destAnalysis['destination_id'],
                $context['title'],
                $destAnalysis['country'],
                $context['state_region'] ?: null,
                $destAnalysis['destination_name'],
                !empty($context['additional_destinations']) ? json_encode($context['additional_destinations']) : null,
                $context['start_date'],
                $context['end_date'],
                $context['total_days'],
                $context['adults_count'],
                $context['children_count'],
                $context['travellers_count'],
                $context['travel_style'],
                $context['travel_pace'],
                $status,
                $isGroup ? 1 : 0,
                $context['notes'] ?: null,
                $aiSummary,
            ]);
            $tripId = (int) $pdo->lastInsertId();

            // Save preferences
            $prefStmt = $pdo->prepare(
                'INSERT INTO trip_preferences (trip_id, user_id, interests_json, spending_level, budget_mode, preferred_pace)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $prefStmt->execute([
                $tripId,
                $userId,
                json_encode($context['interests']),
                $context['spending_level'],
                $context['budget_mode'],
                $context['travel_pace'],
            ]);

            // Save itinerary days & items
            $this->persistSchedule($pdo, $tripId, $schedule);

            // Save budget & initial estimated expenses
            $bStmt = $pdo->prepare(
                'INSERT INTO budgets (trip_id, total, per_person_budget, currency, allocation_json)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $bStmt->execute([
                $tripId,
                $budgetAnalysis['total_budget'],
                $budgetAnalysis['per_person_budget'],
                $budgetAnalysis['currency'],
                json_encode($budgetAnalysis['allocation']),
            ]);
            $budgetId = (int) $pdo->lastInsertId();

            $eStmt = $pdo->prepare(
                'INSERT INTO expenses (budget_id, user_id, title, category, amount, expense_type, expense_date, notes)
                 VALUES (?, ?, ?, ?, ?, "estimated", ?, "Generated by TravelGenie Budget Agent (indicative estimate)")'
            );
            foreach ($budgetAnalysis['estimated_expenses'] as $exp) {
                $eStmt->execute([
                    $budgetId,
                    $userId,
                    $exp['title'],
                    $exp['category'],
                    $exp['amount'],
                    $context['start_date'],
                ]);
            }

            // 5. Group Agent
            $this->groupAgent->syncCreatorMembership($pdo, $tripId, $userId, $isGroup);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return [
            'trip_id' => $tripId,
            'destination' => $destAnalysis,
            'schedule' => $schedule,
            'budget' => $budgetAnalysis,
            'route' => $routePlan,
            'summary' => $aiSummary,
        ];
    }

    /**
     * Regenerates itinerary days/items for an existing trip.
     */
    public function regenerateItinerary(PDO $pdo, array $trip, array $interests = []): array
    {
        $context = [
            'destination' => $trip['destination'],
            'country' => $trip['country'],
            'start_date' => $trip['start_date'],
            'end_date' => $trip['end_date'],
            'total_days' => (int) $trip['total_days'],
            'travellers_count' => (int) $trip['travellers_count'],
            'travel_style' => $trip['travel_style'],
            'travel_pace' => $trip['travel_pace'],
            'interests' => $interests,
            'currency' => 'INR',
        ];

        $bStmt = $pdo->prepare('SELECT currency FROM budgets WHERE trip_id = ? LIMIT 1');
        $bStmt->execute([(int) $trip['trip_id']]);
        if ($bRow = $bStmt->fetch()) {
            $context['currency'] = $bRow['currency'];
        }

        $destAnalysis = $this->destinationAgent->analyse($pdo, $context);
        $schedule = $this->itineraryAgent->generateSchedule($context, $destAnalysis);

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM itinerary_days WHERE trip_id = ?')->execute([(int) $trip['trip_id']]);
            $this->persistSchedule($pdo, (int) $trip['trip_id'], $schedule);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $schedule;
    }

    /**
     * Conversational AI Assistant handler (supports optional server-side AI API or honest Rule-Based Demo Mode).
     */
    public function handleAssistantPrompt(PDO $pdo, int $userId, string $prompt, ?int $tripId = null): array
    {
        $apiKey = trim((string) tg_env('AI_API_KEY', ''));
        $endpoint = trim((string) tg_env('AI_API_ENDPOINT', ''));
        $model = trim((string) tg_env('AI_MODEL', 'gpt-4o-mini'));

        $tripContext = null;
        if ($tripId) {
            $tripContext = authorize_trip_access($tripId, $userId);
        }

        // Attempt live external AI API only if actually configured
        if ($apiKey !== '' && $endpoint !== '') {
            $liveReply = $this->callExternalAiApi($endpoint, $apiKey, $model, $prompt, $tripContext);
            if ($liveReply !== null) {
                return [
                    'mode' => 'live_ai',
                    'mode_label' => 'Live AI Assistant',
                    'reply_text' => $liveReply,
                    'structured' => null,
                ];
            }
        }

        // Honest, clearly labelled Rule-Based Demonstration Mode
        return $this->buildRuleBasedAssistantResponse($pdo, $prompt, $tripContext);
    }

    private function buildRuleBasedAssistantResponse(PDO $pdo, string $prompt, ?array $tripContext): array
    {
        $lower = strtolower($prompt);

        // Extract simple signals from natural-language prompt
        $days = 4;
        if (preg_match('/(\d+)\s*(?:day|days|night|nights)/i', $prompt, $m)) {
            $days = max(1, min(14, (int) $m[1]));
        }

        $travellers = $tripContext ? (int) $tripContext['travellers_count'] : 2;
        if (preg_match('/(\d+)\s*(?:friend|friends|people|traveller|travellers|person|adults)/i', $prompt, $m)) {
            $travellers = max(1, min(20, (int) $m[1]));
        } elseif (str_contains($lower, 'two friends')) {
            $travellers = 3;
        } elseif (str_contains($lower, 'solo')) {
            $travellers = 1;
        }

        $budgetAmount = 0;
        if (preg_match('/(?:₹|rs\.?|inr|\$)?\s*([\d,]{3,8})/i', $prompt, $m)) {
            $budgetAmount = (float) str_replace(',', '', $m[1]);
        }
        $perPersonMode = str_contains($lower, 'per person') || str_contains($lower, '/person');

        // Match destination from database or prompt
        $matchedDest = $tripContext['destination'] ?? 'Goa';
        $destRows = $pdo->query('SELECT name, country FROM destinations')->fetchAll();
        foreach ($destRows as $row) {
            if (stripos($prompt, $row['name']) !== false) {
                $matchedDest = $row['name'];
                break;
            }
        }

        $detectedInterests = [];
        foreach (all_travel_interests() as $interest) {
            if (stripos($prompt, strtolower($interest)) !== false) {
                $detectedInterests[] = $interest;
            }
        }
        if (empty($detectedInterests)) {
            $detectedInterests = ['Sightseeing', 'Culture', 'Food'];
        }

        $context = [
            'title' => $matchedDest . ' ' . $days . '-Day Smart Plan',
            'destination' => $matchedDest,
            'country' => $tripContext['country'] ?? '',
            'start_date' => $tripContext['start_date'] ?? date('Y-m-d', strtotime('+14 days')),
            'end_date' => date('Y-m-d', strtotime('+' . (13 + $days) . ' days')),
            'total_days' => $days,
            'travellers_count' => $travellers,
            'travel_style' => $tripContext['travel_style'] ?? 'Standard',
            'travel_pace' => $tripContext['travel_pace'] ?? 'Balanced',
            'interests' => $detectedInterests,
            'budget_amount' => $budgetAmount,
            'budget_mode' => $perPersonMode ? 'per_person' : 'total',
            'currency' => 'INR',
        ];

        $destAnalysis = $this->destinationAgent->analyse($pdo, $context);
        $schedule = $this->itineraryAgent->generateSchedule($context, $destAnalysis);
        $budget = $this->budgetAgent->analyseBudget($context, $destAnalysis, $schedule);
        $route = $this->routeAgent->buildRouteSequence($schedule, $destAnalysis);

        $lines = [];
        $lines[] = "Rule-Based Demonstration Mode (No external AI API key configured):";
        $lines[] = sprintf(
            "Destination: %s (%s) | Duration: %d days | Travellers: %d | Interests: %s",
            $destAnalysis['destination_name'],
            $destAnalysis['country'],
            $days,
            $travellers,
            implode(', ', $detectedInterests)
        );
        $lines[] = sprintf(
            "Indicative Budget: %s total (%s per person) — split across Accommodation (%s), Transport (%s), Food (%s), and Activities (%s).",
            format_currency($budget['total_budget'], $budget['currency']),
            format_currency($budget['per_person_budget'], $budget['currency']),
            format_currency($budget['allocation']['Accommodation'], $budget['currency']),
            format_currency($budget['allocation']['Transportation'], $budget['currency']),
            format_currency($budget['allocation']['Food'], $budget['currency']),
            format_currency($budget['allocation']['Activities'], $budget['currency'])
        );
        $lines[] = "Suggested Day-Wise Highlights (Illustrative):";
        foreach ($schedule as $d) {
            $titles = array_map(static fn($i) => $i['activity_name'], $d['items']);
            $lines[] = "• Day {$d['day_number']} ({$d['title']}): " . implode(' → ', $titles);
        }
        $lines[] = "Tip: Click 'Create Trip From This Plan' below to save this structured itinerary and budget directly into MySQL.";

        return [
            'mode' => 'rule_based_demo',
            'mode_label' => 'Rule-Based Demonstration Mode',
            'reply_text' => implode("\n\n", $lines),
            'structured' => [
                'context' => $context,
                'destination' => $destAnalysis,
                'schedule' => $schedule,
                'budget' => $budget,
                'route' => $route,
            ],
        ];
    }

    private function callExternalAiApi(string $endpoint, string $apiKey, string $model, string $prompt, ?array $tripContext): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $systemMsg = 'You are TravelGenie AI, a helpful travel planning assistant. Clearly distinguish indicative estimates from confirmed prices.';
        if ($tripContext) {
            $systemMsg .= ' Active trip context: ' . $tripContext['destination'] . ' for ' . $tripContext['total_days'] . ' days.';
        }

        $payload = json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemMsg],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.6,
        ]);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 18,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $httpCode >= 400) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return $decoded['choices'][0]['message']['content'] ?? null;
    }

    private function persistSchedule(PDO $pdo, int $tripId, array $schedule): void
    {
        $dayStmt = $pdo->prepare(
            'INSERT INTO itinerary_days (trip_id, day_number, date, title, summary) VALUES (?, ?, ?, ?, ?)'
        );
        $itemStmt = $pdo->prepare(
            'INSERT INTO itinerary_items (day_id, activity_name, place, time, end_time, estimated_duration_mins, category, estimated_cost, latitude, longitude, notes, sort_order, is_estimated)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );

        foreach ($schedule as $day) {
            $dayStmt->execute([
                $tripId,
                $day['day_number'],
                $day['date'],
                $day['title'],
                $day['summary'],
            ]);
            $dayId = (int) $pdo->lastInsertId();
            foreach ($day['items'] as $item) {
                $itemStmt->execute([
                    $dayId,
                    $item['activity_name'],
                    $item['place'],
                    $item['time'],
                    $item['end_time'],
                    $item['estimated_duration_mins'],
                    $item['category'],
                    $item['estimated_cost'],
                    $item['latitude'],
                    $item['longitude'],
                    $item['notes'],
                    $item['sort_order'],
                ]);
            }
        }
    }

    private function validateAndNormalizeContext(array $input): array
    {
        $destination = sanitize_text($input['destination'] ?? '', 180);
        $country = sanitize_text($input['country'] ?? '', 100);
        $stateRegion = sanitize_text($input['state_region'] ?? '', 120);
        $startDate = sanitize_text($input['start_date'] ?? '', 20);
        $endDate = sanitize_text($input['end_date'] ?? '', 20);

        if ($destination === '' || $country === '') {
            throw new InvalidArgumentException('Country and destination city are required.');
        }

        $startDt = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
        $endDt = DateTimeImmutable::createFromFormat('Y-m-d', $endDate);
        if (!$startDt || !$endDt || $endDt < $startDt) {
            throw new InvalidArgumentException('Please provide valid start and end dates where return date is on or after start date.');
        }

        $totalDays = (int) $startDt->diff($endDt)->days + 1;
        if ($totalDays > 30) {
            throw new InvalidArgumentException('Trip duration cannot exceed 30 days per plan.');
        }

        $adults = max(1, min(30, (int) ($input['adults_count'] ?? 1)));
        $children = max(0, min(20, (int) ($input['children_count'] ?? 0)));
        $travellers = max(1, $adults + $children);

        $style = in_array($input['travel_style'] ?? '', ['Budget', 'Standard', 'Premium', 'Luxury'], true)
            ? $input['travel_style'] : 'Standard';
        $pace = in_array($input['travel_pace'] ?? '', ['Relaxed', 'Balanced', 'Fast-paced'], true)
            ? $input['travel_pace'] : 'Balanced';
        $spendingLevel = in_array($input['spending_level'] ?? '', ['Frugal', 'Moderate', 'Comfort', 'Indulgent'], true)
            ? $input['spending_level'] : 'Moderate';
        $budgetMode = ($input['budget_mode'] ?? 'total') === 'per_person' ? 'per_person' : 'total';
        $currency = strtoupper(sanitize_text($input['currency'] ?? 'INR', 10));
        if (!array_key_exists($currency, supported_currencies())) {
            $currency = 'INR';
        }

        $interests = array_values(array_intersect(all_travel_interests(), (array) ($input['interests'] ?? [])));
        if (empty($interests)) {
            $interests = ['Culture', 'Food'];
        }

        $title = sanitize_text($input['title'] ?? '', 180);
        if ($title === '') {
            $title = $destination . ' ' . $totalDays . '-Day Smart Journey';
        }

        $additional = array_values(array_filter(array_map(
            static fn($v) => sanitize_text((string) $v, 100),
            explode(',', (string) ($input['additional_destinations'] ?? ''))
        )));

        return [
            'title' => $title,
            'destination' => $destination,
            'country' => $country,
            'state_region' => $stateRegion,
            'additional_destinations' => $additional,
            'start_date' => $startDt->format('Y-m-d'),
            'end_date' => $endDt->format('Y-m-d'),
            'total_days' => $totalDays,
            'adults_count' => $adults,
            'children_count' => $children,
            'travellers_count' => $travellers,
            'interests' => $interests,
            'travel_style' => $style,
            'travel_pace' => $pace,
            'spending_level' => $spendingLevel,
            'budget_mode' => $budgetMode,
            'budget_amount' => (float) ($input['budget_amount'] ?? 0),
            'currency' => $currency,
            'notes' => sanitize_text($input['notes'] ?? '', 500),
        ];
    }

    private function inferStatus(string $startDate, string $endDate): string
    {
        $today = date('Y-m-d');
        if ($endDate < $today) {
            return 'Completed';
        }
        if ($startDate <= $today && $endDate >= $today) {
            return 'Ongoing';
        }
        return 'Upcoming';
    }
}
