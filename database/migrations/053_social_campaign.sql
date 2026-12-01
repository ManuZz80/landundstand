CREATE TABLE IF NOT EXISTS operator_feature_notices (
    email_lookup_hash CHAR(64) NOT NULL,
    feature_key VARCHAR(64) NOT NULL,
    acknowledged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (email_lookup_hash, feature_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS social_campaign_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign VARCHAR(64) NOT NULL,
    stand_id BIGINT UNSIGNED NOT NULL,
    actor_key CHAR(64) NOT NULL,
    template_id VARCHAR(64) NULL,
    channel VARCHAR(32) NULL,
    action VARCHAR(32) NOT NULL,
    image_kind VARCHAR(16) NULL,
    event_key CHAR(64) NOT NULL UNIQUE,
    draft_key CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX campaign_time (campaign, created_at),
    INDEX campaign_actor (campaign, actor_key, created_at),
    INDEX stand_time (stand_id, created_at),
    INDEX campaign_draft (draft_key, action),
    CONSTRAINT social_event_stand_fk FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS social_campaign_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    actor_key CHAR(64) NOT NULL,
    file_name VARCHAR(190) NOT NULL,
    width INT UNSIGNED NOT NULL,
    height INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    INDEX image_expiry (expires_at),
    INDEX image_owner (stand_id, actor_key),
    CONSTRAINT social_image_stand_fk FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
