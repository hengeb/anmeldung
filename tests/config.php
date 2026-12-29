<?php

return [
    'app_key' => 'test-key-0123456789-0123456789-0123456789',
    'setup_token' => 'setup-secret-0123456789',
    'cron_token' => 'cron-secret',
    'base_url' => 'https://test.example',
    'database' => [
        'host' => 'db',
        // Parallel runs need separate databases: TEST_DB=anmeldung_test_xyz composer test:db
        'name' => getenv('TEST_DB') ?: 'anmeldung_test',
        'password' => 'anmeldung',
    ],
];
