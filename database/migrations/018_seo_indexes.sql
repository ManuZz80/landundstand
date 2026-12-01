ALTER TABLE stands
    ADD INDEX IF NOT EXISTS idx_stands_publication (status, updated_at, id);
