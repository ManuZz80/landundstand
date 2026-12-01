ALTER TABLE operator_magic_links
    ADD COLUMN IF NOT EXISTS newsletter_opt_in TINYINT(1) NOT NULL DEFAULT 0 AFTER used_at,
    ADD COLUMN IF NOT EXISTS newsletter_consent_version VARCHAR(40) NULL AFTER newsletter_opt_in,
    ADD COLUMN IF NOT EXISTS newsletter_consent_text VARCHAR(500) NULL AFTER newsletter_consent_version,
    ADD COLUMN IF NOT EXISTS newsletter_consent_source VARCHAR(40) NULL AFTER newsletter_consent_text;

CREATE TABLE IF NOT EXISTS operator_newsletter_subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_encrypted TEXT NOT NULL,
    email_lookup_hash CHAR(64) NOT NULL,
    status ENUM('active','unsubscribed') NOT NULL DEFAULT 'active',
    consent_version VARCHAR(40) NOT NULL,
    consent_text VARCHAR(500) NOT NULL,
    consent_source VARCHAR(40) NOT NULL,
    consented_at DATETIME NOT NULL,
    unsubscribed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_operator_newsletter_email (email_lookup_hash),
    INDEX idx_operator_newsletter_delivery (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
