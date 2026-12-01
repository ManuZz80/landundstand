ALTER TABLE stands
    ADD COLUMN discovery_source VARCHAR(40) NULL AFTER submission_kind,
    ADD INDEX idx_stands_discovery_source (discovery_source);
