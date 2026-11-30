-- Riwayat download QR tiket oleh pembeli (untuk audit EO bila sewaktu-waktu dibutuhkan).
-- Jalankan sekali di database tiket-konser (phpMyAdmin / HeidiSQL / mysql CLI).
-- Satu baris = satu kali pembeli menekan "Download QR".
CREATE TABLE IF NOT EXISTS ticket_downloads (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_id     BIGINT UNSIGNED NOT NULL,
    user_id       BIGINT UNSIGNED NULL,
    downloaded_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip_address    VARCHAR(45)  NULL,
    device_info   VARCHAR(200) NULL,
    KEY idx_dl_ticket (ticket_id, downloaded_at)
) ENGINE=InnoDB;
