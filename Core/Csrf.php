<?php

namespace Core;

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES) . '">';
    }

    /**
     * Menerima mixed: kalau penyerang mengirim _csrf_token[]=x, nilainya array
     * dan versi ber-type ?string akan melempar TypeError (500) alih-alih menolak dengan wajar.
     */
    public static function verify(mixed $token): bool
    {
        if (!is_string($token) || $token === '' || empty($_SESSION['_csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['_csrf_token'], $token);
    }
}
