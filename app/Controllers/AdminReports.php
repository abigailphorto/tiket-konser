<?php

namespace App\Controllers;

use App\Libraries\EventStats;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Alat bantu EO untuk satu event: dashboard live, laporan siap cetak,
 * ekspor CSV, dan tautan baca-saja untuk klien. Semua rute dilindungi filter adminauth.
 */
class AdminReports extends BaseController
{
    private function event(int $id): array
    {
        $event = \Config\Database::connect()->table('events')->where('id', $id)->get()->getRowArray();
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $event;
    }

    // ---------- Sambung aplikasi scanner ----------

    /** Halaman berisi QR alamat server untuk disetel di aplikasi petugas. */
    public function aplikasi()
    {
        $hostPenuh = (string) ($this->request->getServer('HTTP_HOST') ?? '');
        $namaHost  = strtolower((string) preg_replace('/:\d+$/', '', $hostPenuh));
        $port      = preg_match('/:(\d+)$/', $hostPenuh, $m) === 1 ? $m[1] : '';
        $skema     = $this->request->isSecure() ? 'https' : 'http';
        $lokal     = in_array($namaHost, ['localhost', '127.0.0.1', '[::1]', '::1'], true)
            || str_ends_with($namaHost, '.test') || str_ends_with($namaHost, '.localhost');

        // Daftar IP laptop di jaringan (tanpa loopback 127.x dan alamat darurat 169.254.x yang tidak bisa dipakai HP)
        $kandidat = [];
        $tambah   = static function (string $nama, string $ip) use (&$kandidat): void {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
                || str_starts_with($ip, '127.') || str_starts_with($ip, '169.254.') || $ip === '0.0.0.0') {
                return;
            }
            foreach ($kandidat as $k) {
                if ($k['ip'] === $ip) {
                    return;
                }
            }
            $kandidat[] = ['nama' => $nama, 'ip' => $ip];
        };
        if (function_exists('net_get_interfaces')) {
            foreach ((array) @net_get_interfaces() as $nama => $info) {
                if (isset($info['up']) && ! $info['up']) {
                    continue;
                }
                foreach (($info['unicast'] ?? []) as $u) {
                    $tambah((string) $nama, (string) ($u['address'] ?? ''));
                }
            }
        }
        if ($kandidat === []) {
            $tambah('Komputer ini', gethostbyname((string) gethostname()));
        }
        // Jaringan rumahan/hotspot (192.168.x, 172.x) didahulukan
        usort($kandidat, static fn ($a, $b) => (str_starts_with($b['ip'], '192.168.') || str_starts_with($b['ip'], '172.')) <=> (str_starts_with($a['ip'], '192.168.') || str_starts_with($a['ip'], '172.')));

        $portPakai = $port !== '' ? $port : '8080';
        $saran     = $skema . '://' . $hostPenuh;
        if ($lokal) {
            // Dibuka lewat localhost: HP tidak bisa memakainya, jadi pakai IP laptop di jaringan.
            $saran = $kandidat !== [] ? 'http://' . $kandidat[0]['ip'] . ':' . $portPakai : '';
        }

        return view('admin/aplikasi', [
            'title' => 'Sambung aplikasi',
            'saran'    => $saran,
            'lokal'    => $lokal,
            'kandidat' => $kandidat,
            'port'     => $portPakai,
        ]);
    }

    // ---------- Dashboard live ----------

    public function live(int $id)
    {
        $event = $this->event($id);

        return view('admin/live', [
            'title'   => 'Live: ' . $event['name'],
            'event'   => $event,
            'dataUrl' => '/admin/events/' . $id . '/live/data',
        ]);
    }

    public function liveData(int $id): ResponseInterface
    {
        $this->event($id);

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON((new EventStats())->snapshot($id, ['nama' => true, 'pendapatan' => true, 'petugas' => true]));
    }

    // ---------- Laporan siap cetak ----------

    public function laporan(int $id)
    {
        $event = $this->event($id);
        $stats = new EventStats();

        return view('admin/laporan', [
            'title'    => 'Laporan: ' . $event['name'],
            'event'    => $event,
            'summary'  => $stats->summary($id),
            'types'    => $stats->byType($id),
            'gates'    => $stats->byGate($id),
            'hours'    => $stats->byHour($id, 48),
            'rejected' => $stats->rejected($id),
            'sales'    => $stats->salesByDay($id),
        ]);
    }

    // ---------- Daftar tiket & riwayat download ----------

    private const PER_HALAMAN = 50;

    public function tiket(int $id)
    {
        $event  = $this->event($id);
        $db     = \Config\Database::connect();
        $q      = trim((string) $this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');
        $unduh  = (string) $this->request->getGet('unduh');
        $hal    = max(1, (int) $this->request->getGet('hal'));
        $urut   = (string) $this->request->getGet('urut');
        $arah   = strtolower((string) $this->request->getGet('arah')) === 'desc' ? 'desc' : 'asc';
        $urut   = in_array($urut, ['nama', 'kategori', 'status', 'unduh', 'masuk'], true) ? $urut : '';
        $status = in_array($status, ['valid', 'used', 'void'], true) ? $status : '';
        $unduh  = in_array($unduh, ['belum', 'sering'], true) ? $unduh : '';

        $hitungUnduh = '(SELECT COUNT(*) FROM ticket_downloads d WHERE d.ticket_id = t.id)';

        $bangun = function (bool $denganUnduh) use ($db, $id, $q, $status, $unduh, $hitungUnduh) {
            $kolom = 't.id, t.holder_name, t.status, t.used_at, tt.name AS type_name, o.order_code,'
                . '(SELECT COUNT(*) FROM scan_logs s WHERE s.ticket_id = t.id) AS percobaan_scan';
            if ($denganUnduh) {
                $kolom .= ', ' . $hitungUnduh . ' AS unduhan, (SELECT MAX(d2.downloaded_at) FROM ticket_downloads d2 WHERE d2.ticket_id = t.id) AS unduh_terakhir';
            }
            $b = $db->table('tickets t')
                ->select($kolom, false)
                ->join('ticket_types tt', 'tt.id = t.ticket_type_id')
                ->join('orders o', 'o.id = t.order_id')
                ->where('t.event_id', $id);
            if ($q !== '') {
                $b->groupStart()->like('t.holder_name', $q)->orLike('o.order_code', $q)->groupEnd();
            }
            if ($status !== '') {
                $b->where('t.status', $status);
            }
            if ($denganUnduh && $unduh === 'belum') {
                $b->where($hitungUnduh . ' = 0', null, false);
            } elseif ($denganUnduh && $unduh === 'sering') {
                $b->where($hitungUnduh . ' >= 3', null, false);
            }

            return $b;
        };

        // Urutan dipilih dari daftar tetap (bukan input mentah) lalu dilengkapi urutan kedua t.id agar stabil
        $urutkan = static function ($b, bool $denganUnduh) use ($urut, $arah) {
            $peta = ['nama' => 't.holder_name', 'kategori' => 'tt.name', 'status' => 't.status', 'masuk' => 't.used_at'];
            if ($denganUnduh) {
                $peta['unduh'] = 'unduhan';
            }
            if (isset($peta[$urut])) {
                $b->orderBy($peta[$urut], strtoupper($arah));
            }

            return $b->orderBy('t.id', 'ASC');
        };

        $siapUnduh = true;
        try {
            $b     = $bangun(true);
            $total = $b->countAllResults(false);
            $rows  = $urutkan($b, true)->limit(self::PER_HALAMAN, ($hal - 1) * self::PER_HALAMAN)->get()->getResultArray();
        } catch (\Throwable $e) {
            $siapUnduh = false;   // tabel ticket_downloads belum dibuat
            $b     = $bangun(false);
            $total = $b->countAllResults(false);
            $rows  = $urutkan($b, false)->limit(self::PER_HALAMAN, ($hal - 1) * self::PER_HALAMAN)->get()->getResultArray();
        }

        $ringkas = ['tiket' => 0, 'diunduh' => 0, 'kali' => 0];
        $ringkas['tiket'] = (int) $db->table('tickets')->where('event_id', $id)->where('status !=', 'void')->countAllResults();
        if ($siapUnduh) {
            $r = $db->query('SELECT COUNT(DISTINCT d.ticket_id) AS tiket, COUNT(*) AS kali FROM ticket_downloads d JOIN tickets t ON t.id = d.ticket_id WHERE t.event_id = ?', [$id])->getRowArray();
            $ringkas['diunduh'] = (int) ($r['tiket'] ?? 0);
            $ringkas['kali']    = (int) ($r['kali'] ?? 0);
        }

        return view('admin/tiket', [
            'title'     => 'Daftar tiket',
            'event'     => $event,
            'rows'      => $rows,
            'total'     => $total,
            'q'         => $q,
            'status'    => $status,
            'unduh'     => $unduh,
            'urut'      => $urut,
            'arah'      => $arah,
            'hal'       => $hal,
            'halaman'   => max(1, (int) ceil($total / self::PER_HALAMAN)),
            'perHal'    => self::PER_HALAMAN,
            'siapUnduh' => $siapUnduh,
            'ringkas'   => $ringkas,
        ]);
    }

    public function tiketDetail(int $id, int $tid)
    {
        $event = $this->event($id);
        $db    = \Config\Database::connect();

        $t = $db->table('tickets t')
            ->select('t.id, t.code, t.holder_name, t.status, t.used_at, tt.name AS type_name, o.order_code, o.paid_at, u.name AS pembeli, u.email')
            ->join('ticket_types tt', 'tt.id = t.ticket_type_id')
            ->join('orders o', 'o.id = t.order_id')
            ->join('users u', 'u.id = o.user_id', 'left')
            ->where('t.id', $tid)->where('t.event_id', $id)
            ->get()->getRowArray();
        if ($t === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $siapUnduh = true;
        $unduhan   = [];
        try {
            $unduhan = $db->table('ticket_downloads')->where('ticket_id', $tid)->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        } catch (\Throwable $e) {
            $siapUnduh = false;
        }

        $scan = $db->table('scan_logs s')
            ->select('s.scanned_at, s.gate, s.result, u.name AS petugas')
            ->join('users u', 'u.id = s.scanned_by', 'left')
            ->where('s.ticket_id', $tid)->orderBy('s.id', 'DESC')->limit(100)->get()->getResultArray();

        return view('admin/tiket_detail', [
            'title'     => 'Tiket ' . $t['holder_name'],
            'event'     => $event,
            't'         => $t,
            'unduhan'   => $unduhan,
            'scan'      => $scan,
            'siapUnduh' => $siapUnduh,
            'hasil'     => EventStats::HASIL_SCAN,
        ]);
    }

    // ---------- Ekspor CSV ----------

    public function ekspor(int $id, string $jenis): ResponseInterface
    {
        $event = $this->event($id);
        $db    = \Config\Database::connect();

        switch ($jenis) {
            case 'tiket':
                $header = ['Kode pesanan', 'Pemegang tiket', 'Kategori', 'Status', 'Waktu masuk', 'Kode tiket (8 awal)', 'Diunduh (kali)', 'Terakhir diunduh'];
                $rows   = [];
                $dasar  = static fn ($db, $id, $kolom) => $db->table('tickets t')
                    ->select($kolom, false)
                    ->join('ticket_types tt', 'tt.id = t.ticket_type_id')
                    ->join('orders o', 'o.id = t.order_id')
                    ->where('t.event_id', $id)->orderBy('t.id', 'ASC');
                $kolom = 'o.order_code, t.holder_name, tt.name AS type_name, t.status, t.used_at, t.code';
                try {
                    $q = $dasar($db, $id, $kolom . ', (SELECT COUNT(*) FROM ticket_downloads d WHERE d.ticket_id = t.id) AS unduhan, (SELECT MAX(d2.downloaded_at) FROM ticket_downloads d2 WHERE d2.ticket_id = t.id) AS unduh_terakhir')
                        ->get()->getResultArray();
                } catch (\Throwable $e) {
                    $q = $dasar($db, $id, $kolom)->get()->getResultArray();   // tabel ticket_downloads belum ada
                }
                foreach ($q as $r) {
                    $rows[] = [$r['order_code'], $r['holder_name'], $r['type_name'], $this->labelTiket($r['status']),
                        $r['used_at'] ?? '', substr((string) $r['code'], 0, 8), $r['unduhan'] ?? '', $r['unduh_terakhir'] ?? ''];
                }
                break;

            case 'scan':
                $header = ['Waktu', 'Pemegang tiket', 'Kategori', 'Gate', 'Petugas', 'Hasil'];
                $rows   = [];
                $q = $db->table('scan_logs s')
                    ->select('s.scanned_at, s.gate, s.result, t.holder_name, tt.name AS type_name, u.name AS petugas')
                    ->join('tickets t', 't.id = s.ticket_id', 'left')
                    ->join('ticket_types tt', 'tt.id = t.ticket_type_id', 'left')
                    ->join('users u', 'u.id = s.scanned_by', 'left')
                    ->where('s.event_id', $id)->orderBy('s.id', 'ASC')->get()->getResultArray();
                foreach ($q as $r) {
                    $rows[] = [$r['scanned_at'], $r['holder_name'] ?? '', $r['type_name'] ?? '', $r['gate'] ?? '',
                        $r['petugas'] ?? '', (EventStats::HASIL_SCAN[$r['result']] ?? [$r['result']])[0]];
                }
                break;

            case 'pesanan':
                $header = ['Kode pesanan', 'Pembeli', 'Email', 'Status', 'Total (Rp)', 'Dibayar pada'];
                $rows   = [];
                $q = $db->table('orders o')
                    ->select('o.order_code, o.status, o.total_amount, o.paid_at, u.name, u.email')
                    ->join('users u', 'u.id = o.user_id', 'left')
                    ->where('o.event_id', $id)->orderBy('o.id', 'ASC')->get()->getResultArray();
                foreach ($q as $r) {
                    $rows[] = [$r['order_code'], $r['name'] ?? '', $r['email'] ?? '', $this->labelPesanan($r['status']),
                        (int) $r['total_amount'], $r['paid_at'] ?? ''];
                }
                break;

            default:
                throw PageNotFoundException::forPageNotFound();
        }

        $nama = preg_replace('/[^A-Za-z0-9]+/', '-', (string) ($event['slug'] ?? 'event')) . '-' . $jenis . '-' . date('Y-m-d') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($this->csv($header, $rows));
    }

    /**
     * CSV UTF-8 dengan BOM dan pemisah titik koma, supaya langsung rapi di Excel
     * berbahasa Indonesia. Sel yang diawali = + - @ diberi tanda petik agar tidak dibaca sebagai rumus.
     */
    private function csv(array $header, array $rows): string
    {
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, $header, ';', '"', '');
        foreach ($rows as $row) {
            $row = array_map(static function ($v) {
                $v = (string) $v;
                return $v !== '' && strpos("=+-@\t\r", $v[0]) !== false ? "'" . $v : $v;
            }, $row);
            fputcsv($fh, $row, ';', '"', '');
        }
        rewind($fh);
        $isi = stream_get_contents($fh);
        fclose($fh);

        return (string) $isi;
    }

    private function labelTiket(string $s): string
    {
        return ['valid' => 'Valid', 'used' => 'Sudah masuk', 'void' => 'Dibatalkan'][$s] ?? $s;
    }

    private function labelPesanan(string $s): string
    {
        return ['paid' => 'Lunas', 'pending' => 'Menunggu bayar', 'expired' => 'Kedaluwarsa'][$s] ?? $s;
    }

    // ---------- Tautan klien (baca-saja) ----------

    public function share(int $id)
    {
        $event = $this->event($id);
        $links = [];
        $siap  = true;

        try {
            $links = \Config\Database::connect()->table('event_share_links')
                ->where('event_id', $id)->orderBy('id', 'DESC')->get()->getResultArray();
        } catch (\Throwable $e) {
            $siap = false;   // tabel belum dibuat
        }

        return view('admin/share', [
            'title' => 'Bagikan ke klien',
            'event' => $event,
            'links' => $links,
            'siap'  => $siap,
        ]);
    }

    public function shareStore(int $id)
    {
        $this->event($id);

        $label = mb_substr(trim((string) $this->request->getPost('label')), 0, 100);
        if ($label === '') {
            return redirect()->to('/admin/events/' . $id . '/bagikan')->with('error', 'Isi nama klien atau keterangan tautan dulu.');
        }

        try {
            \Config\Database::connect()->table('event_share_links')->insert([
                'event_id'     => $id,
                'token'        => bin2hex(random_bytes(20)),
                'label'        => $label,
                'show_names'   => $this->request->getPost('show_names') ? 1 : 0,
                'show_revenue' => $this->request->getPost('show_revenue') ? 1 : 0,
                'created_by'   => (int) session('admin_id'),
            ]);
        } catch (\Throwable $e) {
            return redirect()->to('/admin/events/' . $id . '/bagikan')->with('error', 'Tautan belum bisa dibuat. Pastikan share_links.sql sudah dijalankan.');
        }

        return redirect()->to('/admin/events/' . $id . '/bagikan')->with('success', 'Tautan untuk "' . $label . '" sudah dibuat.');
    }

    public function shareRevoke(int $linkId)
    {
        $db   = \Config\Database::connect();
        $link = $db->table('event_share_links')->where('id', $linkId)->get()->getRowArray();
        if ($link === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db->table('event_share_links')->where('id', $linkId)->where('revoked_at', null)
            ->update(['revoked_at' => date('Y-m-d H:i:s')]);

        return redirect()->to('/admin/events/' . (int) $link['event_id'] . '/bagikan')
            ->with('success', 'Tautan dicabut. Klien tidak bisa membukanya lagi.');
    }
}
