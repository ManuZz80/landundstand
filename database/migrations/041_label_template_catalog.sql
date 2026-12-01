CREATE TABLE IF NOT EXISTS label_template_geometries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    geometry_key VARCHAR(120) NOT NULL UNIQUE,
    paper_format VARCHAR(40) NOT NULL,
    paper_width DECIMAL(10,3) NOT NULL,
    paper_height DECIMAL(10,3) NOT NULL,
    label_columns SMALLINT UNSIGNED NOT NULL,
    label_rows SMALLINT UNSIGNED NOT NULL,
    label_width DECIMAL(10,3) NOT NULL,
    label_height DECIMAL(10,3) NOT NULL,
    nominal_label_height DECIMAL(10,3) NULL,
    margin_x DECIMAL(10,3) NOT NULL DEFAULT 0,
    margin_y DECIMAL(10,3) NOT NULL DEFAULT 0,
    gap_x DECIMAL(10,3) NOT NULL DEFAULT 0,
    gap_y DECIMAL(10,3) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS label_template_catalog (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    manufacturer VARCHAR(120) NOT NULL,
    manufacturer_key VARCHAR(120) NOT NULL,
    original_code VARCHAR(120) NOT NULL,
    normalized_code VARCHAR(120) NOT NULL,
    compact_code VARCHAR(120) NOT NULL,
    base_code VARCHAR(120) NOT NULL,
    variant_code VARCHAR(80) NULL,
    product_name VARCHAR(255) NOT NULL,
    geometry_id BIGINT UNSIGNED NULL,
    source_url VARCHAR(500) NULL,
    source_note VARCHAR(500) NULL,
    source_type VARCHAR(40) NOT NULL DEFAULT 'manual',
    verification_status VARCHAR(40) NOT NULL DEFAULT 'unconfirmed',
    verified_at DATE NULL,
    imported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_label_template_code (manufacturer_key, normalized_code),
    KEY idx_label_template_compact (manufacturer_key, compact_code, is_active),
    KEY idx_label_template_base (manufacturer_key, base_code, is_active),
    KEY idx_label_template_status (verification_status, is_active),
    CONSTRAINT fk_label_template_geometry FOREIGN KEY (geometry_id) REFERENCES label_template_geometries(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS label_template_aliases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_id BIGINT UNSIGNED NOT NULL,
    original_alias VARCHAR(120) NOT NULL,
    normalized_alias VARCHAR(120) NOT NULL,
    compact_alias VARCHAR(120) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_label_template_alias (template_id, normalized_alias),
    KEY idx_label_template_alias_lookup (normalized_alias, compact_alias),
    CONSTRAINT fk_label_template_alias_template FOREIGN KEY (template_id) REFERENCES label_template_catalog(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS label_template_imports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    administrator_id BIGINT UNSIGNED NULL,
    original_filename VARCHAR(255) NOT NULL,
    import_format VARCHAR(10) NOT NULL,
    import_status VARCHAR(30) NOT NULL,
    inserted_count INT UNSIGNED NOT NULL DEFAULT 0,
    updated_count INT UNSIGNED NOT NULL DEFAULT 0,
    skipped_count INT UNSIGNED NOT NULL DEFAULT 0,
    rejected_count INT UNSIGNED NOT NULL DEFAULT 0,
    result_log JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_label_template_import_created (created_at),
    CONSTRAINT fk_label_template_import_admin FOREIGN KEY (administrator_id) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO label_template_geometries (
    geometry_key, paper_format, paper_width, paper_height, label_columns, label_rows,
    label_width, label_height, nominal_label_height, margin_x, margin_y, gap_x, gap_y
) VALUES (
    'a4-3x8-70x37-herma', 'A4', 210.000, 297.000, 3, 8,
    70.000, 37.125, 37.000, 0.000, 0.000, 0.000, 0.000
);

INSERT INTO label_template_catalog (
    manufacturer, manufacturer_key, original_code, normalized_code, compact_code, base_code,
    variant_code, product_name, geometry_id, source_url, source_note, source_type,
    verification_status, verified_at, is_active
) VALUES
(
    'HERMA', 'herma', '4464', '4464', '4464', '4464', NULL,
    'PREMIUM Etiketten A4, 70 × 37 mm',
    (SELECT id FROM label_template_geometries WHERE geometry_key = 'a4-3x8-70x37-herma'),
    'https://www.herma.de/buero-zuhause/produkt/etiketten-a4-4464/',
    'Offizielle Produktseite und Stanzvorlage geprüft.', 'official', 'verified', '2026-10-28', 1
),
(
    'HERMA', 'herma', '8644', '8644', '8644', '8644', NULL,
    'PREMIUM Etiketten A4, 70 × 37 mm (10 Blatt)',
    (SELECT id FROM label_template_geometries WHERE geometry_key = 'a4-3x8-70x37-herma'),
    'https://www.herma.de/buero-zuhause/produkt/etiketten-a4-8644/',
    'Offizielle Produktseite; identische Geometrie wie 4464.', 'official', 'verified', '2026-10-28', 1
),
(
    'Herlitz', 'herlitz', '083230/3', '083230/3', '0832303', '083230', '3',
    'Herlitz-Etiketten – benutzerseitig angegebene Verpackungsnummer', NULL,
    'https://www.herlitz.de/herlitzhp/vfs-public/pdf/Catalog/herlitz_PBS_Gesamtkatalog_2025_DE_EN.pdf',
    'Nummer vom Nutzer von der Verpackung abgelesen; in den offiziellen Gesamtkatalogen 2024 und 2025 nicht nachgewiesen. Keine Maße zugeordnet.',
    'user_report', 'unconfirmed', NULL, 1
);
