<?php

namespace App\Controllers;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('user')) {
            return redirect()->to('/dashboard');
        }
        return view('auth/login');
    }

    public function attempt()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        // Query builder memakai prepared/escaped query, aman dari SQL injection
        $user = db_connect()->table('users')
            ->where('username', $username)
            ->get()->getRowArray();

        if (! $user || ! $user['aktif'] || ! password_verify($password, $user['password'])) {
            return redirect()->to('/login')
                ->with('error', 'Username atau password salah.')
                ->with('username', $username);
        }

        // Ganti ID sesi setelah login (mencegah session fixation)
        session()->regenerate(true);
        session()->set('user', [
            'id'       => (int) $user['id'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ]);

        return redirect()->to('/dashboard');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}
