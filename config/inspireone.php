<?php

return [

    /*
    | InspireONE platform configuration. Secrets must only come from the environment.
    */

    'admin' => [
        'name' => env('INSPIREONE_ADMIN_NAME', 'Super Admin'),
        'email' => env('INSPIREONE_ADMIN_EMAIL'),
        'password' => env('INSPIREONE_ADMIN_PASSWORD'),
    ],

    // Staff are signed out after this many minutes without activity.
    'idle_minutes' => max(1, (int) env('IDLE_LOGOUT_MINUTES', 5)),

    'notify_email' => env('INSPIREONE_NOTIFY_EMAIL'),

    'seed_demo_data' => (bool) env('SEED_DEMO_DATA', false),

    'references' => [
        'inquiry' => 'MI-LD',
        'partner' => 'MI-PTN',
        'event' => 'MI-EVT',
        'padding' => 5,
    ],

    'uploads' => [
        // Private disk – files are never directly web accessible.
        'disk' => 'local',
        'max_kb' => 10240,
        'mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp'],
        // Partner applications: per document type file count, and the total size of one submission.
        'partner_max_files' => 5,
        'partner_max_total_kb' => 25600,
    ],

    'bcl' => [
        'base_url' => env('BCL_BASE_URL', 'https://main.bcl.my'),
        // Hosts accepted for external BCL links (validated on save).
        'allowed_hosts' => ['bcl.my', 'main.bcl.my', 'www.bcl.my'],
    ],

    'policy_version' => '2026-12',
];
