<?php

namespace App\Controllers;

use App\Libraries\EventStats;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Tampilan baca-saja untuk klien EO lewat tautan rahasia (tanpa login).
 * Tautan bisa dicabut kapan saja dari admin. Nama peserta disingkat jadi inisial
 * dan pendapatan disembunyikan, kecuali EO mengizinkannya saat membuat tautan.
 */
class Klien extends BaseController
{
    /** @return array{0: array, 1: array} [tautan, event] */
    private function cari(string $token): array
    {
        if (preg_match('/^[0-9a-f]{40}$/', $token) !== 1) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();
        try {
            $link = $db->table('event_share_links')->where('token', $token)->where('revoked_at', null)->get()->getRowArray();
        } catch (\Throwable $e) {
            $link = null;
        }
        if ($link === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $event = $db->table('events')->where('id', (int) $link['event_id'])->get()->getRowArray();
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return [$link, $event];
    }

    public function dashboard(string $token)
    {
        [$link, $event] = $this->cari($token);

        \Config\Database::connect()->table('event_share_links')
            ->where('id', (int) $link['id'])->update(['last_viewed_at' => date('Y-m-d H:i:s')]);

        return $this->response
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(view('klien/dashboard', [
                'event'   => $event,
                'link'    => $link,
                'dataUrl' => '/klien/' . $token . '/data',
            ]));
    }

    public function data(string $token): ResponseInterface
    {
        [$link, $event] = $this->cari($token);

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setJSON((new EventStats())->snapshot((int) $event['id'], [
                'nama'       => (int) $link['show_names'] === 1,
                'pendapatan' => (int) $link['show_revenue'] === 1,
                'petugas'    => false,
            ]));
    }
}
