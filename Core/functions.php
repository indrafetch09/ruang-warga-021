<?php

use Core\Response;

function dd($value)
{
    echo "<pre>";
    var_dump($value);
    echo "</pre>";
    die();
}

function urlIs($value)
{
    return (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/') === $value;
}

function abort($code = 404)
{
    http_response_code($code);

    $view = base_path("views/{$code}.php");
    if (file_exists($view)) {
        require $view;
    } else {
        echo "<h1>Error {$code}</h1>";
    }

    die();
}

function authorize($condition, $status = Response::FORBIDDEN)
{
    if (!$condition) {
        abort($status);
    }

    return true;
}

function base_path($path = '')
{
    return BASE_PATH . $path;
}

function view($path, $attributes = [])
{
    if (!isset($attributes['user']) && \Core\Authenticator::check()) {
        $attributes['user'] = \App\Models\User::current();
    }
    extract($attributes);

    $fullPath = base_path('views/' . $path);
    if (!file_exists($fullPath)) {
        if (file_exists(base_path('views/user/' . $path))) {
            $fullPath = base_path('views/user/' . $path);
        } elseif (file_exists(base_path('views/admin/' . $path))) {
            $fullPath = base_path('views/admin/' . $path);
        }
    }

    require $fullPath;
}

function redirect($path)
{
    header("Location: {$path}");
    exit();
}

function old($key, $default = '')
{
    $old = \Core\Session::get('old');

    return is_array($old) ? ($old[$key] ?? $default) : $default;
}

/** Alias ke Csrf::field() supaya hanya ada SATU nama field (_csrf_token). */
function csrf_field()
{
    return \Core\Csrf::field();
}

function env($key, $default = null)
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    switch (strtolower($value)) {
        case 'true':
        case '(true)':
            return true;
        case 'false':
        case '(false)':
            return false;
        case 'empty':
        case '(empty)':
            return '';
        case 'null':
        case '(null)':
            return null;
    }

    return $value;
}

// ----------------------------------------------------------------------
// Helper tampilan & keamanan
// ----------------------------------------------------------------------

/** Escape HTML (aman juga untuk atribut). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ambil nilai dari array ATAU object/Model dengan satu gaya. */
function val($item, string $key, $default = '')
{
    if (is_array($item) || $item instanceof \ArrayAccess) {
        return $item[$key] ?? $default;
    }
    if (is_object($item)) {
        return $item->$key ?? $default;
    }

    return $default;
}

function tanggal_indo($date, bool $withDay = false): string
{
    $ts = $date ? strtotime((string) $date) : false;
    if (!$ts) {
        return '-';
    }

    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    $s = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

    return $withDay ? $hari[(int) date('w', $ts)] . ', ' . $s : $s;
}

/** Hanya http/https yang lolos. Selain itu dikembalikan string kosong. */
function safe_url($url): string
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

    return in_array($scheme, ['http', 'https'], true) ? $url : '';
}

/** URL "kembali" yang aman: hanya path internal dari Referer, selain itu fallback. */
function safe_back(string $fallback = '/'): string
{
    $ref  = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url($ref, PHP_URL_HOST);
    $mine = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);

    if ($host && $mine && strcasecmp($host, $mine) === 0) {
        $path  = parse_url($ref, PHP_URL_PATH) ?: '/';
        $query = parse_url($ref, PHP_URL_QUERY);

        return $path . ($query ? '?' . $query : '');
    }

    return $fallback;
}

/** 3174123456781234 -> 3174••••••••1234 */
function mask_nik($nik): string
{
    $nik = (string) $nik;
    if (strlen($nik) < 9) {
        return $nik === '' ? '-' : str_repeat('•', strlen($nik));
    }

    return substr($nik, 0, 4) . str_repeat('•', strlen($nik) - 8) . substr($nik, -4);
}
