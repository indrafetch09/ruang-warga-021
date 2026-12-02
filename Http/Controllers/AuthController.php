<?php

namespace App\Controllers;

use Core\Authenticator;
use Core\Session;
use Http\Forms\LoginForm;

class AuthController
{
    public function showLogin()
    {
        return view('user/login.php');
    }

    /** CSRF sudah dicek global oleh Router. */
    public function login()
    {
        $identity = trim((string) ($_POST['identity'] ?? $_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $form = LoginForm::validate([
            'identity' => $identity,
            'password' => $password,
        ]);

        if (!(new Authenticator())->attempt($identity, $password)) {
            $form->error('identity', 'Username Pengurus atau kata sandi yang Anda masukkan salah.')->throw();
        }

        Session::flash('sukses', 'Selamat datang kembali di Portal Ruang Warga 021!');
        redirect('/dashboard');
    }

    public function logout()
    {
        (new Authenticator())->logout();
        redirect('/login');
    }
}
