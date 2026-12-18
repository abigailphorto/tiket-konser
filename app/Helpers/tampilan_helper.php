<?php

/**
 * Helper tampilan: format tanggal/rupiah berbahasa Indonesia dan ikon SVG.
 * Dipakai di view lewat helper('tampilan').
 */

if (! function_exists('rupiah')) {
    function rupiah($angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}

if (! function_exists('tgl_id')) {
    /**
     * Contoh: "Sabtu, 12 Des 2026, 19:00 WIB"
     */
    function tgl_id(?string $waktu, bool $jam = true, bool $hari = true): string
    {
        if (empty($waktu) || ($ts = strtotime($waktu)) === false) {
            return '-';
        }

        $namaHari  = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $namaBulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $teks = date('j', $ts) . ' ' . $namaBulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        if ($hari) {
            $teks = $namaHari[(int) date('N', $ts)] . ', ' . $teks;
        }
        if ($jam) {
            $teks .= ', ' . date('H:i', $ts) . ' WIB';
        }

        return $teks;
    }
}

if (! function_exists('tgl_lencana')) {
    /**
     * Potongan tanggal untuk lencana di poster: ['12', 'DES'].
     */
    function tgl_lencana(?string $waktu): array
    {
        $ts = $waktu ? strtotime($waktu) : false;
        if ($ts === false) {
            return ['-', ''];
        }
        $namaBulan = [1 => 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];

        return [date('j', $ts), $namaBulan[(int) date('n', $ts)]];
    }
}

if (! function_exists('poster_kelas')) {
    /**
     * Pilih salah satu dari 6 warna poster secara konsisten berdasarkan slug.
     */
    function poster_kelas(string $seed): string
    {
        return 'poster-' . (abs(crc32($seed)) % 6);
    }
}

if (! function_exists('ikon')) {
    /**
     * Ikon SVG sederhana (dekoratif, disembunyikan dari pembaca layar).
     */
    function ikon(string $nama, int $ukuran = 18): string
    {
        $path = [
            'pin'      => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
            'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M8 3v4M16 3v4M3.5 10h17"/>',
            'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'ticket'   => '<path d="M3 8.5A1.5 1.5 0 0 1 4.5 7h15A1.5 1.5 0 0 1 21 8.5V10a2 2 0 0 0 0 4v1.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 15.5V14a2 2 0 0 0 0-4z"/><path d="M14 7v10" stroke-dasharray="2 2"/>',
            'music'    => '<path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>',
            'user'     => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/>',
            'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
            'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'back'     => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'download' => '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
            'grid'     => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
            'users'    => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6M18 14.8c1.8.7 3 2.4 3 5.2"/>',
            'plus'     => '<path d="M12 5v14M5 12h14"/>',
            'chart'    => '<path d="M3 20h18M6 20v-8M11 20V5M16 20v-5"/>',
            'share'    => '<circle cx="18" cy="5.5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="18.5" r="2.5"/><path d="M8.2 10.8l7.6-4M8.2 13.2l7.6 4"/>',
            'live'     => '<circle cx="12" cy="12" r="2"/><path d="M7.8 7.8a6 6 0 0 0 0 8.4M16.2 7.8a6 6 0 0 1 0 8.4M4.9 4.9a10 10 0 0 0 0 14.2M19.1 4.9a10 10 0 0 1 0 14.2"/>',
            'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
            'tag'      => '<path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.5" cy="8.5" r="1.2"/>',
            'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
            'logout'   => '<path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4M16 8l4 4-4 4M20 12H9"/>',
            'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'eye'      => '<path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'phone'    => '<rect x="7" y="3" width="10" height="18" rx="2.5"/><path d="M11 17.5h2"/>',
            'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
            'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
            'minus'    => '<path d="M5 12h14"/>',
            'home'     => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        ][$nama] ?? '';

        return '<svg class="ikon" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" '
            . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" '
            . 'aria-hidden="true" focusable="false">' . $path . '</svg>';
    }
}

if (! function_exists('tgl_singkat')) {
    /**
     * Contoh: "Sab, 9 Jan · 16.00" (untuk daftar yang sempit di HP).
     */
    function tgl_singkat(?string $waktu): string
    {
        if (empty($waktu) || ($ts = strtotime($waktu)) === false) {
            return '-';
        }

        $hari  = [1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return $hari[(int) date('N', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' · ' . date('H.i', $ts);
    }
}

if (! function_exists('poster_varian')) {
    /**
     * Pilih salah satu dari 3 varian poster bawaan (oranye, hitam, oranye muda)
     * secara konsisten berdasarkan nama event.
     */
    function poster_varian(string $seed): int
    {
        return abs(crc32($seed)) % 3;
    }
}

if (! function_exists('poster_url')) {
    /**
     * Alamat gambar poster unggahan EO, atau null bila belum ada
     * (atau kolom poster belum dibuat di database).
     */
    function poster_url(array $event): ?string
    {
        $f = (string) ($event['poster'] ?? '');
        if ($f === '' || ! preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $f)) {
            return null;
        }

        return is_file(FCPATH . 'uploads/posters/' . $f) ? '/uploads/posters/' . $f : null;
    }
}
