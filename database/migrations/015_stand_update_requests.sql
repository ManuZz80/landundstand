CREATE TABLE IF NOT EXISTS stand_update_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    requester_role ENUM('operator','visitor') NOT NULL,
    requester_name_encrypted TEXT NOT NULL,
    requester_email_encrypted TEXT NOT NULL,
    operator_email_matched TINYINT(1) NOT NULL DEFAULT 0,
    proposed_changes_encrypted MEDIUMTEXT NOT NULL,
    reason_encrypted TEXT NOT NULL,
    egg_confirmation_requested TINYINT(1) NOT NULL DEFAULT 0,
    egg_statement_version VARCHAR(40) NULL,
    egg_statement_text TEXT NULL,
    egg_confirmed_at DATETIME NULL,
    status ENUM('awaiting_email','admin_review','approved','rejected') NOT NULL,
    email_confirmed_at DATETIME NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    review_reason VARCHAR(500) NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_stand_update_stand (stand_id, status, created_at),
    INDEX idx_stand_update_status (status, created_at),
    CONSTRAINT fk_stand_update_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_stand_update_reviewer FOREIGN KEY (reviewed_by) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stand_update_confirmation_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    update_request_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    confirmed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_stand_update_token_request (update_request_id, created_at),
    CONSTRAINT fk_stand_update_token_request FOREIGN KEY (update_request_id) REFERENCES stand_update_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stand_update_photos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    update_request_id BIGINT UNSIGNED NOT NULL,
    file_name VARCHAR(190) NOT NULL,
    mime_type VARCHAR(60) NOT NULL,
    width INT UNSIGNED NOT NULL,
    height INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_stand_update_photo_request (update_request_id, created_at),
    CONSTRAINT fk_stand_update_photo_request FOREIGN KEY (update_request_id) REFERENCES stand_update_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
