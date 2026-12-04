<?php

return [

    /*
    | Feature flag. When false the module is invisible: routes answer 404,
    | ExamsController@store skips every radiology step and no job is queued.
    */
    'enabled' => (bool) env('RADIOLOGY_AI_ENABLED', false),

    /*
    | AI client driver: "http" talks to the internal FastAPI service via Guzzle,
    | "mock" returns a fixed simulated result (development only).
    */
    'driver' => env('RADIOLOGY_AI_DRIVER', 'http'),

    'service_url' => env('RADIOLOGY_AI_SERVICE_URL', 'http://127.0.0.1:8500'),
    'service_secret' => env('RADIOLOGY_AI_SERVICE_SECRET', ''),
    'timeout' => (int) env('RADIOLOGY_AI_TIMEOUT', 60),
    'connect_timeout' => (int) env('RADIOLOGY_AI_CONNECT_TIMEOUT', 5),

    /*
    | Images larger than this, or with another MIME type, are marked "omitido".
    */
    'max_file_size_kb' => (int) env('RADIOLOGY_MAX_FILE_SIZE_KB', 20480),
    'accepted_mimes' => ['image/jpeg', 'image/png'],

    /*
    | Private disk for module artifacts (heatmaps). Exam images keep living
    | where ExamsController stores them ("source_disk") and are only read.
    */
    'disk' => 'radiology',
    'source_disk' => 'public',

    /*
    | tipo_examen has no X-ray type, so every image attached to an exam is
    | registered with this study type; the service's quality gate marks
    | non chest X-rays as "omitido".
    */
    'exam_images_study_type' => 'rx_torax',

    /*
    | Queue. Uses its own connection so analysis never runs inside the HTTP
    | request even if QUEUE_CONNECTION=sync. Worker:
    | php artisan queue:work radiology --queue=radiology --timeout=150
    */
    'queue_connection' => env('RADIOLOGY_QUEUE_CONNECTION', 'radiology'),
    'queue' => env('RADIOLOGY_JOB_QUEUE', 'radiology'),
    'job_tries' => 3,
    'job_timeout' => (int) env('RADIOLOGY_JOB_TIMEOUT', 120),
    'job_backoff' => [30, 120, 300],
];
