CREATE TABLE IF NOT EXISTS privacy_retention_reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_type VARCHAR(60) NOT NULL,
    subject_id BIGINT UNSIGNED NOT NULL,
    retention_rule VARCHAR(120) NOT NULL,
    status ENUM('pending','completed','dismissed') NOT NULL DEFAULT 'pending',
    due_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    UNIQUE KEY uq_privacy_retention_subject (subject_type, subject_id, retention_rule),
    INDEX idx_privacy_retention_pending (status, due_at),
    CONSTRAINT fk_privacy_retention_admin FOREIGN KEY (reviewed_by) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (setting_key, setting_value) VALUES
('privacy_server_log_retention_days', '180'),
('privacy_unconfirmed_stand_retention_days', '30'),
('privacy_rejected_stand_retention_days', '30'),
('privacy_removed_proof_retention_days', '14'),
('privacy_contact_retention_days', '90'),
('privacy_moderation_retention_days', '365'),
('privacy_matomo_raw_retention_days', '180'),
('privacy_matomo_report_retention_days', '730'),
('privacy_consent_retention_days', '180'),
('privacy_backup_retention_days', '30')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
