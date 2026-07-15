<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => true, 'throw' => false],
        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],
        // File/Object storage for media attachments per SDD 4.1.2
        'attachments' => [
            'driver' => 'local',
            'root' => storage_path('app/public/attachments'),
            'url' => env('APP_URL').'/storage/attachments',
            'visibility' => 'public',
        ],
        'exports' => [
            'driver' => 'local',
            'root' => storage_path('app/public/exports'),
            'url' => env('APP_URL').'/storage/exports',
            'visibility' => 'public',
        ],
    ],
    'links' => [public_path('storage') => storage_path('app/public')],
];
