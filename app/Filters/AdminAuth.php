<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Hanya admin yang sudah login yang boleh membuka halaman /admin. */
class AdminAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id = (int) session('admin_id');

        if ($id > 0) {
            // Cek ulang ke database: akun yang dinonaktifkan langsung kehilangan akses
            $ok = \Config\Database::connect()->table('users')
                ->where('id', $id)
                ->where('role', 'admin')
                ->where('is_active', 1)
                ->countAllResults();
            if ($ok === 1) {
                return;
            }
        }

        session()->remove(['admin_id', 'admin_name']);
        return redirect()->to('/admin/login');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
