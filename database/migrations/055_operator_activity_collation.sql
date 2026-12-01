-- Match the existing operator_permissions identity column on MariaDB installations
-- whose default utf8mb4 collation is different.
ALTER TABLE operator_activity MODIFY COLUMN email_hash CHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;
