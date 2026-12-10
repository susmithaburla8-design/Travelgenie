<?php
/**
 * Logout Endpoint
 */

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    log_activity((int) $user['user_id'], 'user_logout', 'user', (int) $user['user_id'], 'Signed out of TravelGenie');
}

logout_user();
session_start();
set_flash('info', 'You have been signed out safely.');
redirect(base_url('login.php'));
