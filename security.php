<?php
/**
 * TravelGenie Security, Session, URL, Formatting, and Utility Helpers
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

/**
 * Resolve project root URL dynamically (works in /TravelGenie subfolder or root vhost).
 */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $projectRootFs = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
        $docRootFs = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        if ($docRootFs !== '' && strpos($projectRootFs, $docRootFs) === 0) {
            $rel = substr($projectRootFs, strlen($docRootFs));
            $base = '/' . trim($rel, '/');
            if ($base === '/') {
                $base = '';
            }
        } else {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $base = rtrim($scriptDir, '/');
        }
    }
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base ?: '/') : ($base . '/' . $cleanPath);
}

/**
 * Escape output for HTML contexts (XSS prevention).
 */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or retrieve per-session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($submitted) || empty($_SESSION['_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $submitted);
}

function require_valid_csrf(): void
{
    if (!verify_csrf_token()) {
        if (is_api_request()) {
            json_response(['ok' => false, 'error' => 'Invalid or expired security token (CSRF). Please refresh and try again.'], 403);
        }
        set_flash('danger', 'Security token expired. Please submit the form again.');
        redirect($_SERVER['HTTP_REFERER'] ?? base_url('index.php'));
    }
}

function is_api_request(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return stripos($accept, 'application/json') !== false
        || strcasecmp($xhr, 'XMLHttpRequest') === 0
        || strpos($uri, '/api/') !== false;
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $flashes;
}

/**
 * Simple session-backed rate limiter for sensitive endpoints.
 */
function check_rate_limit(string $bucket, int $maxAttempts = 10, int $windowSeconds = 60): bool
{
    $now = time();
    $key = '_rl_' . $bucket;
    $attempts = $_SESSION[$key] ?? [];
    $attempts = array_values(array_filter($attempts, static fn($ts) => ($now - (int) $ts) < $windowSeconds));
    if (count($attempts) >= $maxAttempts) {
        $_SESSION[$key] = $attempts;
        return false;
    }
    $attempts[] = $now;
    $_SESSION[$key] = $attempts;
    return true;
}

/**
 * Supported currencies and indicative exchange rates relative to INR (for demo estimation only).
 */
function supported_currencies(): array
{
    return [
        'INR' => ['symbol' => '₹', 'label' => 'Indian Rupee (INR)', 'rate_from_inr' => 1.0],
        'USD' => ['symbol' => '$', 'label' => 'US Dollar (USD)', 'rate_from_inr' => 0.012],
        'EUR' => ['symbol' => '€', 'label' => 'Euro (EUR)', 'rate_from_inr' => 0.011],
        'GBP' => ['symbol' => '£', 'label' => 'British Pound (GBP)', 'rate_from_inr' => 0.0095],
        'JPY' => ['symbol' => '¥', 'label' => 'Japanese Yen (JPY)', 'rate_from_inr' => 1.82],
        'AED' => ['symbol' => 'AED ', 'label' => 'UAE Dirham (AED)', 'rate_from_inr' => 0.044],
    ];
}

function currency_symbol(string $currency = 'INR'): string
{
    $list = supported_currencies();
    return $list[strtoupper($currency)]['symbol'] ?? '₹';
}

function convert_from_inr(float $amountInr, string $targetCurrency = 'INR'): float
{
    $list = supported_currencies();
    $rate = $list[strtoupper($targetCurrency)]['rate_from_inr'] ?? 1.0;
    return round($amountInr * $rate, 2);
}

function format_currency(float $amount, string $currency = 'INR'): string
{
    $sym = currency_symbol($currency);
    $decimals = strtoupper($currency) === 'JPY' ? 0 : 0;
    return $sym . number_format($amount, $decimals);
}

function sanitize_text(?string $value, int $maxLength = 255): string
{
    $clean = trim((string) ($value ?? ''));
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean);
    if (mb_strlen($clean) > $maxLength) {
        $clean = mb_substr($clean, 0, $maxLength);
    }
    return $clean;
}

function log_activity(?int $userId, string $actionType, ?string $entityType = null, ?int $entityId = null, string $description = ''): void
{
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = db()->prepare(
            'INSERT INTO user_activity_logs (user_id, action_type, entity_type, entity_id, description, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $actionType, $entityType, $entityId, sanitize_text($description, 255), $ip]);
    } catch (Throwable $e) {
        // Non-blocking audit log
    }
}

function all_travel_interests(): array
{
    return [
        'Adventure',
        'Nature',
        'Beaches',
        'Historical places',
        'Culture',
        'Food',
        'Shopping',
        'Wildlife',
        'Spiritual tourism',
        'Photography',
        'Relaxation',
        'Nightlife',
    ];
}
