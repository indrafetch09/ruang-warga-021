<?php

namespace App\Models;

use Core\Authenticator;
use Core\Model;

class User extends Model
{
    public static $table = 'users';
    protected static array $hidden = ['password'];

    /**
     * User yang sedang login. Tidak ada fallback: kalau belum login -> /login.
     * Role & RT sudah disegarkan dari DB oleh middleware Authenticated pada setiap request.
     */
    public static function current(): self
    {
        $data = Authenticator::user();

        if (!$data || empty($data['id'])) {
            redirect('/login');
        }

        return new self($data);
    }

    public function isAdmin(): bool
    {
        return ($this->role ?? '') === 'admin';
    }

    public function isRw(): bool
    {
        return in_array($this->role ?? '', Authenticator::ROLES_RW, true);
    }

    public function isRt(): bool
    {
        return in_array($this->role ?? '', Authenticator::ROLES_RT, true);
    }

    /** "01".."10" untuk pengurus RT, selain itu null */
    public function getRtAssigned(): ?string
    {
        $rt = $this->rt_assigned ?? null;

        return ($rt !== null && $rt !== '') ? sprintf('%02d', (int) $rt) : null;
    }

    /** Warga yang diinput oleh user ini */
    public function wargaDiinput()
    {
        return $this->hasMany(Warga::class, 'created_by');
    }
}
