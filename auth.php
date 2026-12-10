<?php
/**
 * TravelGenie Authentication & Role-Based Access Control (RBAC)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    if (!empty($_SESSION['user_id'])) {
        try {
            $stmt = db()->prepare(
                'SELECT user_id, name, email, phone, role, status, profile_image, preferred_currency, preferred_travel_style, travel_interests, created_at
                 FROM users WHERE user_id = ? LIMIT 1'
            );
            $stmt->execute([(int) $_SESSION['user_id']]);
            $user = $stmt->fetch();
            if ($user && $user['status'] === 'active') {
                $cached = $user;
                return $cached;
            }
            unset($_SESSION['user_id']);
        } catch (Throwable $e) {
            $cached = null;
            return null;
        }
    }

    // Attempt Remember-Me cookie restoration
    if (!empty($_COOKIE['tg_remember'])) {
        $parts = explode(':', (string) $_COOKIE['tg_remember'], 2);
        if (count($parts) === 2 && ctype_digit($parts[0]) && $parts[1] !== '') {
            try {
                $stmt = db()->prepare(
                    'SELECT user_id, name, email, phone, role, status, profile_image, preferred_currency, preferred_travel_style, travel_interests, remember_token_hash, remember_expires_at, created_at
                     FROM users WHERE user_id = ? LIMIT 1'
                );
                $stmt->execute([(int) $parts[0]]);
                $user = $stmt->fetch();
                if (
                    $user &&
                    $user['status'] === 'active' &&
                    !empty($user['remember_token_hash']) &&
                    !empty($user['remember_expires_at']) &&
                    strtotime($user['remember_expires_at']) > time() &&
                    hash_equals($user['remember_token_hash'], hash('sha256', $parts[1]))
                ) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['user_id'];
                    unset($user['remember_token_hash'], $user['remember_expires_at']);
                    $cached = $user;
                    return $cached;
                }
            } catch (Throwable $e) {
                // Ignore invalid cookie
            }
        }
    }

    $cached = null;
    return null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && ($u['role'] ?? 'user') === 'admin';
}

function login_user(array $user, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['user_role'] = $user['role'] ?? 'user';

    if ($remember) {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expires = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30);
        try {
            $stmt = db()->prepare('UPDATE users SET remember_token_hash = ?, remember_expires_at = ? WHERE user_id = ?');
            $stmt->execute([$tokenHash, $expires, (int) $user['user_id']]);
            setcookie('tg_remember', (int) $user['user_id'] . ':' . $rawToken, [
                'expires' => time() + 60 * 60 * 24 * 30,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } catch (Throwable $e) {
            // Proceed with session login even if cookie update fails
        }
    }
}

function logout_user(): void
{
    if (!empty($_SESSION['user_id'])) {
        try {
            $stmt = db()->prepare('UPDATE users SET remember_token_hash = NULL, remember_expires_at = NULL WHERE user_id = ?');
            $stmt->execute([(int) $_SESSION['user_id']]);
        } catch (Throwable $e) {
        }
    }
    setcookie('tg_remember', '', ['expires' => time() - 3600, 'path' => '/']);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (is_api_request()) {
            json_response(['ok' => false, 'error' => 'Authentication required.'], 401);
        }
        set_flash('warning', 'Please sign in to access your TravelGenie workspace.');
        redirect(base_url('login.php'));
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (($user['role'] ?? 'user') !== 'admin') {
        if (is_api_request()) {
            json_response(['ok' => false, 'error' => 'Administrator privileges required.'], 403);
        }
        set_flash('danger', 'Access denied. Administrator permissions are required.');
        redirect(base_url('dashboard/index.php'));
    }
    return $user;
}

/**
 * Verifies if a user owns a trip or is an authorised group member.
 * Returns the trip row with 'user_access_role' ('owner'|'organiser'|'member') or null if unauthorised.
 */
function authorize_trip_access(int $tripId, int $userId, bool $requireOrganiser = false): ?array
{
    $stmt = db()->prepare(
        'SELECT t.*, gm.role AS group_role
         FROM trips t
         LEFT JOIN group_members gm ON gm.trip_id = t.trip_id AND gm.user_id = ?
         WHERE t.trip_id = ?
         LIMIT 1'
    );
    $stmt->execute([$userId, $tripId]);
    $trip = $stmt->fetch();
    if (!$trip) {
        return null;
    }

    $isOwner = ((int) $trip['user_id'] === $userId);
    $groupRole = $trip['group_role'] ?? null;

    if (!$isOwner && $groupRole === null) {
        return null;
    }
    if ($requireOrganiser && !$isOwner && $groupRole !== 'organiser') {
        return null;
    }

    $trip['user_access_role'] = $isOwner ? 'owner' : $groupRole;
    return $trip;
}
