<?php

return [
    'demo' => env('SWACAM_DEMO', false),
    'demo_password' => env('SWACAM_DEMO_PASSWORD'),
    'ai_mode' => env('SWACAM_AI_MODE', 'live'),
    'ai_model' => env('SWACAM_AI_MODEL', 'gemini-2.5-flash'),
    'anomaly_multiplier' => 2,
    'anomaly_increase' => 10,
    'photo_retention_days' => 30,
];
