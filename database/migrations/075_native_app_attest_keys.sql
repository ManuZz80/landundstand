CREATE TABLE native_app_attest_keys (
    app_identity VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    environment VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    key_id BINARY(32) NOT NULL,
    public_key TEXT NOT NULL,
    assertion_counter BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (app_identity, environment, key_id)
) ENGINE=InnoDB;
