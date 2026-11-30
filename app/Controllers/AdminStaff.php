<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

// Kelola akun petugas gate dan penugasannya ke event (hanya admin, lewat filter adminauth)
class AdminStaff extends BaseController
{
    public function index()
    {
        $staff = \Config\Database::connect()->query("
            SELECT u.id, u.name, u.email, u.is_active,
                (SELECT COUNT(*) FROM event_staff es WHERE es.user_id = u.id) AS jml_event
            FROM users u
            WHERE u.role = 'scanner'
            ORDER BY u.name
        ")->getResultArray();

        return view('admin/staff', ['title' => 'Petugas', 'staff' => $staff]);
    }

    public function store()
    {
        $name     = trim((string) $this->request->getPost('name'));
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 120) {
            $errors[] = 'Nama wajib diisi (maksimal 120 karakter).';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors[] = 'Email tidak valid.';
        }
        $errors = array_merge($errors, $this->checkPassword($password, true));

        $db = \Config\Database::connect();
        if (! $errors && $db->table('users')->where('email', $email)->countAllResults() > 0) {
            $errors[] = 'Email sudah terdaftar.';
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $db->table('users')->insert([
            'role'          => 'scanner',
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'is_active'     => 1,
        ]);

        return redirect()->to('/admin/petugas/' . $db->insertID())
            ->with('success', 'Petugas dibuat. Sekarang tugaskan ke event di bawah.');
    }

    public function show(int $id)
    {
        $staff = $this->findStaff($id);
        $db    = \Config\Database::connect();

        $assigned = $db->query("
            SELECT e.id, e.name, e.starts_at, e.status, es.gate
            FROM event_staff es JOIN events e ON e.id = es.event_id
            WHERE es.user_id = ?
            ORDER BY e.starts_at DESC
        ", [$id])->getResultArray();

        $available = $db->query("
            SELECT e.id, e.name, e.starts_at, e.status
            FROM events e
            WHERE e.status IN ('draft', 'published')
              AND e.id NOT IN (SELECT event_id FROM event_staff WHERE user_id = ?)
            ORDER BY e.starts_at DESC
        ", [$id])->getResultArray();

        return view('admin/staff_detail', [
            'title'     => 'Petugas: ' . $staff['name'],
            'staff'     => $staff,
            'assigned'  => $assigned,
            'available' => $available,
        ]);
    }

    public function update(int $id)
    {
        $this->findStaff($id);

        $name     = trim((string) $this->request->getPost('name'));
        $active   = $this->request->getPost('is_active') === '1' ? 1 : 0;
        $password = (string) $this->request->getPost('password');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 120) {
            $errors[] = 'Nama wajib diisi (maksimal 120 karakter).';
        }
        if ($password !== '') {
            $errors = array_merge($errors, $this->checkPassword($password, false));
        }
        if ($errors) {
            return redirect()->to('/admin/petugas/' . $id)->with('errors', $errors);
        }

        $data = ['name' => $name, 'is_active' => $active];
        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $db = \Config\Database::connect();
        $db->table('users')->where('id', $id)->update($data);

        // Password diganti atau akun dinonaktifkan: paksa login ulang di semua HP
        if ($password !== '' || $active === 0) {
            $db->table('api_tokens')->where('user_id', $id)->delete();
        }

        return redirect()->to('/admin/petugas/' . $id)->with('success', 'Data petugas disimpan.');
    }

    // Tugaskan ke event, atau ubah gate jika sudah ditugaskan
    public function assign(int $id)
    {
        $this->findStaff($id);
        $db      = \Config\Database::connect();
        $eventId = (int) $this->request->getPost('event_id');
        $gate    = trim((string) $this->request->getPost('gate'));
        $back    = '/admin/petugas/' . $id;

        if (mb_strlen($gate) > 50) {
            return redirect()->to($back)->with('errors', ['Nama gate maksimal 50 karakter.']);
        }
        if ($db->table('events')->where('id', $eventId)->countAllResults() < 1) {
            return redirect()->to($back)->with('errors', ['Pilih event yang valid.']);
        }

        $gate  = $gate === '' ? null : $gate;
        $exist = $db->table('event_staff')->where('event_id', $eventId)->where('user_id', $id)->countAllResults();
        if ($exist > 0) {
            $db->table('event_staff')->where('event_id', $eventId)->where('user_id', $id)->update(['gate' => $gate]);
        } else {
            $db->table('event_staff')->insert(['event_id' => $eventId, 'user_id' => $id, 'gate' => $gate]);
        }

        return redirect()->to($back)->with('success', 'Penugasan disimpan.');
    }

    public function unassign(int $id, int $eventId)
    {
        $this->findStaff($id);
        \Config\Database::connect()->table('event_staff')
            ->where('event_id', $eventId)->where('user_id', $id)->delete();

        return redirect()->to('/admin/petugas/' . $id)->with('success', 'Penugasan dihapus.');
    }

    // ---------- Helper ----------

    private function findStaff(int $id): array
    {
        $row = \Config\Database::connect()->table('users')
            ->where('id', $id)->where('role', 'scanner')->get()->getRowArray();
        if ($row === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $row;
    }

    /** @return string[] */
    private function checkPassword(string $p, bool $required): array
    {
        if ($p === '' && $required) {
            return ['Password wajib diisi.'];
        }
        // bcrypt hanya membaca 72 byte pertama
        if (strlen($p) < 8 || strlen($p) > 72) {
            return ['Password harus 8 sampai 72 karakter.'];
        }
        return [];
    }
}
