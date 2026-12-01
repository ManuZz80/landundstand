ALTER TABLE email_history
    ADD COLUMN IF NOT EXISTS provider VARCHAR(32) NULL AFTER recipient_role,
    ADD COLUMN IF NOT EXISTS provider_message_id VARCHAR(255) NULL AFTER provider,
    ADD COLUMN IF NOT EXISTS delivered_at DATETIME NULL AFTER accepted_at,
    ADD COLUMN IF NOT EXISTS delayed_at DATETIME NULL AFTER delivered_at,
    ADD COLUMN IF NOT EXISTS bounced_at DATETIME NULL AFTER delayed_at,
    ADD COLUMN IF NOT EXISTS complained_at DATETIME NULL AFTER bounced_at,
    ADD COLUMN IF NOT EXISTS rejected_at DATETIME NULL AFTER complained_at,
    ADD INDEX IF NOT EXISTS idx_email_provider_message (provider_message_id);

CREATE TABLE IF NOT EXISTS email_provider_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_key CHAR(64) NOT NULL UNIQUE,
    provider_message_id VARCHAR(255) NOT NULL,
    event_type VARCHAR(32) NOT NULL,
    occurred_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_provider_event_message (provider_message_id, id),
    INDEX idx_provider_event_retention (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
