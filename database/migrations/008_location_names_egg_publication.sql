ALTER TABLE stands
    ADD COLUMN IF NOT EXISTS street_private_encrypted TEXT NULL AFTER postal_code,
    ADD COLUMN IF NOT EXISTS house_number_private_encrypted TEXT NULL AFTER street_private_encrypted,
    ADD COLUMN IF NOT EXISTS house_number_public VARCHAR(40) NULL AFTER street_public,
    ADD COLUMN IF NOT EXISTS location_description VARCHAR(500) NULL AFTER house_number_public,
    ADD COLUMN IF NOT EXISTS coordinates_source ENUM('legacy','geocoding','map') NOT NULL DEFAULT 'legacy' AFTER longitude,
    ADD COLUMN IF NOT EXISTS coordinates_confirmed_at DATETIME NULL AFTER coordinates_source,
    ADD COLUMN IF NOT EXISTS coordinates_address_fingerprint CHAR(64) NULL AFTER coordinates_confirmed_at,
    ADD COLUMN IF NOT EXISTS public_latitude DECIMAL(10,7) NULL AFTER coordinates_address_fingerprint,
    ADD COLUMN IF NOT EXISTS public_longitude DECIMAL(10,7) NULL AFTER public_latitude,
    ADD COLUMN IF NOT EXISTS public_address_level ENUM('locality_only','street','full') NOT NULL DEFAULT 'locality_only' AFTER public_longitude,
    ADD COLUMN IF NOT EXISTS public_marker_precision ENUM('exact','approximate') NOT NULL DEFAULT 'exact' AFTER public_address_level,
    ADD COLUMN IF NOT EXISTS auto_name VARCHAR(190) NULL AFTER name,
    ADD COLUMN IF NOT EXISTS custom_name VARCHAR(190) NULL AFTER auto_name,
    ADD COLUMN IF NOT EXISTS name_source ENUM('legacy','automatic','custom') NOT NULL DEFAULT 'legacy' AFTER custom_name,
    ADD COLUMN IF NOT EXISTS exact_offer VARCHAR(1000) NULL AFTER name_source,
    ADD COLUMN IF NOT EXISTS egg_content_review_required TINYINT(1) NOT NULL DEFAULT 0 AFTER exact_offer,
    ADD COLUMN IF NOT EXISTS egg_review_notes TEXT NULL AFTER egg_content_review_required;

UPDATE stands
SET public_latitude = COALESCE(public_latitude, latitude),
    public_longitude = COALESCE(public_longitude, longitude),
    coordinates_confirmed_at = COALESCE(coordinates_confirmed_at, last_confirmed_at, created_at),
    auto_name = COALESCE(auto_name, name),
    custom_name = COALESCE(custom_name, name),
    name_source = IF(name_source = 'legacy', 'custom', name_source);

ALTER TABLE stand_categories
    ADD COLUMN IF NOT EXISTS publication_status ENUM('approved','pending_review','blocked_confirmation','rejected') NOT NULL DEFAULT 'approved' AFTER category_id,
    ADD COLUMN IF NOT EXISTS reviewed_at DATETIME NULL AFTER publication_status,
    ADD COLUMN IF NOT EXISTS reviewed_by BIGINT UNSIGNED NULL AFTER reviewed_at,
    ADD COLUMN IF NOT EXISTS internal_decision VARCHAR(500) NULL AFTER reviewed_by;

CREATE TABLE IF NOT EXISTS egg_confirmations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id BIGINT UNSIGNED NOT NULL,
    operator_id BIGINT UNSIGNED NULL,
    statement_version VARCHAR(40) NOT NULL,
    statement_text TEXT NOT NULL,
    status ENUM('confirmed','revoked') NOT NULL DEFAULT 'confirmed',
    confirmer_role ENUM('operator','authorized_person','operator_documented') NOT NULL,
    confirmed_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_egg_confirmation_stand (stand_id, status, confirmed_at),
    CONSTRAINT fk_egg_confirmation_stand FOREIGN KEY (stand_id) REFERENCES stands(id) ON DELETE CASCADE,
    CONSTRAINT fk_egg_confirmation_operator FOREIGN KEY (operator_id) REFERENCES stand_operators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
