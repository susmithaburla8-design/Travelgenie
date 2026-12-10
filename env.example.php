<?php
/**
 * TravelGenie Environment Configuration Template
 * Copy to config/env.php and update values for your local XAMPP or production server.
 * NEVER commit config/env.php with live secrets to version control.
 */

return [
    'APP_NAME' => 'TravelGenie',
    'APP_TAGLINE' => 'Your Journey. Our Intelligence.',
    'APP_ENV' => 'local',
    'APP_DEBUG' => false,

    // MySQL Database Settings (Default XAMPP credentials: root / empty password)
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'travelgenie',
    'DB_USER' => 'root',
    'DB_PASS' => '',

    // Optional AI API Configuration (Keep empty for clearly labelled Rule-Based Demonstration Mode)
    'AI_PROVIDER' => '',          // e.g. 'openai' or 'gemini'
    'AI_API_KEY' => '',
    'AI_API_ENDPOINT' => '',
    'AI_MODEL' => '',

    // Optional Maps API Configuration (Keep empty for OpenStreetMap/Leaflet & Non-Live Coordinate Demo)
    'MAPS_API_KEY' => '',

    // Optional Mail / Password Reset Configuration
    'MAIL_ENABLED' => false,
    'MAIL_FROM' => 'no-reply@travelgenie.local',
];
