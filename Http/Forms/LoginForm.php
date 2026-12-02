<?php

namespace Http\Forms;

use Core\App;
use Core\Database;
use Core\ValidationException;
use Core\Validator;

class LoginForm
{
    protected $errors = [];

    private const MAX_PER_IP   = 10;  // percobaan gagal / 5 menit / IP
    private const MAX_PER_USER = 5;   // percobaan gagal / 5 menit / username

    public function __construct(public array $attributes)
    {
        $this->checkRateLimit();

        if (!Validator::string($attributes['identity'] ?? '', 1, 255)) {
            $this->errors['identity'] = 'Silakan masukkan Username yang valid.';
        }

        if (!Validator::string($attributes['password'] ?? '', 1, 255)) {
            $this->errors['password'] = 'Kata sandi tidak boleh kosong.';
        }
    }

    public static function validate(array $attributes): static
    {
        $instance = new static($attributes);

        if ($instance->hasErrors()) {
            $instance->throw();
        }

        return $instance;
    }

    public function hasErrors(): bool { return count($this->errors) > 0; }
    public function errors(): array   { return $this->errors; }

    public function error(string $field, string $message): static
    {
        $this->errors[$field] = $message;

        return $this;
    }

    public function throw(): void
    {
        // JANGAN pernah menyimpan password ke flash/session
        $old = $this->attributes;
        unset($old['password']);

        ValidationException::throw($this->errors(), $old);
    }

    // ------------------------------------------------------------------
    // Throttle berbasis DB (tidak bisa di-reset dengan membuang cookie)
    // Tabel: lihat database/migrations.sql (login_attempts)
    // ------------------------------------------------------------------
    protected function checkRateLimit(): void
    {
        try {
            $db   = App::resolve(Database::class);
            $ip   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $user = mb_strtolower(trim((string) ($this->attributes['identity'] ?? '')));

            $row = $db->query(
                "SELECT COALESCE(SUM(ip = :ip), 0) AS by_ip, COALESCE(SUM(username = :u), 0) AS by_user
                 FROM login_attempts
                 WHERE attempted_at > (NOW() - INTERVAL 5 MINUTE)",
                ['ip' => $ip, 'u' => $user]
            )->find();
        } catch (\PDOException $e) {
            error_log('login_attempts tidak tersedia: ' . $e->getMessage());
            return;
        }

        if ((int) $row['by_ip'] >= self::MAX_PER_IP || (int) $row['by_user'] >= self::MAX_PER_USER) {
            $this->error('identity', 'Terlalu banyak percobaan login gagal. Silakan tunggu beberapa menit.');
            $this->throw();
        }
    }

    public static function recordFailedAttempt(string $identity = ''): void
    {
        try {
            $db = App::resolve(Database::class);
            $db->query(
                'INSERT INTO login_attempts (ip, username) VALUES (:ip, :u)',
                ['ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 'u' => mb_strtolower(trim($identity))]
            );
            $db->query('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        } catch (\PDOException $e) {
            error_log('login_attempts: ' . $e->getMessage());
        }
    }

    public static function clearRateLimit(string $identity = ''): void
    {
        try {
            App::resolve(Database::class)->query(
                'DELETE FROM login_attempts WHERE ip = :ip OR username = :u',
                ['ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 'u' => mb_strtolower(trim($identity))]
            );
        } catch (\PDOException $e) {
            error_log('login_attempts: ' . $e->getMessage());
        }
    }
}
