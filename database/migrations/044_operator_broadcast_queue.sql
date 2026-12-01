CREATE TABLE IF NOT EXISTS operator_newsletter_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subscription_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_operator_newsletter_token (subscription_id, expires_at, used_at),
    CONSTRAINT fk_operator_newsletter_token_subscription FOREIGN KEY (subscription_id) REFERENCES operator_newsletter_subscriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS operator_broadcasts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    message_type ENUM('feature','operational') NOT NULL,
    operational_reason VARCHAR(40) NULL,
    subject VARCHAR(180) NOT NULL,
    heading VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('queued','sending','completed','cancelled') NOT NULL DEFAULT 'queued',
    recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
    sent_count INT UNSIGNED NOT NULL DEFAULT 0,
    failed_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_by_admin_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    INDEX idx_operator_broadcast_status (status, created_at),
    CONSTRAINT fk_operator_broadcast_admin FOREIGN KEY (created_by_admin_id) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS operator_broadcast_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    broadcast_id BIGINT UNSIGNED NOT NULL,
    email_lookup_hash CHAR(64) NOT NULL,
    email_encrypted TEXT NOT NULL,
    status ENUM('pending','processing','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at DATETIME NULL,
    last_error_code VARCHAR(80) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_operator_broadcast_recipient (broadcast_id, email_lookup_hash),
    INDEX idx_operator_broadcast_queue_work (status, available_at, id),
    CONSTRAINT fk_operator_broadcast_queue_campaign FOREIGN KEY (broadcast_id) REFERENCES operator_broadcasts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
