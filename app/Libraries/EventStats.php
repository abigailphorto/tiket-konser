<?php

namespace App\Libraries;

/**
 * Kumpulan query statistik satu event. Dipakai bersama oleh dashboard live admin,
 * laporan, ekspor, dan halaman klien (baca-saja) supaya angkanya selalu sama.
 */
class EventStats
{
    public const HASIL_SCAN = [
        'success'           => ['Berhasil masuk', 'ok'],
        'already_used'      => ['Sudah dipakai', 'bad'],
        'not_found'         => ['Tidak ditemukan', 'warn'],
        'wrong_event'       => ['Event berbeda', 'warn'],
        'void'              => ['Dibatalkan', 'bad'],
        'invalid_signature' => ['Tanda tangan salah', 'bad'],
    ];

    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /** Angka ringkas: terjual, masuk, belum, persen, ditolak, pendapatan, menunggu bayar, kuota. */
    public function summary(int $id): array
    {
        $r = $this->db->query("
            SELECT
                (SELECT COALESCE(SUM(quota), 0) FROM ticket_types WHERE event_id = ?) AS kuota,
                (SELECT COUNT(*) FROM tickets WHERE event_id = ? AND status <> 'void') AS terjual,
                (SELECT COUNT(*) FROM tickets WHERE event_id = ? AND status = 'used') AS masuk,
                (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE event_id = ? AND status = 'paid') AS pendapatan,
                (SELECT COUNT(*) FROM orders WHERE event_id = ? AND status = 'pending') AS pending,
                (SELECT COUNT(*) FROM scan_logs WHERE event_id = ? AND result <> 'success') AS ditolak
        ", array_fill(0, 6, $id))->getRowArray();

        $terjual = (int) $r['terjual'];
        $masuk   = (int) $r['masuk'];

        return [
            'kuota'      => (int) $r['kuota'],
            'terjual'    => $terjual,
            'masuk'      => $masuk,
            'belum'      => max(0, $terjual - $masuk),
            'persen'     => $terjual > 0 ? round($masuk / $terjual * 100, 1) : 0,
            'ditolak'    => (int) $r['ditolak'],
            'pendapatan' => (float) $r['pendapatan'],
            'pending'    => (int) $r['pending'],
        ];
    }

    /** Per kategori tiket: kuota, terjual, masuk, pendapatan. */
    public function byType(int $id): array
    {
        $rows = $this->db->query("
            SELECT tt.id, tt.name, tt.price, tt.quota,
                (SELECT COUNT(*) FROM tickets t WHERE t.ticket_type_id = tt.id AND t.status <> 'void') AS terjual,
                (SELECT COUNT(*) FROM tickets t WHERE t.ticket_type_id = tt.id AND t.status = 'used') AS masuk,
                (SELECT COALESCE(SUM(oi.subtotal), 0) FROM order_items oi
                    JOIN orders o ON o.id = oi.order_id AND o.status = 'paid'
                    WHERE oi.ticket_type_id = tt.id) AS pendapatan
            FROM ticket_types tt
            WHERE tt.event_id = ?
            ORDER BY tt.price ASC
        ", [$id])->getResultArray();

        foreach ($rows as &$r) {
            $r['quota']      = (int) $r['quota'];
            $r['terjual']    = (int) $r['terjual'];
            $r['masuk']      = (int) $r['masuk'];
            $r['pendapatan'] = (float) $r['pendapatan'];
            $r['price']      = (float) $r['price'];
        }

        return $rows;
    }

    /** Jumlah yang berhasil masuk per gate. */
    public function byGate(int $id): array
    {
        $rows = $this->db->query("
            SELECT COALESCE(NULLIF(gate, ''), 'Tanpa gate') AS gate, COUNT(*) AS jumlah
            FROM scan_logs
            WHERE event_id = ? AND result = 'success'
            GROUP BY COALESCE(NULLIF(gate, ''), 'Tanpa gate')
            ORDER BY jumlah DESC
        ", [$id])->getResultArray();

        foreach ($rows as &$r) {
            $r['jumlah'] = (int) $r['jumlah'];
        }

        return $rows;
    }

    /** Masuk per jam (maks. $batas jam terakhir), jam kosong diisi 0 supaya grafik utuh. */
    public function byHour(int $id, int $batas = 24): array
    {
        $rows = $this->db->query("
            SELECT DATE_FORMAT(scanned_at, '%Y-%m-%d %H:00:00') AS jam, COUNT(*) AS jumlah
            FROM scan_logs
            WHERE event_id = ? AND result = 'success'
            GROUP BY DATE_FORMAT(scanned_at, '%Y-%m-%d %H:00:00')
            ORDER BY jam ASC
        ", [$id])->getResultArray();

        if ($rows === []) {
            return [];
        }

        $map = [];
        foreach ($rows as $r) {
            $map[$r['jam']] = (int) $r['jumlah'];
        }

        $awal  = strtotime($rows[0]['jam']);
        $akhir = strtotime($rows[count($rows) - 1]['jam']);
        $lintasHari = date('Y-m-d', $awal) !== date('Y-m-d', $akhir);

        $out = [];
        for ($t = $awal; $t <= $akhir; $t += 3600) {
            $kunci = date('Y-m-d H:00:00', $t);
            $out[] = [
                'label'  => $lintasHari ? date('d/m H:00', $t) : date('H:00', $t),
                'jumlah' => $map[$kunci] ?? 0,
            ];
        }

        return array_slice($out, -$batas);
    }

    /** Rata-rata orang masuk per menit dalam 10 menit terakhir. */
    public function pace(int $id): float
    {
        $n = (int) $this->db->query("
            SELECT COUNT(*) AS n FROM scan_logs
            WHERE event_id = ? AND result = 'success' AND scanned_at >= (NOW() - INTERVAL 10 MINUTE)
        ", [$id])->getRow()->n;

        return round($n / 10, 1);
    }

    /**
     * Scan terbaru. $samarkan = true menyingkat nama jadi inisial (untuk halaman klien).
     * $petugas = true menyertakan nama petugas (hanya admin).
     */
    public function recent(int $id, int $batas = 15, bool $samarkan = false, bool $petugas = false): array
    {
        $b = $this->db->table('scan_logs s')
            ->select('s.result, s.gate, s.scanned_at, t.holder_name, tt.name AS type_name, u.name AS petugas')
            ->join('tickets t', 't.id = s.ticket_id', 'left')
            ->join('ticket_types tt', 'tt.id = t.ticket_type_id', 'left')
            ->join('users u', 'u.id = s.scanned_by', 'left')
            ->where('s.event_id', $id)
            ->orderBy('s.id', 'DESC')
            ->limit($batas);

        $out = [];
        foreach ($b->get()->getResultArray() as $r) {
            [$label, $nada] = self::HASIL_SCAN[$r['result']] ?? [$r['result'], 'warn'];
            $nama = (string) ($r['holder_name'] ?? '');
            $out[] = [
                'waktu'   => date('H:i:s', strtotime($r['scanned_at'])),
                'nama'    => $nama === '' ? '-' : ($samarkan ? self::inisial($nama) : $nama),
                'kategori' => $r['type_name'] ?? '-',
                'gate'    => $r['gate'] ?: '-',
                'petugas' => $petugas ? ($r['petugas'] ?? '-') : null,
                'hasil'   => $r['result'],
                'label'   => $label,
                'nada'    => $nada,
            ];
        }

        return $out;
    }

    /** Penolakan scan dikelompokkan per jenis hasil. */
    public function rejected(int $id): array
    {
        $rows = $this->db->query("
            SELECT result, COUNT(*) AS jumlah FROM scan_logs
            WHERE event_id = ? AND result <> 'success'
            GROUP BY result ORDER BY jumlah DESC
        ", [$id])->getResultArray();

        foreach ($rows as &$r) {
            $r['label']  = (self::HASIL_SCAN[$r['result']] ?? [$r['result']])[0];
            $r['jumlah'] = (int) $r['jumlah'];
        }

        return $rows;
    }

    /** Penjualan per hari (pesanan yang sudah dibayar). */
    public function salesByDay(int $id): array
    {
        $rows = $this->db->query("
            SELECT DATE(o.paid_at) AS tgl,
                COUNT(DISTINCT o.id) AS pesanan,
                COALESCE(SUM(oi.quantity), 0) AS tiket,
                COALESCE(SUM(oi.subtotal), 0) AS pendapatan
            FROM orders o
            JOIN order_items oi ON oi.order_id = o.id
            WHERE o.event_id = ? AND o.status = 'paid' AND o.paid_at IS NOT NULL
            GROUP BY DATE(o.paid_at)
            ORDER BY tgl ASC
        ", [$id])->getResultArray();

        foreach ($rows as &$r) {
            $r['pesanan']    = (int) $r['pesanan'];
            $r['tiket']      = (int) $r['tiket'];
            $r['pendapatan'] = (float) $r['pendapatan'];
        }

        return $rows;
    }

    /**
     * Satu paket data untuk JSON live.
     * $opsi: nama (bool) tampilkan nama lengkap, pendapatan (bool), petugas (bool).
     */
    public function snapshot(int $id, array $opsi = []): array
    {
        $s = $this->summary($id);

        $totals = [
            'terjual' => $s['terjual'],
            'masuk'   => $s['masuk'],
            'belum'   => $s['belum'],
            'persen'  => $s['persen'],
            'ditolak' => $s['ditolak'],
            'pace'    => $this->pace($id),
        ];
        if (! empty($opsi['pendapatan'])) {
            $totals['pendapatan'] = $s['pendapatan'];
            $totals['pending']    = $s['pending'];
        }

        return [
            'diperbarui' => date('H:i:s'),
            'totals'     => $totals,
            'types'      => array_map(static fn ($t) => [
                'name' => $t['name'], 'terjual' => $t['terjual'], 'masuk' => $t['masuk'],
            ], $this->byType($id)),
            'gates'      => $this->byGate($id),
            'hours'      => $this->byHour($id),
            'recent'     => $this->recent($id, 15, empty($opsi['nama']), ! empty($opsi['petugas'])),
        ];
    }

    /** "Zaneta Abigail Angka" -> "Z. A. A." */
    public static function inisial(string $nama): string
    {
        $bagian = preg_split('/\s+/u', trim($nama)) ?: [];
        $huruf  = array_map(static fn ($b) => mb_strtoupper(mb_substr($b, 0, 1)) . '.', array_filter($bagian, 'strlen'));

        return implode(' ', $huruf);
    }
}
