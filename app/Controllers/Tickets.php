<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class Tickets extends BaseController
{
    /** Tiket milik pembeli yang sedang masuk, dari pesanan yang sudah dibayar. */
    public function index()
    {
        $db = \Config\Database::connect();

        $tickets = $db->table('tickets t')
            ->select('t.id, t.code, t.holder_name, t.status, t.used_at,
                      e.id AS event_id, e.name AS event_name, e.venue, e.city, e.starts_at,
                      tt.name AS type_name, o.order_code')
            ->join('orders o', 'o.id = t.order_id')
            ->join('events e', 'e.id = t.event_id')
            ->join('ticket_types tt', 'tt.id = t.ticket_type_id')
            ->where('o.user_id', (int) session('user_id'))
            ->where('o.status', 'paid')
            ->orderBy('e.starts_at', 'ASC')
            ->orderBy('e.id', 'ASC')
            ->orderBy('o.id', 'ASC')
            ->orderBy('t.id', 'ASC')
            ->get()->getResultArray();

        // Kelompokkan per event
        $groups = [];
        foreach ($tickets as $t) {
            $k = (int) $t['event_id'];
            if (! isset($groups[$k])) {
                $groups[$k] = ['event' => $t, 'tickets' => [], 'aktif' => 0];
            }
            $groups[$k]['tickets'][] = $t;
            if ($t['status'] === 'valid') {
                $groups[$k]['aktif']++;
            }
        }

        return view('tickets/index', ['groups' => array_values($groups), 'total' => count($tickets)]);
    }

    /** Halaman e-tiket satu tiket (detail + QR + unduh). Hanya untuk pemiliknya. */
    public function show(int $id)
    {
        $t = \Config\Database::connect()->table('tickets t')
            ->select('t.id, t.code, t.holder_name, t.status, t.used_at,
                      e.id AS event_id, e.name AS event_name, e.venue, e.city, e.starts_at,
                      tt.name AS type_name, o.order_code')
            ->join('orders o', 'o.id = t.order_id')
            ->join('events e', 'e.id = t.event_id')
            ->join('ticket_types tt', 'tt.id = t.ticket_type_id')
            ->where('t.id', $id)
            ->where('o.user_id', (int) session('user_id'))   // cek kepemilikan
            ->where('o.status', 'paid')
            ->get()->getRowArray();

        if ($t === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('tickets/show', ['t' => $t]);
    }

    /**
     * Mencatat bahwa pembeli menekan "Download QR". Hanya untuk tiket miliknya sendiri.
     * Kegagalan pencatatan tidak boleh menghalangi pembeli mengunduh, jadi selalu dijawab dengan JSON.
     */
    public function unduh(int $id): ResponseInterface
    {
        $db = \Config\Database::connect();

        $tiket = $db->table('tickets t')
            ->select('t.id, t.status')
            ->join('orders o', 'o.id = t.order_id')
            ->where('t.id', $id)
            ->where('o.user_id', (int) session('user_id'))   // cek kepemilikan
            ->where('o.status', 'paid')
            ->get()->getRowArray();

        if ($tiket === null || $tiket['status'] === 'void') {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false]);
        }

        try {
            // Klik beruntun dalam 3 detik dihitung satu kali
            $terakhir = $db->table('ticket_downloads')->select('downloaded_at')
                ->where('ticket_id', $id)->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

            if ($terakhir === null || time() - strtotime((string) $terakhir['downloaded_at']) >= 3) {
                $db->table('ticket_downloads')->insert([
                    'ticket_id'   => $id,
                    'user_id'     => (int) session('user_id'),
                    'ip_address'  => mb_substr((string) $this->request->getIPAddress(), 0, 45),
                    'device_info' => mb_substr((string) $this->request->getUserAgent(), 0, 200),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Catat download tiket gagal: ' . $e->getMessage());

            return $this->response->setJSON(['ok' => false]);
        }

        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON(['ok' => true]);
    }
}
