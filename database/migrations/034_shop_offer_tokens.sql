CREATE TABLE IF NOT EXISTS shop_offer_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    campaign VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expires_at_epoch BIGINT UNSIGNED NOT NULL,
    consumed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_shop_offer_expiry (expires_at_epoch),
    INDEX idx_shop_offer_campaign (campaign, consumed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
