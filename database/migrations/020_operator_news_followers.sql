ALTER TABLE stands
    ADD COLUMN IF NOT EXISTS restocked_at DATETIME NULL AFTER last_confirmed_at,
    ADD INDEX IF NOT EXISTS idx_stands_restocked (status, restocked_at);

CREATE TABLE IF NOT EXISTS operator_permissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL UNIQUE,
    email_encrypted TEXT NOT NULL,
    email_lookup_hash CHAR(64) NOT NULL,
    email_verified_at DATETIME NULL,
    verification_source ENUM('registration','legacy_confirmation','admin') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_operator_email (email_lookup_hash, email_verified_at, is_active),
    CONSTRAINT fk_operator_permission_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS operator_magic_links (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    email_lookup_hash CHAR(64) NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_operator_token_stand (stand_id, email_lookup_hash, created_at),
    INDEX idx_operator_token_expiry (expires_at, used_at),
    CONSTRAINT fk_operator_magic_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stand_news (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    body VARCHAR(1000) NOT NULL,
    image_file_name VARCHAR(190) NULL,
    image_mime_type VARCHAR(60) NULL,
    image_width INT UNSIGNED NULL,
    image_height INT UNSIGNED NULL,
    status ENUM('published','removed') NOT NULL DEFAULT 'published',
    is_automatic TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_news_public (status, published_at),
    INDEX idx_news_stand (stand_id, status, published_at),
    CONSTRAINT fk_news_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stand_followers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    email_encrypted TEXT NOT NULL,
    email_lookup_hash CHAR(64) NOT NULL,
    wants_news TINYINT(1) NOT NULL DEFAULT 1,
    wants_restock TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('pending','active','unsubscribed') NOT NULL DEFAULT 'pending',
    consent_version VARCHAR(40) NOT NULL,
    consent_text VARCHAR(500) NOT NULL,
    consent_requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME NULL,
    unsubscribed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_follower_stand_email (stand_id, email_lookup_hash),
    INDEX idx_follower_delivery (stand_id, status, wants_news, wants_restock),
    CONSTRAINT fk_follower_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS follower_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    follower_id BIGINT UNSIGNED NOT NULL,
    purpose ENUM('confirm','unsubscribe') NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_follower_token (follower_id, purpose, created_at),
    INDEX idx_follower_token_expiry (expires_at, used_at),
    CONSTRAINT fk_follower_token_follower FOREIGN KEY (follower_id) REFERENCES stand_followers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    follower_id BIGINT UNSIGNED NOT NULL,
    stand_id BIGINT UNSIGNED NOT NULL,
    news_id BIGINT UNSIGNED NULL,
    event_type ENUM('news','restock') NOT NULL,
    status ENUM('pending','processing','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
    available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    sent_at DATETIME NULL,
    last_error_code VARCHAR(80) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_notification (follower_id, event_type, news_id, available_at),
    INDEX idx_notification_work (status, available_at, id),
    CONSTRAINT fk_notification_follower FOREIGN KEY (follower_id) REFERENCES stand_followers(id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_news FOREIGN KEY (news_id) REFERENCES stand_news(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
