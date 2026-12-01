CREATE TABLE IF NOT EXISTS operator_newsletter_notice_acknowledgements (
    email_lookup_hash CHAR(64) PRIMARY KEY,
    acknowledged_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
