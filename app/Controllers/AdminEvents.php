<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

// Dilindungi filter adminauth (lihat Routes.php).
class AdminEvents extends BaseController
{
    // ---------- Event ----------

    public function create()
    {
        return view('admin/event_form', [
            'title'     => 'Buat event',
            'event'     => null,
            'locked'    => false,
            'posterAda' => $this->kolomPoster(),
        ]);
    }

    public function store()
    {
        [$data, $errors] = $this->parseEvent();
        if (! $errors) {
            [$poster, $errors] = $this->prosesPoster(null);
            if (! $errors && $poster !== false) {
                $data['poster'] = $poster;
            }
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $db = \Config\Database::connect();
        $data['slug']         = $this->uniqueSlug($data['name']);
        $data['created_by']   = (int) session('admin_id');
        $data['status']       = 'draft';
        $data['seating_type'] = 'general';
        $data['require_identity'] = 0;
        $db->table('events')->insert($data);
        $id = $db->insertID();

        return redirect()->to('/admin/events/' . $id . '/kategori')
            ->with('success', 'Event dibuat (draft). Sekarang tambahkan kategori tiket.');
    }

    public function edit(int $id)
    {
        $event = $this->findEvent($id);

        return view('admin/event_form', [
            'title'     => 'Edit event',
            'event'     => $event,
            'locked'    => true,
            'posterAda' => $this->kolomPoster(),
        ]);
    }

    public function update(int $id)
    {
        $lama = $this->findEvent($id);

        [$data, $errors] = $this->parseEvent();
        if (! $errors) {
            [$poster, $errors] = $this->prosesPoster($lama);
            if (! $errors && $poster !== false) {
                $data['poster'] = $poster;
            }
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        // slug tidak berubah supaya link event tidak rusak
        \Config\Database::connect()->table('events')->where('id', $id)->update($data);

        return redirect()->to('/admin/events/' . $id)->with('success', 'Event disimpan.');
    }

    // Terbitkan / kembalikan ke draft
    public function toggle(int $id)
    {
        $db    = \Config\Database::connect();
        $event = $this->findEvent($id);

        if ($event['status'] === 'draft') {
            $n = $db->table('ticket_types')->where('event_id', $id)->countAllResults();
            if ($n < 1) {
                return redirect()->to('/admin/events/' . $id)
                    ->with('errors', ['Tambahkan minimal satu kategori tiket sebelum menerbitkan.']);
            }
            $db->table('events')->where('id', $id)->update(['status' => 'published']);
            return redirect()->to('/admin/events/' . $id)->with('success', 'Event diterbitkan dan tampil di situs.');
        }

        if ($event['status'] === 'published') {
            $orders = $db->table('orders')->where('event_id', $id)->countAllResults();
            if ($orders > 0) {
                return redirect()->to('/admin/events/' . $id)
                    ->with('errors', ['Event sudah punya pesanan, tidak bisa dikembalikan ke draft.']);
            }
            $db->table('events')->where('id', $id)->update(['status' => 'draft']);
            return redirect()->to('/admin/events/' . $id)->with('success', 'Event dikembalikan ke draft.');
        }

        return redirect()->to('/admin/events/' . $id)
            ->with('errors', ['Status event ini tidak bisa diubah dari sini.']);
    }

    // ---------- Kategori tiket ----------

    public function types(int $id)
    {
        $event = $this->findEvent($id);
        $db    = \Config\Database::connect();

        $types = $db->query("
            SELECT tt.*,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.ticket_type_id = tt.id)
              + (SELECT COUNT(*) FROM order_holders oh WHERE oh.ticket_type_id = tt.id)
              + (SELECT COUNT(*) FROM tickets t WHERE t.ticket_type_id = tt.id)
              + (SELECT COUNT(*) FROM seats s WHERE s.ticket_type_id = tt.id) AS dipakai
            FROM ticket_types tt
            WHERE tt.event_id = ?
            ORDER BY tt.price ASC, tt.id ASC
        ", [$id])->getResultArray();

        return view('admin/types', [
            'title' => 'Kategori tiket: ' . $event['name'],
            'event' => $event,
            'types' => $types,
        ]);
    }

    public function addType(int $id)
    {
        $this->findEvent($id);

        [$data, $errors] = $this->parseType($id, null);
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data['event_id'] = $id;
        \Config\Database::connect()->table('ticket_types')->insert($data);

        return redirect()->to('/admin/events/' . $id . '/kategori')->with('success', 'Kategori ditambahkan.');
    }

    public function updateType(int $typeId)
    {
        $db   = \Config\Database::connect();
        $type = $db->table('ticket_types')->where('id', $typeId)->get()->getRowArray();
        if ($type === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = '/admin/events/' . $type['event_id'] . '/kategori';

        [$data, $errors] = $this->parseType((int) $type['event_id'], $typeId);
        if (! $errors && $data['quota'] < (int) $type['reserved_count']) {
            $errors[] = 'Kuota "' . $type['name'] . '" tidak boleh di bawah jumlah yang sudah dipesan (' . $type['reserved_count'] . ').';
        }
        if ($errors) {
            return redirect()->to($back)->with('errors', $errors);
        }

        $db->table('ticket_types')->where('id', $typeId)->update($data);

        return redirect()->to($back)->with('success', 'Kategori "' . $data['name'] . '" disimpan.');
    }

    public function deleteType(int $typeId)
    {
        $db   = \Config\Database::connect();
        $type = $db->table('ticket_types')->where('id', $typeId)->get()->getRowArray();
        if ($type === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $back = '/admin/events/' . $type['event_id'] . '/kategori';

        $dipakai = $db->table('order_items')->where('ticket_type_id', $typeId)->countAllResults()
            + $db->table('order_holders')->where('ticket_type_id', $typeId)->countAllResults()
            + $db->table('tickets')->where('ticket_type_id', $typeId)->countAllResults()
            + $db->table('seats')->where('ticket_type_id', $typeId)->countAllResults();

        if ($dipakai > 0) {
            return redirect()->to($back)->with('errors', [
                'Kategori "' . $type['name'] . '" sudah punya pesanan/tiket sehingga tidak bisa dihapus.',
            ]);
        }

        $db->table('ticket_types')->where('id', $typeId)->delete();

        return redirect()->to($back)->with('success', 'Kategori "' . $type['name'] . '" dihapus.');
    }

    // ---------- Helper ----------

    private function findEvent(int $id): array
    {
        $event = \Config\Database::connect()->table('events')->where('id', $id)->get()->getRowArray();
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $event;
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        if ($base === '') {
            $base = 'event';
        }
        $base = substr($base, 0, 200);

        $db   = \Config\Database::connect();
        $slug = $base;
        $i    = 2;
        while ($db->table('events')->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    /** @return array{0: array, 1: string[]} */
    private function parseEvent(): array
    {
        $r      = $this->request;
        $errors = [];

        $name  = trim((string) $r->getPost('name'));
        $venue = trim((string) $r->getPost('venue'));
        $city  = trim((string) $r->getPost('city'));
        $desc  = trim((string) $r->getPost('description'));
        $max   = (string) $r->getPost('max_tickets_per_user');

        if ($name === '' || mb_strlen($name) > 200) {
            $errors[] = 'Nama event wajib diisi (maksimal 200 karakter).';
        }
        if ($venue === '' || mb_strlen($venue) > 200) {
            $errors[] = 'Lokasi wajib diisi (maksimal 200 karakter).';
        }
        if (mb_strlen($city) > 100) {
            $errors[] = 'Kota maksimal 100 karakter.';
        }
        if (! ctype_digit($max) || (int) $max < 1 || (int) $max > 20) {
            $errors[] = 'Batas tiket per akun harus angka 1 sampai 20.';
        }

        $start = $this->parseDate((string) $r->getPost('starts_at'));
        $endIn = trim((string) $r->getPost('ends_at'));
        $end   = $endIn === '' ? null : $this->parseDate($endIn);
        if ($start === null) {
            $errors[] = 'Tanggal & jam mulai wajib diisi dengan benar.';
        }
        if ($endIn !== '' && $end === null) {
            $errors[] = 'Tanggal & jam selesai tidak valid.';
        }
        if ($start !== null && $end !== null && $end < $start) {
            $errors[] = 'Waktu selesai tidak boleh lebih awal dari waktu mulai.';
        }

        $data = [
            'name'                 => $name,
            'venue'                => $venue,
            'city'                 => $city === '' ? null : $city,
            'description'          => $desc === '' ? null : $desc,
            'max_tickets_per_user' => (int) $max,
            'starts_at'            => $start,
            'ends_at'              => $end,
        ];

        return [$data, $errors];
    }

    /** Apakah kolom poster sudah dibuat di tabel events (lihat poster_event.sql)? */
    private function kolomPoster(): bool
    {
        return \Config\Database::connect()->fieldExists('poster', 'events');
    }

    /**
     * Simpan poster yang diunggah (opsional).
     *
     * @return array{0: string|null|false, 1: string[]} [nama file baru | null = hapus | false = tidak berubah, galat]
     */
    private function prosesPoster(?array $lama): array
    {
        if (! $this->kolomPoster()) {
            return [false, []];
        }

        $file   = $this->request->getFile('poster');
        $hapus  = (string) $this->request->getPost('hapus_poster') === '1';
        $dir    = FCPATH . 'uploads/posters';
        $hapusFile = static function (?array $e) use ($dir): void {
            $f = (string) ($e['poster'] ?? '');
            if ($f !== '' && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $f) && is_file($dir . '/' . $f)) {
                @unlink($dir . '/' . $f);
            }
        };

        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid()) {
                return [false, ['Poster gagal diunggah. Pastikan ukurannya maksimal 2 MB.']];
            }
            if ($file->getSize() > 2 * 1024 * 1024) {
                return [false, ['Ukuran poster maksimal 2 MB.']];
            }
            $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()] ?? null;
            if ($ekstensi === null || @getimagesize($file->getTempName()) === false) {
                return [false, ['Poster harus berupa gambar JPG, PNG, atau WebP.']];
            }
            if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
                return [false, ['Folder poster tidak bisa dibuat. Periksa izin folder public/uploads.']];
            }

            $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;
            $file->move($dir, $nama);
            if ($lama !== null) {
                $hapusFile($lama);
            }

            return [$nama, []];
        }

        if ($hapus && $lama !== null && ! empty($lama['poster'])) {
            $hapusFile($lama);

            return [null, []];
        }

        return [false, []];
    }

    private function parseDate(string $v): ?string
    {
        $d = \DateTime::createFromFormat('Y-m-d\TH:i', trim($v));
        return $d ? $d->format('Y-m-d H:i:00') : null;
    }

    /** @return array{0: array, 1: string[]} */
    private function parseType(int $eventId, ?int $selfId): array
    {
        $r      = $this->request;
        $errors = [];

        $name  = trim((string) $r->getPost('name'));
        $price = preg_replace('/[.\s]/', '', (string) $r->getPost('price')); // "150.000" -> "150000"
        $quota = (string) $r->getPost('quota');
        $desc  = trim((string) $r->getPost('description'));

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Nama kategori wajib diisi (maksimal 100 karakter).';
        }
        if (! ctype_digit($price) || (int) $price > 100000000) {
            $errors[] = 'Harga harus angka 0 sampai 100.000.000.';
        }
        if (! ctype_digit($quota) || (int) $quota < 1 || (int) $quota > 100000) {
            $errors[] = 'Kuota harus angka 1 sampai 100.000.';
        }
        if (mb_strlen($desc) > 255) {
            $errors[] = 'Keterangan maksimal 255 karakter.';
        }

        if ($name !== '') {
            $b = \Config\Database::connect()->table('ticket_types')
                ->where('event_id', $eventId)->where('name', $name);
            if ($selfId !== null) {
                $b->where('id !=', $selfId);
            }
            if ($b->countAllResults() > 0) {
                $errors[] = 'Sudah ada kategori bernama "' . $name . '" di event ini.';
            }
        }

        $data = [
            'name'        => $name,
            'price'       => ctype_digit($price) ? (int) $price : 0,
            'quota'       => ctype_digit($quota) ? (int) $quota : 0,
            'description' => $desc === '' ? null : $desc,
        ];

        return [$data, $errors];
    }
}
