<?php

namespace App\Controllers;

/**
 * Login pembeli dengan Google (Google Identity Services, mode redirect).
 * Google mem-POST "credential" (ID token) ke /masuk/google; token diverifikasi ke Google.
 */
class BuyerAuth extends BaseController
{
    public function loginPage()
    {
        helper('url');
        if ((int) session('user_id') > 0) {
            return redirect()->to('/');
        }

        return view('auth/login', [
            'title'    => 'Masuk',
            'clientId' => trim((string) env('GOOGLE_CLIENT_ID', '')),
            'loginUri' => base_url('masuk/google'),
            'demo'     => ENVIRONMENT === 'development',
        ]);
    }

    public function google()
    {
        $cred       = (string) $this->request->getPost('credential');
        $csrfBody   = (string) $this->request->getPost('g_csrf_token');
        $csrfCookie = (string) ($_COOKIE['g_csrf_token'] ?? '');
        $clientId   = trim((string) env('GOOGLE_CLIENT_ID', ''));

        // Perlindungan CSRF bawaan Google (cookie harus sama dengan isi form)
        if ($csrfBody === '' || ! hash_equals($csrfCookie, $csrfBody)) {
            return $this->gagal('Permintaan login tidak valid. Coba lagi.');
        }
        if ($cred === '' || $clientId === '') {
            return $this->gagal('Login Google belum dikonfigurasi.');
        }

        // Verifikasi token ke Google
        try {
            $res = service('curlrequest')->get('https://oauth2.googleapis.com/tokeninfo', [
                'query'       => ['id_token' => $cred],
                'http_errors' => false,
                'timeout'     => 10,
            ]);
            $claims = json_decode($res->getBody(), true);
            $status = $res->getStatusCode();
        } catch (\Throwable $e) {
            log_message('error', 'Google tokeninfo gagal: ' . $e->getMessage());
            return $this->gagal('Tidak bisa menghubungi Google.'
                . (ENVIRONMENT === 'development' ? ' (' . $e->getMessage() . ')' : ''));
        }

        if ($status !== 200 || ! is_array($claims)) {
            return $this->gagal('Token Google tidak valid.');
        }

        $iss = (string) ($claims['iss'] ?? '');
        if (($claims['aud'] ?? '') !== $clientId
            || ! in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)
            || (int) ($claims['exp'] ?? 0) < time()
            || ($claims['email_verified'] ?? '') !== 'true'
            || empty($claims['sub']) || empty($claims['email'])
        ) {
            return $this->gagal('Token Google tidak valid.');
        }

        $sub   = (string) $claims['sub'];
        $email = strtolower((string) $claims['email']);
        $name  = trim((string) ($claims['name'] ?? ''));
        $name  = $name === '' ? strstr($email, '@', true) : $name;
        $name  = mb_substr($name, 0, 120);

        $db   = \Config\Database::connect();
        $user = $db->table('users')->where('google_id', $sub)->get()->getRowArray();

        if ($user === null) {
            // Email sudah dipakai akun lain (mis. petugas/admin): jangan digabung
            if ($db->table('users')->where('email', $email)->countAllResults() > 0) {
                return $this->gagal('Email ini sudah terdaftar sebagai akun lain.');
            }
            $db->table('users')->insert([
                'role'       => 'buyer',
                'name'       => $name,
                'email'      => $email,
                'google_id'  => $sub,
                'avatar_url' => isset($claims['picture']) ? (string) $claims['picture'] : null,
            ]);
            $user = $db->table('users')->where('id', $db->insertID())->get()->getRowArray();
        }

        if ($user['role'] !== 'buyer' || (int) $user['is_active'] !== 1) {
            return $this->gagal('Akun tidak dapat digunakan.');
        }

        return $this->masuk($user);
    }

    // Hanya untuk pengembangan: masuk sebagai pembeli contoh tanpa Google
    public function demo()
    {
        if (ENVIRONMENT !== 'development') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $user = \Config\Database::connect()->table('users')
            ->where('email', 'budi@gmail.test')->where('role', 'buyer')->get()->getRowArray();
        if ($user === null) {
            return $this->gagal('Pembeli contoh tidak ditemukan.');
        }
        return $this->masuk($user);
    }

    public function logout()
    {
        session()->remove(['user_id', 'user_name', 'login_next']);
        return redirect()->to('/');
    }

    // ---------- Helper ----------

    private function masuk(array $user)
    {
        helper('url');
        $next = (string) session('login_next');

        session()->regenerate();
        session()->set(['user_id' => (int) $user['id'], 'user_name' => $user['name']]);
        session()->remove('login_next');

        // Hanya boleh kembali ke alamat situs ini sendiri
        if ($next !== '' && str_starts_with($next, base_url())) {
            return redirect()->to($next);
        }
        return redirect()->to('/');
    }

    private function gagal(string $pesan)
    {
        return redirect()->to('/masuk')->with('error', $pesan);
    }
}
