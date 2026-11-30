<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Halaman beli & tiket hanya untuk pembeli yang sudah masuk. */
class BuyerAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('url');
        $id = (int) session('user_id');

        if ($id > 0) {
            $ok = \Config\Database::connect()->table('users')
                ->where('id', $id)
                ->where('role', 'buyer')
                ->where('is_active', 1)
                ->countAllResults();
            if ($ok === 1) {
                return;
            }
            session()->remove(['user_id', 'user_name']);
        }

        // Ingat halaman tujuan (hanya untuk GET) supaya setelah masuk kembali ke sana
        if (strtolower((string) $request->getMethod()) === 'get') {
            session()->set('login_next', (string) current_url());
        }

        return redirect()->to('/masuk')->with('error', 'Silakan masuk dulu untuk melanjutkan.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
