ALTER TABLE operator_permissions
    ADD COLUMN IF NOT EXISTS owner_stand_id BIGINT UNSIGNED
        GENERATED ALWAYS AS (CASE WHEN role = 'owner' THEN stand_id ELSE NULL END) VIRTUAL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_operator_permission_owner (owner_stand_id);
