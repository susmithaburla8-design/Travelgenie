<?php
/**
 * C. Budget Agent
 * Responsibilities:
 *  - Calculate total & per-person budgets
 *  - Allocate budget across 6 expense categories
 *  - Detect budget overruns & recommend cost-conscious adjustments
 */

declare(strict_types=1);

class BudgetAgent
{
    public function analyseBudget(array $context, array $destinationAnalysis, array $days): array
    {
        $currency = strtoupper((string) ($context['currency'] ?? 'INR'));
        $travellers = max(1, (int) ($context['travellers_count'] ?? 1));
        $totalDays = max(1, (int) ($context['total_days'] ?? 1));
        $style = $context['travel_style'] ?? 'Standard';
        $budgetMode = $context['budget_mode'] ?? 'total';
        $inputBudget = max(0.0, (float) ($context['budget_amount'] ?? 0));

        // Estimate baseline if user enters 0
        if ($inputBudget <= 0) {
            $dailyInr = (float) ($destinationAnalysis['estimated_daily_cost_inr'] ?? 4500);
            $styleFactor = match ($style) {
                'Budget' => 0.75,
                'Premium' => 1.5,
                'Luxury' => 2.4,
                default => 1.0,
            };
            $totalInr = $dailyInr * $totalDays * $travellers * $styleFactor;
            $totalBudget = convert_from_inr($totalInr, $currency);
            $perPerson = round($totalBudget / $travellers, 2);
        } elseif ($budgetMode === 'per_person') {
            $perPerson = round($inputBudget, 2);
            $totalBudget = round($perPerson * $travellers, 2);
        } else {
            $totalBudget = round($inputBudget, 2);
            $perPerson = round($totalBudget / $travellers, 2);
        }

        // Category weights tuned by travel style
        $weights = match ($style) {
            'Budget' => ['Transportation' => 0.28, 'Accommodation' => 0.28, 'Food' => 0.20, 'Activities' => 0.14, 'Shopping' => 0.05, 'Other' => 0.05],
            'Luxury' => ['Transportation' => 0.22, 'Accommodation' => 0.40, 'Food' => 0.16, 'Activities' => 0.12, 'Shopping' => 0.06, 'Other' => 0.04],
            default => ['Transportation' => 0.25, 'Accommodation' => 0.32, 'Food' => 0.18, 'Activities' => 0.14, 'Shopping' => 0.06, 'Other' => 0.05],
        };

        $allocation = [];
        foreach ($weights as $cat => $pct) {
            $allocation[$cat] = round($totalBudget * $pct, 2);
        }

        // Sum itinerary activity estimates
        $activitiesEstimated = 0.0;
        foreach ($days as $day) {
            foreach ($day['items'] as $item) {
                $activitiesEstimated += (float) ($item['estimated_cost'] ?? 0);
            }
        }

        // Indicative stay & transit estimates based on allocation
        $estimatedExpenses = [
            ['title' => 'Estimated Intercity & Local Transit', 'category' => 'Transportation', 'amount' => $allocation['Transportation']],
            ['title' => 'Estimated Accommodation (' . $totalDays . ' days)', 'category' => 'Accommodation', 'amount' => $allocation['Accommodation']],
            ['title' => 'Estimated Dining & Local Food', 'category' => 'Food', 'amount' => $allocation['Food']],
            ['title' => 'Estimated Activities & Sightseeing', 'category' => 'Activities', 'amount' => round($activitiesEstimated, 2)],
        ];

        $totalEstimated = array_sum(array_column($estimatedExpenses, 'amount'));
        $overrun = $totalEstimated > $totalBudget;
        $warnings = [];

        if ($overrun) {
            $diff = round($totalEstimated - $totalBudget, 2);
            $warnings[] = sprintf(
                'Indicative activity & stay estimates exceed your target budget by %s. Consider switching to Budget style, trimming paid excursions, or increasing your target.',
                format_currency($diff, $currency)
            );
        }

        return [
            'total_budget' => $totalBudget,
            'per_person_budget' => $perPerson,
            'currency' => $currency,
            'allocation' => $allocation,
            'estimated_expenses' => $estimatedExpenses,
            'total_estimated' => round($totalEstimated, 2),
            'is_over_budget' => $overrun,
            'warnings' => $warnings,
        ];
    }
}
