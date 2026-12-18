<?php
/**
 * Konfiguracija za Docker. Sve vrijednosti dolaze iz environment varijabli
 * (fajl .env pored docker-compose.yml). U ovom fajlu nema lozinki.
 */
return [
    'debug' => filter_var(env('DEBUG', false), FILTER_VALIDATE_BOOLEAN),

    'App' => [
        'fullBaseUrl' => env('APP_FULL_BASE_URL', false),
    ],

    'Security' => [
        'salt' => env('SECURITY_SALT'),
    ],

    'Company' => [
        'name' => env('COMPANY_NAME', 'Naziv firme'),
    ],

    'Datasources' => [
        'default' => [
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '3306'),
            'username' => env('DB_USER', 'it_inventory'),
            'password' => env('DB_PASS', ''),
            'database' => env('DB_NAME', 'it_inventory'),
            'url' => null,
        ],
    ],

    // Logovi idu na izlaz kontejnera: docker logs it-inventory
    'Log' => [
        'debug' => [
            'className' => 'Cake\\Log\\Engine\\ConsoleLog',
            'stream' => 'php://stderr',
            'levels' => ['notice', 'info', 'debug'],
        ],
        'error' => [
            'className' => 'Cake\\Log\\Engine\\ConsoleLog',
            'stream' => 'php://stderr',
            'levels' => ['warning', 'error', 'critical', 'alert', 'emergency'],
        ],
        'queries' => [
            'className' => 'Cake\\Log\\Engine\\ConsoleLog',
            'stream' => 'php://stderr',
            'scopes' => ['cake.database.queries'],
        ],
    ],

    'Session' => [
        'defaults' => 'php',
        'timeout' => 480,
        'cookie' => 'IT_INVENTORY',
        'ini' => [
            'session.cookie_httponly' => true,
        ],
    ],

];
