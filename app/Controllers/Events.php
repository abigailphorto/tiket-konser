<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketTypeModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Events extends BaseController
{
    public function index()
    {
        $semua = (new EventModel())->getPublished();

        $q    = trim((string) $this->request->getGet('q'));
        $kota = trim((string) $this->request->getGet('kota'));
        $tgl  = trim((string) $this->request->getGet('tgl'));
        $tglOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) === 1 && strtotime($tgl) !== false;

        // Daftar kota untuk chip filter (dari event yang terbit)
        $daftarKota = [];
        foreach ($semua as $e) {
            $k = trim((string) ($e['city'] ?? ''));
            if ($k !== '') {
                $daftarKota[mb_strtolower($k)] = $k;
            }
        }
        natcasesort($daftarKota);

        // Filter ringan di PHP: jumlah event satu EO kecil, dan tidak menyentuh struktur database
        $events = array_values(array_filter($semua, static function (array $e) use ($q, $kota, $tgl, $tglOk) {
            if ($q !== '') {
                $gudang = ($e['name'] ?? '') . ' ' . ($e['venue'] ?? '') . ' ' . ($e['city'] ?? '');
                if (mb_stripos($gudang, $q) === false) {
                    return false;
                }
            }
            if ($kota !== '' && mb_strtolower((string) ($e['city'] ?? '')) !== mb_strtolower($kota)) {
                return false;
            }
            if ($tglOk && date('Y-m-d', strtotime((string) $e['starts_at'])) < $tgl) {
                return false;
            }

            return true;
        }));

        // Event unggulan di hero: yang paling dekat dan belum lewat, kalau tidak ada ambil yang pertama
        $unggulan = null;
        $sekarang = time();
        foreach ($semua as $e) {
            if (strtotime((string) $e['starts_at']) >= $sekarang) {
                $unggulan = $e;
                break;
            }
        }
        $unggulan ??= $semua[0] ?? null;

        return view('events/index', [
            'events'     => $events,
            'jumlahAll'  => count($semua),
            'unggulan'   => $unggulan,
            'daftarKota' => array_values($daftarKota),
            'q'          => $q,
            'kota'       => $kota,
            'tgl'        => $tglOk ? $tgl : '',
        ]);
    }

    public function show(string $slug)
    {
        $event = (new EventModel())->findPublishedBySlug($slug);

        if ($event === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ticketTypes = (new TicketTypeModel())->getByEvent((int) $event['id']);

        return view('events/show', [
            'event'       => $event,
            'ticketTypes' => $ticketTypes,
        ]);
    }
}
