CREATE TABLE IF NOT EXISTS shared_bicycle_tours (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    encrypted_tour MEDIUMTEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX idx_shared_bicycle_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
