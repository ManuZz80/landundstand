ALTER TABLE operator_permissions
    ADD COLUMN IF NOT EXISTS role ENUM('owner','co_operator') NOT NULL DEFAULT 'owner' AFTER stand_id;

ALTER TABLE operator_permissions
    MODIFY verification_source ENUM('registration','legacy_confirmation','admin','invitation') NOT NULL;

ALTER TABLE operator_permissions
    DROP INDEX IF EXISTS stand_id,
    ADD UNIQUE INDEX IF NOT EXISTS uq_operator_permission_role (stand_id, role),
    ADD UNIQUE INDEX IF NOT EXISTS uq_operator_permission_email (stand_id, email_lookup_hash);

CREATE TABLE IF NOT EXISTS operator_invitations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    confirmed_at DATETIME NULL,
    revoked_at DATETIME NULL,
    invited_by_type ENUM('owner','admin','registration') NOT NULL,
    invited_by_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_operator_invitation_permission (permission_id, created_at),
    INDEX idx_operator_invitation_expiry (expires_at, confirmed_at, revoked_at),
    CONSTRAINT fk_operator_invitation_permission FOREIGN KEY (permission_id) REFERENCES operator_permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
