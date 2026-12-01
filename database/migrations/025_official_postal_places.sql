ALTER TABLE postal_places
    ADD COLUMN IF NOT EXISTS official_place_id VARCHAR(20) NULL AFTER id,
    ADD COLUMN IF NOT EXISTS place_type VARCHAR(8) NULL AFTER place_name,
    ADD COLUMN IF NOT EXISTS sorbian_name VARCHAR(160) NULL AFTER place_type,
    ADD COLUMN IF NOT EXISTS municipality VARCHAR(160) NULL AFTER sorbian_name,
    ADD COLUMN IF NOT EXISTS municipality_association VARCHAR(160) NULL AFTER municipality,
    ADD COLUMN IF NOT EXISTS postal_code_raw VARCHAR(10) NULL AFTER postal_code,
    ADD COLUMN IF NOT EXISTS municipality_ags VARCHAR(12) NULL AFTER state_code,
    ADD COLUMN IF NOT EXISTS association_ars VARCHAR(20) NULL AFTER municipality_ags,
    ADD COLUMN IF NOT EXISTS official_source_date DATE NULL AFTER source_license,
    ADD COLUMN IF NOT EXISTS official_import_managed TINYINT(1) NOT NULL DEFAULT 0 AFTER official_source_date,
    ADD COLUMN IF NOT EXISTS source_fingerprint CHAR(64) NULL AFTER official_import_managed,
    ADD COLUMN IF NOT EXISTS imported_at DATETIME NULL AFTER source_fingerprint;

DROP INDEX IF EXISTS uq_postal_place ON postal_places;
CREATE UNIQUE INDEX IF NOT EXISTS uq_postal_official_place ON postal_places (official_place_id);
CREATE INDEX IF NOT EXISTS idx_postal_place_lookup ON postal_places (postal_code, place_name);
CREATE INDEX IF NOT EXISTS idx_place_name_municipality ON postal_places (place_name, municipality);
