CREATE TABLE IF NOT EXISTS duplicate_submission_cases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    candidate_stand_id BIGINT UNSIGNED NOT NULL,
    existing_stand_id BIGINT UNSIGNED NULL,
    token_hash CHAR(64) NULL UNIQUE,
    status ENUM('pending','correct_existing','keep_both','discard') NOT NULL DEFAULT 'pending',
    explanation_encrypted TEXT NULL,
    expires_at DATETIME NOT NULL,
    decided_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_duplicate_candidate (candidate_stand_id),
    INDEX idx_duplicate_pending (status, expires_at),
    INDEX idx_duplicate_existing (existing_stand_id, status),
    CONSTRAINT fk_duplicate_candidate FOREIGN KEY (candidate_stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_duplicate_existing FOREIGN KEY (existing_stand_id) REFERENCES stands(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
