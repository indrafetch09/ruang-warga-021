<?php

namespace Core;

use Http\Forms\LoginForm;

class Authenticator
{
    public const ROLES_RW = ['admin', 'pengurus_rw'];
    public const ROLES_RT = ['pengurus_rt'];

    public function attempt(string $identity, string $password): bool
    {
        $db = App::resolve(Database::class);

        $user = $db->query(
            'SELECT * FROM `users` WHERE username = :identity LIMIT 1',
            ['identity' => $identity]
        )->find();

        if ($user) {
            if (isset($user['is_active']) && (int) $user['is_active'] === 0) {
                LoginForm::recordFailedAttempt($identity);
                return false;
            }

            if (password_verify($password, $user['password'])) {
                $this->login($user);
                LoginForm::clearRateLimit($identity);
                return true;
            }
        }

        // Username tidak ada: tetap jalankan password_verify supaya waktu respon sama
        // (mencegah penebakan username lewat selisih waktu)
        if (!$user) {
            static $dummy = null;
            $dummy ??= password_hash('dummy-password', PASSWORD_BCRYPT);
            password_verify($password, $dummy);
        }

        LoginForm::recordFailedAttempt($identity);

        return false;
    }

    public function login(array $user): void
    {
        // Regenerate dulu, baru isi sesi (anti session fixation)
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        unset($_SESSION['_csrf_token']); // token CSRF baru setelah login

        $_SESSION['user'] = [
            'id'            => $user['id'] ?? null,
            'username'      => $user['username'] ?? '',
            'name'          => $user['name'] ?? $user['username'] ?? 'Pengurus RW',
            'role'          => $user['role'] ?? 'pengurus_rt',
            'rt_assigned'   => $user['rt_assigned'] ?? null,
            'is_active'     => (int) ($user['is_active'] ?? 1),
            'logged_at'     => time(),
            'last_activity' => time(),
        ];
    }

    public function logout(): void
    {
        Session::destroy();
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user']['id']) || !empty($_SESSION['user']['username']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isRw(): bool
    {
        return in_array(self::role(), self::ROLES_RW, true);
    }

    public static function isRt(): bool
    {
        return in_array(self::role(), self::ROLES_RT, true);
    }
}
