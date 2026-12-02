<?php

use Core\App;
use Core\Container;
use Core\Database;

// Zona waktu aplikasi. Tanpa ini PHP memakai UTC: date('Y-m-d') bisa menunjukkan
// "besok" setelah jam 17.00 WIB, dan umur/tanggal default jadi meleset.
date_default_timezone_set('Asia/Jakarta');

// .env. createImmutable tidak memakai putenv() (tidak thread-safe di Apache Windows/XAMPP);
// env() di functions.php membaca $_ENV / $_SERVER sehingga tetap berfungsi.
if (file_exists(base_path('.env'))) {
    Dotenv\Dotenv::createImmutable(base_path())->safeLoad();
}

if (env('APP_DEBUG', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// Hentikan aplikasi di production bila masih memakai kunci bawaan yang sudah publik
if (env('APP_ENV') === 'production' && env('APP_KEY') === 'SistemInformasiRW21-RahasiaSuper') {
    throw new RuntimeException('APP_KEY masih memakai nilai bawaan. Buat kunci baru sebelum production.');
}

$container = new Container();

// singleton: satu koneksi PDO per request (sebelumnya setiap resolve membuka koneksi baru)
$container->singleton('Core\Database', function () {
    $config   = require base_path('config.php');
    $dbConfig = $config['database'];

    $username = $dbConfig['user'];
    $password = $dbConfig['password'];
    unset($dbConfig['user'], $dbConfig['password']);

    $db = new Database($dbConfig, $username, $password);

    // Samakan zona waktu MySQL dengan PHP supaya NOW()/CURDATE() konsisten dengan date()
    if (($dbConfig['driver'] ?? 'mysql') !== 'sqlite') {
        $db->connection->exec("SET time_zone = '+07:00'");
    }

    return $db;
});

App::setContainer($container);
