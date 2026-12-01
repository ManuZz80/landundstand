ALTER TABLE stands
    ADD COLUMN IF NOT EXISTS no_official_address TINYINT(1) NOT NULL DEFAULT 0 AFTER location_description;
