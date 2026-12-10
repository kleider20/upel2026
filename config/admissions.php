<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ventana de preinscripción
    |--------------------------------------------------------------------------
    |
    | Fechas oficiales del proceso de admisión 2027 en hora de Venezuela
    | (GMT-4). Se usan tanto en la landing como en el formulario público.
    |
    */

    'opens_at' => env('ADMISSIONS_OPENS_AT', '2026-11-02T08:00:00-04:00'),

    'enrollment_opens_at' => env('ADMISSIONS_ENROLLMENT_OPENS_AT', '2027-01-12T08:00:00-04:00'),

    'closes_at' => env('ADMISSIONS_CLOSES_AT', '2027-01-12T23:59:59-04:00'),

    'graduation_at' => env('ADMISSIONS_GRADUATION_AT', '2026-12-12T09:00:00-04:00'),

    /*
    |--------------------------------------------------------------------------
    | Período académico de la convocatoria
    |--------------------------------------------------------------------------
    */

    'period_year' => (int) env('ADMISSIONS_PERIOD_YEAR', 2027),

    /*
    |--------------------------------------------------------------------------
    | Documentos del expediente
    |--------------------------------------------------------------------------
    */

    'documents' => [
        'disk' => env('ADMISSIONS_DOCUMENTS_DISK', 'local'),
        'max_kb' => (int) env('ADMISSIONS_DOCUMENTS_MAX_KB', 51200),
        // EN: Physical institutional admission root. | ES: Raíz física institucional de admisiones.
        'path' => env('ADMISSIONS_DOCUMENTS_PATH', 'admisiones/sede'),
        // EN: Physical institutional student-record root. | ES: Raíz física institucional de expedientes estudiantiles.
        'students_path' => env('STUDENTS_DOCUMENTS_PATH', 'estudiantes/sede'),
        // EN: Legacy roots still recognized for existing files. | ES: Raíces legadas aún reconocidas para archivos existentes.
        'legacy_roots' => ['admissions', 'documentos/admissions'],
        // Días en papelera antes de purga automática.
        'trash_retention_days' => (int) env('ADMISSIONS_TRASH_RETENTION_DAYS', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | Enlaces de seguimiento
    |--------------------------------------------------------------------------
    */

    'tracking_days' => (int) env('ADMISSIONS_TRACKING_DAYS', 60),

];
