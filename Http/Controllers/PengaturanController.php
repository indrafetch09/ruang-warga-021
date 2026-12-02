<?php

namespace App\Controllers;

use App\Models\User;
use Core\App;
use Core\Database;
use Core\Session;

class PengaturanController
{
    private const MIN_PASSWORD = 8;
    private const MAX_PASSWORD = 72; // batas bcrypt

    private function db(): Database
    {
        return App::resolve(Database::class);
    }

    public function index()
    {
        $user = User::current();

        $userData = $this->db()->query(
            'SELECT id, username, role, rt_assigned, created_at FROM users WHERE id = :id LIMIT 1',
            ['id' => $user->id]
        )->find();

        $allUsers = [];
        if ($user->isAdmin()) {
            $allUsers = $this->db()->query(
                'SELECT id, username, role, rt_assigned, created_at FROM users ORDER BY role ASC, rt_assigned ASC, username ASC'
            )->get();
        }

        return view('admin/pengaturan.php', ['user' => $user, 'userData' => $userData, 'allUsers' => $allUsers]);
    }

    public function updateProfile()
    {
        $user     = User::current();
        $username = trim((string) ($_POST['username'] ?? ''));
        $errors   = [];

        // Pola ketat: username dipakai di banyak view, jangan boleh berisi karakter berbahaya
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errors['username'] = 'Username 3-50 karakter: huruf, angka, titik, garis bawah, atau strip.';
        } else {
            $dupe = $this->db()->query(
                'SELECT id FROM users WHERE username = :u AND id != :id LIMIT 1',
                ['u' => $username, 'id' => $user->id]
            )->find();
            if ($dupe) {
                $errors['username'] = 'Username sudah digunakan oleh akun lain.';
            }
        }

        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', ['username' => $username]);
            redirect('/admin/pengaturan');
        }

        $this->db()->query('UPDATE users SET username = :u WHERE id = :id', ['u' => $username, 'id' => $user->id]);
        $_SESSION['user']['username'] = $username;

        Session::flash('sukses', 'Profil akun berhasil diperbarui.');
        redirect('/admin/pengaturan');
    }

    private function passwordErrors(string $pw, string $field): array
    {
        if ($pw === '') {
            return [$field => 'Kata sandi baru wajib diisi.'];
        }
        if (strlen($pw) < self::MIN_PASSWORD) {
            return [$field => 'Kata sandi minimal ' . self::MIN_PASSWORD . ' karakter.'];
        }
        if (strlen($pw) > self::MAX_PASSWORD) {
            return [$field => 'Kata sandi maksimal ' . self::MAX_PASSWORD . ' karakter.'];
        }

        return [];
    }

    public function updatePassword()
    {
        $user    = User::current();
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $errors = [];
        if ($current === '') {
            $errors['current_password'] = 'Kata sandi saat ini wajib diisi.';
        }
        $errors += $this->passwordErrors($new, 'new_password');
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'Konfirmasi kata sandi baru tidak cocok.';
        }

        if (!$errors) {
            $row = $this->db()->query('SELECT password FROM users WHERE id = :id LIMIT 1', ['id' => $user->id])->find();
            if (!$row || !password_verify($current, $row['password'])) {
                $errors['current_password'] = 'Kata sandi saat ini yang Anda masukkan salah.';
            }
        }

        if ($errors) {
            Session::flash('errors', $errors);
            redirect('/admin/pengaturan#keamanan');
        }

        $this->db()->query(
            'UPDATE users SET password = :p WHERE id = :id',
            ['p' => password_hash($new, PASSWORD_BCRYPT), 'id' => $user->id]
        );

        session_regenerate_id(true);
        unset($_SESSION['_csrf_token']);

        Session::flash('sukses', 'Kata sandi berhasil diperbarui!');
        redirect('/admin/pengaturan#keamanan');
    }

    /** Route: ['auth','admin'] */
    public function resetUserPassword()
    {
        if (!User::current()->isAdmin()) {
            abort(403);
        }

        $targetId = (int) ($_POST['target_user_id'] ?? 0);
        $new      = (string) ($_POST['target_new_password'] ?? '');

        if ($targetId <= 0) {
            Session::flash('errors', ['Pengguna target tidak valid.']);
            redirect('/admin/pengaturan#kelola-akun');
        }

        if ($err = $this->passwordErrors($new, 'pw')) {
            Session::flash('errors', array_values($err));
            redirect('/admin/pengaturan#kelola-akun');
        }

        $target = $this->db()->query('SELECT id, username FROM users WHERE id = :id LIMIT 1', ['id' => $targetId])->find();
        if (!$target) {
            Session::flash('errors', ['Data pengguna tidak ditemukan.']);
            redirect('/admin/pengaturan#kelola-akun');
        }

        $this->db()->query(
            'UPDATE users SET password = :p WHERE id = :id',
            ['p' => password_hash($new, PASSWORD_BCRYPT), 'id' => $targetId]
        );

        Session::flash('sukses', "Kata sandi akun '{$target['username']}' berhasil direset.");
        redirect('/admin/pengaturan#kelola-akun');
    }
}
