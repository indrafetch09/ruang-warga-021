<?php

namespace Core\Middleware;

use Core\Authenticator;
use Core\Csrf;
use Core\Session;

class VerifyCsrf
{
    public function handle()
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $fallback = Authenticator::check() ? '/dashboard' : '/login';

        // Upload melebihi post_max_size: PHP mengosongkan $_POST
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            Session::flash('error', 'Ukuran data/file yang dikirim melebihi batas server.');
            redirect(safe_back($fallback));
        }

        if (!Csrf::verify($_POST['_csrf_token'] ?? null)) {
            Session::flash('error', 'Sesi keamanan telah kadaluarsa. Silakan coba lagi.');
            redirect(safe_back($fallback));
        }
    }
}
