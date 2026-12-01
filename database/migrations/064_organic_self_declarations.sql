CREATE TABLE IF NOT EXISTS organic_certifications (
    stand_id BIGINT UNSIGNED PRIMARY KEY,
    is_declared TINYINT(1) NOT NULL DEFAULT 0,
    certified_company VARCHAR(190) NULL,
    control_body_code VARCHAR(50) NULL,
    control_body VARCHAR(190) NULL,
    certificate_number VARCHAR(190) NULL,
    valid_until DATE NULL,
    certificate_url VARCHAR(1000) NULL,
    certified_products TEXT NULL,
    admin_blocked TINYINT(1) NOT NULL DEFAULT 0,
    admin_blocked_at DATETIME NULL,
    admin_blocked_by BIGINT UNSIGNED NULL,
    admin_block_reason VARCHAR(500) NULL,
    confirmed_at DATETIME NULL,
    confirmed_by_permission_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_organic_public (is_declared, admin_blocked, valid_until),
    CONSTRAINT fk_organic_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_organic_blocked_by FOREIGN KEY (admin_blocked_by) REFERENCES administrators(id) ON DELETE SET NULL,
    CONSTRAINT fk_organic_confirmed_permission FOREIGN KEY (confirmed_by_permission_id) REFERENCES operator_permissions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS organic_certification_confirmations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    operator_permission_id BIGINT UNSIGNED NULL,
    operator_email_lookup_hash CHAR(64) NOT NULL,
    statement_version VARCHAR(40) NOT NULL,
    statement_text TEXT NOT NULL,
    declaration_snapshot JSON NOT NULL,
    confirmed_at DATETIME NOT NULL,
    INDEX idx_organic_confirmation_stand (stand_id, confirmed_at),
    CONSTRAINT fk_organic_confirmation_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_organic_confirmation_permission FOREIGN KEY (operator_permission_id) REFERENCES operator_permissions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS organic_certification_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    action ENUM('operator_saved','operator_disabled','admin_blocked','admin_unblocked') NOT NULL,
    actor_type ENUM('operator','admin') NOT NULL,
    actor_id BIGINT UNSIGNED NULL,
    reason VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_organic_history_stand (stand_id, created_at),
    CONSTRAINT fk_organic_history_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reports
    MODIFY report_type ENUM('correction','not_present','complaint','illegal_content','privacy','copyright','deletion','organic_info') NOT NULL;
