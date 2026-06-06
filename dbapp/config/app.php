<?php
return [
    'backup_dir' => 'D:\\backup\\dbapp',
    'refresh_ms' => 300000,
    'dev_admin' => [
        'username' => 'root',
        'password' => 'mnnk33dd0',
    ],
    'databases' => [
        'dev' => [
            'label' => 'DEV (Local)',
            'host' => 'localhost',
            'port' => 3306,
            'dbname' => 'dev_maissaudedb',
            'username' => 'dbamais',
            'password' => 'dbamais1000',
        ],
        'prd' => [
            'label' => 'PRD (Nuvem)',
            'host' => '187.103.206.231',
            'port' => 3306,
            'dbname' => 'dev_maissaudedb',
            'username' => 'dbamais',
            'password' => 'dbamais1000',
        ],
    ],
];
