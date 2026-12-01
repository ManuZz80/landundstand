ALTER TABLE operator_permissions
    DROP INDEX IF EXISTS uq_operator_permission_role,
    ADD INDEX IF NOT EXISTS idx_operator_permission_role (stand_id, role, is_active);
