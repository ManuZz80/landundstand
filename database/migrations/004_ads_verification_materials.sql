ALTER TABLE stands
    ADD COLUMN IF NOT EXISTS verification_status ENUM('not_verified','submitted','in_review','verified','rejected','revoked','resubmission_requested') NOT NULL DEFAULT 'not_verified' AFTER last_confirmed_at,
    ADD COLUMN IF NOT EXISTS verified_at DATETIME NULL AFTER verification_status,
    ADD COLUMN IF NOT EXISTS verification_reviewed_by BIGINT UNSIGNED NULL AFTER verified_at;

CREATE TABLE IF NOT EXISTS verification_access_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_verification_token_stand (stand_id, created_at),
    CONSTRAINT fk_verification_token_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stand_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    proof_file_name VARCHAR(190) NOT NULL,
    proof_mime_type VARCHAR(60) NOT NULL,
    proof_width INT UNSIGNED NOT NULL,
    proof_height INT UNSIGNED NOT NULL,
    proof_sha256 CHAR(64) NOT NULL,
    stand_latitude DECIMAL(10,7) NOT NULL,
    stand_longitude DECIMAL(10,7) NOT NULL,
    status ENUM('submitted','in_review','verified','rejected','revoked','resubmission_requested') NOT NULL DEFAULT 'submitted',
    reviewer_id BIGINT UNSIGNED NULL,
    reviewer_notes TEXT NULL,
    reviewed_at DATETIME NULL,
    verified_at DATETIME NULL,
    purge_after DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_verification_status (status, created_at),
    INDEX idx_verification_stand (stand_id, created_at),
    CONSTRAINT fk_verification_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_verification_reviewer FOREIGN KEY (reviewer_id) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS verification_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    verification_id BIGINT UNSIGNED NOT NULL,
    old_status VARCHAR(40) NULL,
    new_status VARCHAR(40) NOT NULL,
    actor_type VARCHAR(40) NOT NULL,
    actor_id BIGINT UNSIGNED NULL,
    note VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_verification_history (verification_id, created_at),
    CONSTRAINT fk_verification_history_record FOREIGN KEY (verification_id) REFERENCES stand_verifications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (setting_key, setting_value) VALUES
('ads_desktop_slot_1', ''),
('ads_desktop_slot_2', ''),
('ads_desktop_slot_1_enabled', '1'),
('ads_desktop_slot_2_enabled', '1'),
('verification_proof_retention_days', '180')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

UPDATE settings
SET setting_value = (SELECT legacy.setting_value FROM (SELECT setting_value FROM settings WHERE setting_key = 'ads_desktop_slot' LIMIT 1) legacy)
WHERE setting_key = 'ads_desktop_slot_1'
  AND setting_value = ''
  AND EXISTS (SELECT 1 FROM (SELECT setting_value FROM settings WHERE setting_key = 'ads_desktop_slot' AND setting_value <> '') current_legacy);
