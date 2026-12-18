-- Poster asli per event (opsional, diunggah EO dari form event di admin).
-- Jalankan SEKALI di database tiket_konser. Kalau kolom sudah ada, MySQL akan menolak dengan
-- "Duplicate column name", itu tidak apa-apa.
-- Sebelum file ini dijalankan, situs tetap jalan normal dan memakai poster otomatis.

ALTER TABLE events
    ADD COLUMN poster VARCHAR(255) NULL DEFAULT NULL;
