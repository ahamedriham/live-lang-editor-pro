
<?php

return [
    // Default search roots. 'Modules' is expanded to */Resources/lang automatically.
    'paths' => [
        resource_path('lang'),
        base_path('Modules'),
    ],

    // Allowed file types
    'extensions' => ['php','json'],

    // Gate ability name
    'ability' => 'manage-translations',

    // Audit table + toggle
    'audit' => [
        'enabled' => true,
        'table' => 'translation_audit',
    ],

    // Export options
    'export' => [
        'max_files' => 10000,
        'tmp_dir' => sys_get_temp_dir(),
    ],

    // Optional: Multi-tenant (set your own resolver if needed)
    'tenant' => [
        'enabled' => env('LANG_EDITOR_TENANT', false),
        'resolver' => null, // class@method
        'base_path_pattern' => storage_path('tenants/:id/lang'),
        'fallback_to_app_lang' => true,
    ],
];
