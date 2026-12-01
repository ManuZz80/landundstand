CREATE TABLE IF NOT EXISTS bulk_import_access_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_lookup_hash CHAR(64) NOT NULL,
    requested_from_stand_id BIGINT UNSIGNED NOT NULL,
    status ENUM('requested','approved','rejected') NOT NULL DEFAULT 'requested',
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME NULL,
    decided_by_admin_id BIGINT UNSIGNED NULL,
    UNIQUE KEY uq_bulk_import_access_email (email_lookup_hash),
    INDEX idx_bulk_import_access_status (status, requested_at),
    CONSTRAINT fk_bulk_import_access_stand FOREIGN KEY (requested_from_stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_bulk_import_access_admin FOREIGN KEY (decided_by_admin_id) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bulk_import_batches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_lookup_hash CHAR(64) NOT NULL,
    source_type ENUM('csv','json','xlsx','website') NOT NULL,
    original_name VARCHAR(255) NULL,
    stored_file_name VARCHAR(255) NULL,
    source_url VARCHAR(1000) NULL,
    status ENUM('submitted','in_review','completed','rejected') NOT NULL DEFAULT 'submitted',
    row_count INT UNSIGNED NOT NULL DEFAULT 0,
    preview_json MEDIUMTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by_admin_id BIGINT UNSIGNED NULL,
    INDEX idx_bulk_import_batches_operator (email_lookup_hash, created_at),
    INDEX idx_bulk_import_batches_status (status, created_at),
    CONSTRAINT fk_bulk_import_batch_admin FOREIGN KEY (reviewed_by_admin_id) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
