-- Tautan baca-saja untuk klien EO (dashboard live tanpa login).
-- Jalankan sekali di database tiket-konser (phpMyAdmin / HeidiSQL / mysql CLI).
CREATE TABLE IF NOT EXISTS event_share_links (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id       BIGINT UNSIGNED NOT NULL,
    token          CHAR(40)     NOT NULL,
    label          VARCHAR(100) NOT NULL,
    show_names     TINYINT(1)   NOT NULL DEFAULT 0,
    show_revenue   TINYINT(1)   NOT NULL DEFAULT 0,
    created_by     BIGINT UNSIGNED NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_viewed_at DATETIME     NULL,
    revoked_at     DATETIME     NULL,
    UNIQUE KEY uq_share_token (token),
    KEY idx_share_event (event_id),
    CONSTRAINT fk_share_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;
