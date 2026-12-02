<?php

// .env sudah dimuat di bootstrap.php. File ini hanya membaca nilainya.
return [
    'app' => [
        'name' => env('APP_NAME', 'Ruang Warga 021'),
        'env'  => env('APP_ENV', 'local'),
        // Tidak ada nilai bawaan: APP_KEY wajib diisi di .env
        'key'  => env('APP_KEY'),
    ],

    'database' => [
        'host'    => env('DB_HOST', '127.0.0.1'),
        'port'    => env('DB_PORT', '3306'),
        'dbname'  => env('DB_NAME', 'sisrw21'),
        'charset' => env('DB_CHARSET', 'utf8mb4'),
        'user'    => env('DB_USER', 'root'),
        'password' => env('DB_PASS', ''),
    ],
];
