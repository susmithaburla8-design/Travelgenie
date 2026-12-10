<?php
/**
 * TravelGenie Server Environment Configuration
 * Loaded exclusively on the server side. Never expose API keys to frontend JavaScript.
 */

return [
    'APP_NAME' => 'TravelGenie',
    'APP_TAGLINE' => 'Your Journey. Our Intelligence.',
    'APP_ENV' => 'local',
    'APP_DEBUG' => false,

    // Default XAMPP MySQL configuration
    'DB_HOST' => getenv('TG_DB_HOST') ?: '127.0.0.1',
    'DB_PORT' => getenv('TG_DB_PORT') ?: '3306',
    'DB_NAME' => getenv('TG_DB_NAME') ?: 'travelgenie',
    'DB_USER' => getenv('TG_DB_USER') ?: 'root',
    'DB_PASS' => getenv('TG_DB_PASS') !== false ? getenv('TG_DB_PASS') : '',

    // Optional External AI API (leave empty to use Rule-Based Demonstration Mode)
    'AI_PROVIDER' => getenv('TG_AI_PROVIDER') ?: '',
    'AI_API_KEY' => getenv('TG_AI_API_KEY') ?: '',
    'AI_API_ENDPOINT' => getenv('TG_AI_ENDPOINT') ?: '',
    'AI_MODEL' => getenv('TG_AI_MODEL') ?: '',

    // Optional Commercial Maps API key
    'MAPS_API_KEY' => getenv('TG_MAPS_API_KEY') ?: '',

    // Password reset email delivery flag (when false, reset flow shows safe local setup guidance)
    'MAIL_ENABLED' => false,
    'MAIL_FROM' => 'no-reply@travelgenie.local',
];
