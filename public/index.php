<?php

use Core\Session;
use Core\ValidationException;

const BASE_PATH = __DIR__ . '/../';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', $isHttps ? 1 : 0);

session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

require BASE_PATH . 'vendor/autoload.php';
require BASE_PATH . 'Core/functions.php';
require BASE_PATH . 'bootstrap.php';
require BASE_PATH . 'routes.php'; // routes.php membuat $router

// Normalisasi URI: buang query string & trailing slash
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$uri = $uri === '/' ? '/' : rtrim($uri, '/');

// Method spoofing hanya untuk POST dan hanya nilai yang dikenal
$method = strtoupper($_SERVER['REQUEST_METHOD']);
if ($method === 'POST' && isset($_POST['_method'])) {
    $override = strtoupper((string) $_POST['_method']);
    if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
        $method = $override;
    }
}

try {
    $router->route($uri, $method);
} catch (ValidationException $exception) {
    Session::flash('errors', $exception->errors);
    Session::flash('old', $exception->old);

    redirect(safe_back('/login'));
} catch (\Throwable $e) {
    error_log((string) $e);
    http_response_code(500);

    $page = base_path('views/500.php');
    if (file_exists($page)) {
        require $page;
    } else {
        echo '<h1>Terjadi kesalahan pada server.</h1>';
        if (env('APP_DEBUG', false)) {
            echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
        }
    }
    exit;
}

Session::unflash();
