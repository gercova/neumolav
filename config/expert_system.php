<?php

return [

    /*
    | Feature flag for the clinical expert system (Fase 1+).
    | While false the application must behave exactly as before: no routes,
    | no hooks in ExamsController/AppointmentsController, no queued work.
    | Fase 0 only adds tooling (synthetic data, characterization tests,
    | sx:checksum, baseline script) and does not read this flag.
    */
    'enabled' => (bool) env('EXPERT_SYSTEM_ENABLED', false),

    /*
    | Only database allowed to receive SyntheticClinicalSeeder.
    | The seeder refuses to run against any other database name.
    */
    'synthetic_database' => env('EXPERT_SYSTEM_SYNTHETIC_DB', 'neumotar_local'),

    /*
    | Clinical tables covered by `php artisan sx:checksum`.
    | Tables starting with "radiografia" are discovered at runtime.
    */
    'clinical_tables' => [
        'historias',
        'citas',
        'controles',
        'control_diagnostico',
        'control_medicacion',
        'examenes',
        'examen_diagnostico',
        'examen_medicacion',
        'imagenes',
        'historia_informe',
        'historia_riesgo',
        'informe_diagnostico',
    ],

    'clinical_table_prefixes' => ['radiografia'],
];
