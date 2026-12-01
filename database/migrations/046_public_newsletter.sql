CREATE TABLE IF NOT EXISTS public_newsletter_subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_encrypted TEXT NOT NULL,
    email_lookup_hash CHAR(64) NOT NULL,
    status ENUM('pending','active','unsubscribed') NOT NULL DEFAULT 'pending',
    consent_version VARCHAR(40) NOT NULL,
    consent_text VARCHAR(500) NOT NULL,
    consent_source VARCHAR(40) NOT NULL,
    consent_requested_at DATETIME NOT NULL,
    confirmed_at DATETIME NULL,
    unsubscribed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_public_newsletter_email (email_lookup_hash),
    INDEX idx_public_newsletter_delivery (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS public_newsletter_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subscription_id BIGINT UNSIGNED NOT NULL,
    purpose ENUM('confirm','unsubscribe') NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_public_newsletter_token (subscription_id, purpose, expires_at, used_at),
    CONSTRAINT fk_public_newsletter_token_subscription FOREIGN KEY (subscription_id) REFERENCES public_newsletter_subscriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE operator_broadcasts
    MODIFY COLUMN message_type ENUM('feature','operational','general') NOT NULL;
