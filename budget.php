<?php
/**
 * Budget & Expenses API Endpoint
 * Actions: update_budget, add_expense, update_expense, delete_expense
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
$userId = (int) $user['user_id'];
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

require_valid_csrf();
$payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = $payload['action'] ?? '';
$tripId = (int) ($payload['trip_id'] ?? 0);

// Members can add expenses on group trips if permitted; updating total budget requires organiser/owner
$requireOrg = in_array($action, ['update_budget'], true);
$trip = authorize_trip_access($tripId, $userId, $requireOrg);
if (!$trip) {
    json_response(['ok' => false, 'error' => 'Unauthorised or trip not found.'], 403);
}

// Ensure budget row exists
$bStmt = $pdo->prepare('SELECT * FROM budgets WHERE trip_id = ? LIMIT 1');
$bStmt->execute([$tripId]);
$budget = $bStmt->fetch();
if (!$budget) {
    $pdo->prepare('INSERT INTO budgets (trip_id, total, per_person_budget, currency) VALUES (?, 0, 0, "INR")')->execute([$tripId]);
    $bStmt->execute([$tripId]);
    $budget = $bStmt->fetch();
}
$budgetId = (int) $budget['budget_id'];

$allowedCategories = ['Transportation', 'Accommodation', 'Food', 'Activities', 'Shopping', 'Other'];

if ($action === 'update_budget') {
    $total = max(0, (float) ($payload['total'] ?? 0));
    $currency = strtoupper(sanitize_text($payload['currency'] ?? 'INR', 10));
    if (!array_key_exists($currency, supported_currencies())) {
        $currency = 'INR';
    }
    $travellers = max(1, (int) $trip['travellers_count']);
    $perPerson = round($total / $travellers, 2);

    $pdo->prepare('UPDATE budgets SET total = ?, per_person_budget = ?, currency = ? WHERE budget_id = ?')
        ->execute([$total, $perPerson, $currency, $budgetId]);
    log_activity($userId, 'budget_updated', 'trip', $tripId, 'Updated total trip budget to ' . $currency . ' ' . $total);
    json_response(['ok' => true]);
}

if ($action === 'add_expense') {
    $title = sanitize_text($payload['title'] ?? '', 160);
    $category = in_array($payload['category'] ?? '', $allowedCategories, true) ? $payload['category'] : 'Other';
    $amount = max(0, (float) ($payload['amount'] ?? 0));
    $type = ($payload['expense_type'] ?? 'actual') === 'estimated' ? 'estimated' : 'actual';
    $date = sanitize_text($payload['expense_date'] ?? '', 20) ?: date('Y-m-d');
    $notes = sanitize_text($payload['notes'] ?? '', 255);

    if ($title === '' || $amount <= 0) {
        json_response(['ok' => false, 'error' => 'Please enter an expense title and an amount greater than 0.'], 400);
    }

    $pdo->prepare(
        'INSERT INTO expenses (budget_id, user_id, title, category, amount, expense_type, expense_date, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$budgetId, $userId, $title, $category, $amount, $type, $date, $notes !== '' ? $notes : null]);

    log_activity($userId, 'expense_added', 'trip', $tripId, 'Recorded ' . $type . ' expense "' . $title . '"');
    json_response(['ok' => true, 'expense_id' => (int) $pdo->lastInsertId()]);
}

if ($action === 'update_expense') {
    $expenseId = (int) ($payload['expense_id'] ?? 0);
    $title = sanitize_text($payload['title'] ?? '', 160);
    $category = in_array($payload['category'] ?? '', $allowedCategories, true) ? $payload['category'] : 'Other';
    $amount = max(0, (float) ($payload['amount'] ?? 0));
    $type = ($payload['expense_type'] ?? 'actual') === 'estimated' ? 'estimated' : 'actual';
    $date = sanitize_text($payload['expense_date'] ?? '', 20) ?: date('Y-m-d');
    $notes = sanitize_text($payload['notes'] ?? '', 255);

    if ($title === '' || $amount <= 0) {
        json_response(['ok' => false, 'error' => 'Valid title and amount required.'], 400);
    }

    $pdo->prepare(
        'UPDATE expenses SET title = ?, category = ?, amount = ?, expense_type = ?, expense_date = ?, notes = ?
         WHERE expense_id = ? AND budget_id = ?'
    )->execute([$title, $category, $amount, $type, $date, $notes !== '' ? $notes : null, $expenseId, $budgetId]);

    json_response(['ok' => true]);
}

if ($action === 'delete_expense') {
    $expenseId = (int) ($payload['expense_id'] ?? 0);
    $pdo->prepare('DELETE FROM expenses WHERE expense_id = ? AND budget_id = ?')->execute([$expenseId, $budgetId]);
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Unsupported budget action.'], 400);
