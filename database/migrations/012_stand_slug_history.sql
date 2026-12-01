CREATE TABLE IF NOT EXISTS stand_slug_aliases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_stand_slug_aliases_stand (stand_id),
    CONSTRAINT fk_stand_slug_alias_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
