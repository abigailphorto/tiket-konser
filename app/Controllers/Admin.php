<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

// SEMENTARA: halaman admin belum dilindungi login. Jangan dipasang di server publik.
class Admin extends BaseController
{
    // Dashboard: ringkasan semua event
    public function index()
    {
        $db = \Config\Database::connect();

        $events = $db->query("
            SELECT e.id, e.name, e.starts_at, e.status, e.seating_type,
                (SELECT COALESCE(SUM(tt.quota), 0) FROM ticket_types tt WHERE tt.event_id = e.id) AS kuota,
                (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id AND t.status <> 'void') AS terjual,
                (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id AND t.status = 'used') AS masuk,
                (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o WHERE o.event_id = e.id AND o.status = 'paid') AS pendapatan
            FROM events e
            ORDER BY e.starts_at DESC
        ")->getResultArray();

        return view('admin/index', [
            'title'  => 'Dashboard Admin',
            'events' => $events,
        ]);
    }

    // Detail satu event: ringkasan, kategori tiket, daftar tiket, riwayat scan
    public function event(int $id)
    {
        $db = \Config\Database::connect();

        $event = $db->table('events')->where('id', $id)->get()->getRowArray();
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $summary = $db->query("
            SELECT
                (SELECT COUNT(*) FROM tickets WHERE event_id = ? AND status <> 'void') AS terjual,
                (SELECT COUNT(*) FROM tickets WHERE event_id = ? AND status = 'used') AS masuk,
                (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE event_id = ? AND status = 'paid') AS pendapatan,
                (SELECT COUNT(*) FROM orders WHERE event_id = ? AND status = 'pending') AS pending
        ", [$id, $id, $id, $id])->getRowArray();

        $types = $db->query("
            SELECT tt.id, tt.name, tt.price, tt.quota, tt.reserved_count,
                (SELECT COUNT(*) FROM tickets t WHERE t.ticket_type_id = tt.id AND t.status <> 'void') AS terjual,
                (SELECT COUNT(*) FROM tickets t WHERE t.ticket_type_id = tt.id AND t.status = 'used') AS masuk
            FROM ticket_types tt
            WHERE tt.event_id = ?
            ORDER BY tt.price ASC
        ", [$id])->getResultArray();

        // Daftar tiket, bisa difilter status dan dicari (nama pemegang / kode pesanan)
        $status = (string) $this->request->getGet('status');
        $q      = trim((string) $this->request->getGet('q'));

        $builder = $db->table('tickets t')
            ->select('t.id, t.code, t.holder_name, t.status, t.used_at, tt.name AS type_name, o.order_code')
            ->join('ticket_types tt', 'tt.id = t.ticket_type_id')
            ->join('orders o', 'o.id = t.order_id')
            ->where('t.event_id', $id);

        if (in_array($status, ['valid', 'used', 'void'], true)) {
            $builder->where('t.status', $status);
        } else {
            $status = '';
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('t.holder_name', $q)
                ->orLike('o.order_code', $q)
                ->groupEnd();
        }
        $tickets = $builder->orderBy('t.id', 'DESC')->limit(200)->get()->getResultArray();

        // 50 percobaan scan terakhir
        $logs = $db->table('scan_logs s')
            ->select('s.id, s.result, s.gate, s.scanned_at, t.holder_name, u.name AS petugas')
            ->join('tickets t', 't.id = s.ticket_id', 'left')
            ->join('users u', 'u.id = s.scanned_by', 'left')
            ->where('s.event_id', $id)
            ->orderBy('s.id', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        return view('admin/event', [
            'title'   => 'Admin: ' . $event['name'],
            'event'   => $event,
            'summary' => $summary,
            'types'   => $types,
            'tickets' => $tickets,
            'logs'    => $logs,
            'status'  => $status,
            'q'       => $q,
        ]);
    }
}
