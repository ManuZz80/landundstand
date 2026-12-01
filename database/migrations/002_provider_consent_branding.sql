CREATE TABLE IF NOT EXISTS provider_types (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    public_label VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO provider_types (slug, public_label, sort_order) VALUES
('private', 'Privater Stand', 10),
('commercial', 'Gewerblicher Anbieter', 20),
('agricultural', 'Landwirtschaftlicher Betrieb', 30),
('farm-shop', 'Hofladen / Direktvermarkter', 40),
('vending-machine', 'Verkaufsautomat', 50),
('other', 'Sonstiger Anbieter', 60)
ON DUPLICATE KEY UPDATE public_label = VALUES(public_label), sort_order = VALUES(sort_order);

ALTER TABLE stands
    ADD COLUMN IF NOT EXISTS provider_type_id BIGINT UNSIGNED NULL AFTER sale_type,
    ADD COLUMN IF NOT EXISTS submission_kind ENUM('self','third_party') NOT NULL DEFAULT 'self' AFTER provider_type_id;

UPDATE stands SET provider_type_id = (SELECT id FROM provider_types WHERE slug = 'private' LIMIT 1) WHERE provider_type_id IS NULL;

ALTER TABLE stands
    MODIFY status ENUM(
        'draft','submitted','operator_confirmation_pending','third_party_contact_required',
        'operator_contacted','operator_consent_pending','operator_consent_received',
        'admin_review','published','rejected','temporarily_inactive','removed'
    ) NOT NULL DEFAULT 'submitted';

ALTER TABLE stand_operators
    MODIFY email_encrypted TEXT NULL,
    ADD COLUMN IF NOT EXISTS operator_name VARCHAR(190) NULL AFTER stand_id,
    ADD COLUMN IF NOT EXISTS postal_address_encrypted TEXT NULL AFTER phone_encrypted,
    ADD COLUMN IF NOT EXISTS website_url VARCHAR(500) NULL AFTER postal_address_encrypted,
    ADD COLUMN IF NOT EXISTS social_url VARCHAR(500) NULL AFTER website_url,
    ADD COLUMN IF NOT EXISTS reporter_name_encrypted TEXT NULL AFTER social_url,
    ADD COLUMN IF NOT EXISTS reporter_email_encrypted TEXT NULL AFTER reporter_name_encrypted,
    ADD COLUMN IF NOT EXISTS consent_status ENUM('not_required','contact_required','contacted','pending','received','rejected') NOT NULL DEFAULT 'pending' AFTER reporter_email_encrypted,
    ADD COLUMN IF NOT EXISTS contacted_at DATETIME NULL AFTER consent_status,
    ADD COLUMN IF NOT EXISTS consent_location TINYINT(1) NOT NULL DEFAULT 0 AFTER consent_recorded_at,
    ADD COLUMN IF NOT EXISTS consent_photos TINYINT(1) NOT NULL DEFAULT 0 AFTER consent_location,
    ADD COLUMN IF NOT EXISTS consent_operator_details TINYINT(1) NOT NULL DEFAULT 0 AFTER consent_photos,
    ADD COLUMN IF NOT EXISTS internal_notes TEXT NULL AFTER consent_operator_details;

UPDATE stand_operators o
JOIN stands s ON s.id = o.stand_id
SET o.consent_status = CASE WHEN s.submission_kind = 'third_party' THEN 'contact_required' ELSE 'pending' END
WHERE o.consent_status = 'pending';

