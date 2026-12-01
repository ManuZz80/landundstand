CREATE TABLE IF NOT EXISTS email_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    message_key CHAR(64) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    scheduled_at DATETIME NULL,
    attempted_at DATETIME NULL,
    accepted_at DATETIME NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    recipient VARCHAR(254) NOT NULL,
    recipient_role VARCHAR(10) NOT NULL DEFAULT 'to',
    subject VARCHAR(255) NOT NULL,
    category VARCHAR(80) NOT NULL,
    reason VARCHAR(255) NOT NULL,
    source VARCHAR(190) NOT NULL,
    trigger_type VARCHAR(20) NOT NULL DEFAULT 'automatic',
    stand_id BIGINT UNSIGNED NULL,
    campaign_id BIGINT UNSIGNED NULL,
    queue_type VARCHAR(80) NULL,
    queue_id VARCHAR(80) NULL,
    status VARCHAR(30) NOT NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    error_code VARCHAR(80) NULL,
    error_message VARCHAR(255) NULL,
    INDEX idx_email_created (created_at, id),
    INDEX idx_email_status (status, created_at, id),
    INDEX idx_email_category (category, created_at, id),
    INDEX idx_email_recipient (recipient, created_at),
    INDEX idx_email_campaign (campaign_id, id),
    INDEX idx_email_queue (queue_type, queue_id),
    INDEX idx_email_retention (updated_at, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_history_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    history_id BIGINT UNSIGNED NOT NULL,
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at DATETIME NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'processing',
    error_code VARCHAR(80) NULL,
    error_message VARCHAR(255) NULL,
    INDEX idx_email_attempt (history_id, id),
    CONSTRAINT fk_email_attempt FOREIGN KEY (history_id) REFERENCES email_history(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_history_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    history_id BIGINT UNSIGNED NOT NULL,
    occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(30) NOT NULL,
    INDEX idx_email_event (history_id, id),
    CONSTRAINT fk_email_event FOREIGN KEY (history_id) REFERENCES email_history(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_cron_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    script VARCHAR(100) NOT NULL,
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at DATETIME NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'running',
    processed INT UNSIGNED NOT NULL DEFAULT 0,
    accepted INT UNSIGNED NOT NULL DEFAULT 0,
    failed INT UNSIGNED NOT NULL DEFAULT 0,
    error_code VARCHAR(80) NULL,
    error_message VARCHAR(255) NULL,
    INDEX idx_email_cron (script, id),
    INDEX idx_email_cron_retention (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
