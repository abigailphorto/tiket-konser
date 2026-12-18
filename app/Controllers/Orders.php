<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketTypeModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Orders extends BaseController
{
    // Pembeli diambil dari session login: session('user_id')
    
    private const HOLD_MINUTES = 15;

    // Form pemesanan
    public function create(string $slug, int $ticketTypeId)
    {
        $event = (new EventModel())->findPublishedBySlug($slug);
        $type  = (new TicketTypeModel())->find($ticketTypeId);

        if ($event === null || $type === null
            || (int) $type['event_id'] !== (int) $event['id']
            || $event['seating_type'] === 'reserved') {
            throw PageNotFoundException::forPageNotFound();
        }

        $sisa = (int) $type['quota'] - (int) $type['reserved_count'];

        $maks = max(0, min((int) $event['max_tickets_per_user'], $sisa));

        return view('orders/create', [
            'event'    => $event,
            'type'     => $type,
            'maks'     => $maks,
            // Jumlah awal dibawa dari halaman detail event (?qty=2), dibatasi 1..maks
            'qtyAwal'  => max(1, min((int) $this->request->getGet('qty'), max(1, $maks))),
        ]);
    }

    // Buat pesanan: stok ditahan secara atomic
    public function store()
    {
        $eventId = (int) $this->request->getPost('event_id');
        $typeId  = (int) $this->request->getPost('ticket_type_id');
        $names   = $this->request->getPost('holder_names');
        $names   = is_array($names)
            ? array_values(array_map(fn ($n) => trim((string) $n), $names))
            : [];
        $qty = count($names);

        $event = (new EventModel())->where('id', $eventId)->where('status', 'published')->first();
        $type  = (new TicketTypeModel())->find($typeId);

        if ($event === null || $type === null
            || (int) $type['event_id'] !== $eventId
            || $event['seating_type'] === 'reserved') {
            throw PageNotFoundException::forPageNotFound();
        }

        $maks = (int) $event['max_tickets_per_user'];
        $back = '/events/' . $event['slug'] . '/beli/' . $typeId;
        $fail = fn (string $msg) => redirect()->to($back)->with('error', $msg);

        if ($qty < 1 || $qty > $maks) {
            return $fail("Jumlah tiket harus 1 sampai {$maks}.");
        }
        foreach ($names as $n) {
            if ($n === '' || mb_strlen($n) > 120) {
                return $fail('Nama pemegang tiket wajib diisi (maksimal 120 karakter).');
            }
        }

        $db = \Config\Database::connect();

        // Batas tiket per akun untuk event ini (pesanan pending + paid)
        $row = $db->table('order_items oi')
            ->selectSum('oi.quantity', 'total')
            ->join('orders o', 'o.id = oi.order_id')
            ->where('o.user_id', (int) session('user_id'))
            ->where('o.event_id', $eventId)
            ->whereIn('o.status', ['pending', 'paid'])
            ->get()->getRow();
        $sudah = (int) ($row->total ?? 0);

        if ($sudah + $qty > $maks) {
            return $fail("Batas pembelian {$maks} tiket per akun untuk event ini. Kamu sudah punya {$sudah}.");
        }

        $total = (int) $type['price'] * $qty;                       // harga dari database, bukan dari form
        $code  = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $db->transBegin();
        try {
            // Tahan stok: hanya berhasil jika masih cukup (atomic)
            $db->table('ticket_types')
                ->set('reserved_count', 'reserved_count + ' . $qty, false)
                ->where('id', $typeId)
                ->where('reserved_count + ' . $qty . ' <= quota', null, false)
                ->update();

            if ($db->affectedRows() !== 1) {
                $db->transRollback();
                return $fail('Maaf, stok tiket tidak cukup.');
            }

            $db->table('orders')->insert([
                'order_code'   => $code,
                'user_id'      => (int) session('user_id'),
                'event_id'     => $eventId,
                'total_amount' => $total,
                'status'       => 'pending',
                'expires_at'   => date('Y-m-d H:i:s', time() + self::HOLD_MINUTES * 60),
            ]);
            $orderId = $db->insertID();

            $db->table('order_items')->insert([
                'order_id'       => $orderId,
                'ticket_type_id' => $typeId,
                'quantity'       => $qty,
                'unit_price'     => $type['price'],
                'subtotal'       => $total,
            ]);

            foreach ($names as $i => $nama) {
                $db->table('order_holders')->insert([
                    'order_id'       => $orderId,
                    'ticket_type_id' => $typeId,
                    'holder_name'    => $nama,
                    'position'       => $i + 1,
                ]);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return redirect()->to('/orders/' . $code);
    }

    // Halaman pesanan (hanya milik pembeli yang sedang login)
    public function show(string $code)
    {
        $db = \Config\Database::connect();

        $order = $db->table('orders o')
            ->select('o.*, e.name AS event_name, e.slug AS event_slug, e.venue, e.city, e.starts_at')
            ->join('events e', 'e.id = o.event_id')
            ->where('o.order_code', $code)
            ->where('o.user_id', (int) session('user_id'))      // cek kepemilikan
            ->get()->getRowArray();

        if ($order === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $items = $db->table('order_items oi')
            ->select('oi.*, tt.name AS type_name')
            ->join('ticket_types tt', 'tt.id = oi.ticket_type_id')
            ->where('oi.order_id', $order['id'])
            ->get()->getResultArray();

        $holders = $db->table('order_holders')
            ->where('order_id', $order['id'])->orderBy('position')
            ->get()->getResultArray();

        $tickets = $db->table('tickets')
            ->where('order_id', $order['id'])->orderBy('id')
            ->get()->getResultArray();

        return view('orders/show', [
            'order'   => $order,
            'items'   => $items,
            'holders' => $holders,
            'tickets' => $tickets,
            'expired' => $order['status'] === 'pending' && strtotime($order['expires_at']) < time(),
        ]);
    }

    // Bayar (SIMULASI): ubah jadi paid, lalu buat tiket
    public function pay(string $code)
    {
        $db = \Config\Database::connect();

        $order = $db->table('orders')
            ->where('order_code', $code)
            ->where('user_id', (int) session('user_id'))
            ->get()->getRowArray();

        if ($order === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $to = '/orders/' . $code;

        // Sudah diproses sebelumnya (misalnya tombol diklik dua kali): jangan buat tiket lagi
        if ($order['status'] !== 'pending') {
            return redirect()->to($to);
        }

        $db->transBegin();
        try {
            // Kedaluwarsa: tandai dan kembalikan stok
            if (strtotime($order['expires_at']) < time()) {
                $db->table('orders')->set('status', 'expired')
                    ->where('id', $order['id'])->where('status', 'pending')->update();

                if ($db->affectedRows() === 1) {
                    $this->releaseStock($db, (int) $order['id']);
                }
                $db->transCommit();

                return redirect()->to($to)->with('error', 'Pesanan kedaluwarsa, stok dikembalikan.');
            }

            // Atomic: hanya satu proses yang bisa mengubah pending -> paid
            $db->table('orders')->set([
                'status'       => 'paid',
                'paid_at'      => date('Y-m-d H:i:s'),
                'payment_type' => 'simulasi',
            ])->where('id', $order['id'])->where('status', 'pending')->update();

            if ($db->affectedRows() !== 1) {
                $db->transRollback();
                return redirect()->to($to);
            }

            $holders = $db->table('order_holders')
                ->where('order_id', $order['id'])->orderBy('position')
                ->get()->getResultArray();

            foreach ($holders as $h) {
                $db->table('tickets')->insert([
                    'order_id'       => $order['id'],
                    'event_id'       => $order['event_id'],
                    'ticket_type_id' => $h['ticket_type_id'],
                    'code'           => bin2hex(random_bytes(16)),   // isi QR: 32 karakter acak
                    'holder_name'    => $h['holder_name'],
                    'status'         => 'valid',
                ]);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return redirect()->to($to)->with('success', 'Pembayaran berhasil. Tiket sudah terbit.');
    }

    private function releaseStock($db, int $orderId): void
    {
        $items = $db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();

        foreach ($items as $it) {
            $db->table('ticket_types')
                ->set('reserved_count', 'reserved_count - ' . (int) $it['quantity'], false)
                ->where('id', $it['ticket_type_id'])
                ->update();
        }
    }
}