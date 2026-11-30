<?php

namespace App\Controllers;

class Auth extends BaseController
{
    public function loginForm()
    {
        if ((int) session('admin_id') > 0) {
            return redirect()->to('/admin');
        }
        return view('admin/login', ['title' => 'Masuk Admin']);
    }

    public function login()
    {
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        // Batasi percobaan: maksimal 8 per menit per alamat IP
        try {
            $boleh = service('throttler')->check('login-' . md5($this->request->getIPAddress()), 8, 60);
        } catch (\Throwable $e) {
            $boleh = true;
        }
        if (! $boleh) {
            return redirect()->to('/admin/login')
                ->with('error', 'Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.');
        }

        $user = \Config\Database::connect()->table('users')
            ->where('email', $email)
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->get()->getRowArray();

        // password_verify tetap dijalankan walau akun tidak ada (waktu respons seragam)
        $hash = $user['password_hash'] ?? '$2y$10$KLzNbbn9AkE4ygV/KYJgx.y1VqpCAzGOKnmKZg8RgVwyjfFvAIIBa';
        $ok   = password_verify($password, $hash) && $user !== null;

        if (! $ok) {
            return redirect()->to('/admin/login')
                ->with('error', 'Email atau password salah.')
                ->with('email', $email);
        }

        session()->regenerate();
        session()->set(['admin_id' => (int) $user['id'], 'admin_name' => $user['name']]);

        return redirect()->to('/admin');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/admin/login');
    }
}
