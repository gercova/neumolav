<?php

return [
    'enabled' => env('RADIOLOGY_AI_ENABLED', false),
    'service_url' => env('RADIOLOGY_AI_SERVICE_URL', 'http://127.0.0.1:8500'),
    'service_secret' => env('RADIOLOGY_AI_SERVICE_SECRET', ''),
    'timeout' => (int) env('RADIOLOGY_AI_TIMEOUT', 30),
    'connect_timeout' => (int) env('RADIOLOGY_AI_CONNECT_TIMEOUT', 5),
    'max_file_size_kb' => (int) env('RADIOLOGY_MAX_FILE_SIZE_KB', 20480),
    'accepted_mimes' => ['image/jpeg', 'image/png', 'image/tiff'],
    'ai_enabled_study_types' => ['rx_torax'],
    'job_queue' => env('RADIOLOGY_JOB_QUEUE', 'radiology'),
    'job_tries' => (int) env('RADIOLOGY_JOB_TRIES', 3),
    'job_timeout' => (int) env('RADIOLOGY_JOB_TIMEOUT', 120),
    'job_backoff' => [60, 120, 300],
    'driver' => env('RADIOLOGY_AI_DRIVER', 'mock'),
];
