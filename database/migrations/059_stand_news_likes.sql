CREATE TABLE IF NOT EXISTS stand_news_likes (
    news_id BIGINT UNSIGNED NOT NULL,
    visitor_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (news_id, visitor_hash),
    INDEX idx_news_likes_visitor (visitor_hash, news_id),
    CONSTRAINT fk_news_likes_news FOREIGN KEY (news_id) REFERENCES stand_news(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
