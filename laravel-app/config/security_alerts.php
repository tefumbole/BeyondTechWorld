<?php

return [
    'enabled' => env('SECURITY_ALERTS_ENABLED', true),
    'live' => env('SECURITY_ALERTS_LIVE', false),
    'platform' => env('SECURITY_ALERT_PLATFORM', 'BeyondTechWorld'),
    'environment' => env('SECURITY_ALERT_ENVIRONMENT', env('APP_ENV', 'production')),
    'to' => env('SECURITY_ALERT_TO', ''),
    'token' => env('SECURITY_ALERT_WASENDER_TOKEN', ''),
    'url' => env('SECURITY_ALERT_WASENDER_URL', 'https://wasenderapi.com/api/send-message'),
    'fallback_mail' => env('SECURITY_ALERT_FALLBACK_MAIL', ''),
    'details_url' => env('SECURITY_ALERT_DETAILS_URL', env('APP_URL', 'https://beyondtechworld.com')),
    'pipeline_stale_seconds' => (int) env('SECURITY_ALERT_PIPELINE_STALE_SECONDS', 900),
];
