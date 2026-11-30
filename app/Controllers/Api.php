<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * API untuk aplikasi mobile petugas gate. Semua balasan JSON.
 *   GET  /api/ping                                 -> tes koneksi (tanpa login)
 *   POST /api/login   (email, password)            -> token
 *   POST /api/logout                               -> hapus token
 *   GET  /api/events                               -> event yang ditugaskan + statistik
 *   POST /api/scan    (event_id, code, gate?)      -> hasil scan
 * Kecuali login, kirim header:  Authorization: Bearer <token>
 */
class Api extends BaseController
{
    private const TOKEN_DAYS = 14;

    // ---------- Tes koneksi ----------

    /** Dipakai aplikasi untuk memastikan alamat server benar. Tidak butuh login. */
    public function ping(): ResponseInterface
    {
        return $this->response->setJSON(['ok' => true, 'app' => 'tiket-konser']);
    }

    // ---------- Auth ----------

    public function login(): ResponseInterface
    {
        $in       = $this->input();
        $email    = strtolower(trim((string) ($in['email'] ?? '')));
        $password = (string) ($in['password'] ?? '');
        $device   = mb_substr(trim((string) ($in['device_name'] ?? '')), 0, 100);

        $db   = \Config\Database::connect();
        $user = $db->table('users')
            ->where('email', $email)
            ->where('role', 'scanner')
            ->where('is_active', 1)
            ->get()->getRowArray();

        // password_verify tetap dijalankan walau user tidak ada (waktu respons seragam)
        $hash = $user['password_hash'] ?? '$2y$10$KLzNbbn9AkE4ygV/KYJgx.y1VqpCAzGOKnmKZg8RgVwyjfFvAIIBa';
        $ok   = password_verify($password, $hash) && $user !== null;

        if (! $ok) {
            return $this->fail(401, 'Email atau password salah.');
        }

        $token = bin2hex(random_bytes(32));
        $db->table('api_tokens')->insert([
            'user_id'     => $user['id'],
            'token_hash'  => hash('sha256', $token),
            'device_name' => $device === '' ? null : $device,
            'expires_at'  => date('Y-m-d H:i:s', time() + self::TOKEN_DAYS * 86400),
        ]);

        return $this->response->setJSON([
            'token' => $token,
            'user'  => ['id' => (int) $user['id'], 'name' => $user['name']],
        ]);
    }

    public function logout(): ResponseInterface
    {
        $token = $this->bearer();
        if ($token !== '') {
            \Config\Database::connect()->table('api_tokens')
                ->where('token_hash', hash('sha256', $token))->delete();
        }
        return $this->response->setJSON(['ok' => true]);
    }

    // ---------- Event petugas ----------

    public function events(): ResponseInterface
    {
        $user = $this->authUser();
        if ($user === null) {
            return $this->fail(401, 'Sesi berakhir, silakan login lagi.');
        }

        $rows = \Config\Database::connect()->query("
            SELECT e.id, e.name, e.venue, e.city, e.starts_at, es.gate,
                (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id AND t.status = 'used') AS masuk,
                (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id AND t.status <> 'void') AS total
            FROM event_staff es
            JOIN events e ON e.id = es.event_id
            WHERE es.user_id = ? AND e.status = 'published'
            ORDER BY e.starts_at ASC
        ", [$user['id']])->getResultArray();

        foreach ($rows as &$r) {
            $r['id']    = (int) $r['id'];
            $r['masuk'] = (int) $r['masuk'];
            $r['total'] = (int) $r['total'];
        }

        return $this->response->setJSON(['events' => $rows]);
    }

    // ---------- Scan ----------

    public function scan(): ResponseInterface
    {
        $user = $this->authUser();
        if ($user === null) {
            return $this->fail(401, 'Sesi berakhir, silakan login lagi.');
        }

        $in      = $this->input();
        $eventId = (int) ($in['event_id'] ?? 0);
        $code    = trim((string) ($in['code'] ?? ''));
        $gate    = trim((string) ($in['gate'] ?? ''));
        $gate    = $gate === '' ? null : mb_substr($gate, 0, 50);

        $db = \Config\Database::connect();

        // Petugas harus ditugaskan ke event ini, dan event harus terbit
        $assigned = $db->table('event_staff es')
            ->join('events e', 'e.id = es.event_id')
            ->where('es.event_id', $eventId)
            ->where('es.user_id', $user['id'])
            ->where('e.status', 'published')
            ->countAllResults();

        if ($assigned < 1) {
            return $this->response->setStatusCode(403)->setJSON([
                'result'  => 'forbidden',
                'message' => 'Kamu tidak ditugaskan di event ini.',
            ]);
        }

        $ticket = null;
        $result = 'not_found';

        // Kode tiket sah selalu 32 karakter heksadesimal
        if (preg_match('/^[0-9a-f]{32}$/', $code) === 1) {
            // ATOMIC: hanya satu proses yang bisa mengubah valid -> used
            $db->table('tickets')
                ->set(['status' => 'used', 'used_at' => date('Y-m-d H:i:s')])
                ->where('code', $code)
                ->where('event_id', $eventId)
                ->where('status', 'valid')
                ->update();
            $berhasil = $db->affectedRows() === 1;

            $ticket = $db->table('tickets t')
                ->select('t.id, t.event_id, t.holder_name, t.status, t.used_at, tt.name AS type_name')
                ->join('ticket_types tt', 'tt.id = t.ticket_type_id')
                ->where('t.code', $code)
                ->get()->getRowArray();

            if ($berhasil) {
                $result = 'success';
            } elseif ($ticket === null) {
                $result = 'not_found';
            } elseif ((int) $ticket['event_id'] !== $eventId) {
                $result = 'wrong_event';
            } elseif ($ticket['status'] === 'used') {
                $result = 'already_used';
            } else {
                $result = 'void';
            }
        }

        // Catat setiap percobaan scan
        $db->table('scan_logs')->insert([
            'ticket_id'    => $ticket['id'] ?? null,
            'event_id'     => $eventId,
            'scanned_code' => mb_substr($code, 0, 128),
            'scanned_by'   => $user['id'],
            'gate'         => $gate,
            'result'       => $result,
            'device_info'  => mb_substr((string) $this->request->getUserAgent(), 0, 200),
        ]);

        // Pesan untuk layar petugas
        $message = match ($result) {
            'success'      => 'Kategori ' . $ticket['type_name'],
            'void'         => 'Tiket ini sudah dibatalkan.',
            'wrong_event'  => 'Tiket ini untuk event lain.',
            'already_used' => 'Sudah dipakai pukul ' . date('H:i', strtotime($ticket['used_at'])),
            default        => 'Kode tidak dikenal.',
        };

        if ($result === 'already_used') {
            $first = $db->table('scan_logs')->select('gate')
                ->where('ticket_id', $ticket['id'])->where('result', 'success')
                ->orderBy('id', 'ASC')->get()->getRowArray();
            if (! empty($first['gate'])) {
                $message .= ' di ' . $first['gate'];
            }
        }

        $info = null;
        if (in_array($result, ['success', 'already_used'], true)) {
            $info = ['holder_name' => $ticket['holder_name'], 'type' => $ticket['type_name']];
        }

        return $this->response->setJSON([
            'result'  => $result,
            'message' => $message,
            'ticket'  => $info,
            'stats'   => [
                'masuk' => $db->table('tickets')->where('event_id', $eventId)->where('status', 'used')->countAllResults(),
                'total' => $db->table('tickets')->where('event_id', $eventId)->where('status !=', 'void')->countAllResults(),
            ],
        ]);
    }

    // ---------- Helper ----------

    private function fail(int $status, string $message): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(['message' => $message]);
    }

    /** Terima JSON body maupun form biasa. */
    private function input(): array
    {
        try {
            $json = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            $json = null;
        }
        return is_array($json) ? $json : (array) $this->request->getPost();
    }

    private function bearer(): string
    {
        $h = $this->request->getHeaderLine('Authorization');
        return preg_match('/^Bearer\s+([0-9a-f]{64})$/i', $h, $m) ? strtolower($m[1]) : '';
    }

    /** Petugas pemilik token yang masih berlaku, atau null. */
    private function authUser(): ?array
    {
        $token = $this->bearer();
        if ($token === '') {
            return null;
        }

        return \Config\Database::connect()->table('api_tokens a')
            ->select('u.id, u.name')
            ->join('users u', 'u.id = a.user_id')
            ->where('a.token_hash', hash('sha256', $token))
            ->where('a.expires_at >', date('Y-m-d H:i:s'))
            ->where('u.role', 'scanner')
            ->where('u.is_active', 1)
            ->get()->getRowArray();
    }
}
