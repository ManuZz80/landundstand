INSERT INTO label_template_geometries (
    geometry_key, paper_format, paper_width, paper_height, label_columns, label_rows,
    label_width, label_height, nominal_label_height, margin_x, margin_y, gap_x, gap_y
) VALUES (
    'a4-3x8-70x37-herlitz-user', 'A4', 210.000, 297.000, 3, 8,
    70.000, 37.000, 37.000, 0.000, 0.500, 0.000, 0.000
) ON DUPLICATE KEY UPDATE geometry_key = VALUES(geometry_key);

UPDATE label_template_catalog
SET geometry_id = (SELECT id FROM label_template_geometries WHERE geometry_key = 'a4-3x8-70x37-herlitz-user'),
    product_name = 'Herlitz-Etiketten, 70 × 37 mm – benutzerseitig angegebene Verpackungsnummer',
    source_note = 'Nummer vom Nutzer von der Verpackung abgelesen; in den offiziellen Gesamtkatalogen 2024 und 2025 nicht nachgewiesen. Maße 70 × 37 mm und drei Spalten vom Nutzer für die eigene Druckvorlage angegeben.',
    updated_at = CURRENT_TIMESTAMP
WHERE manufacturer_key = 'herlitz' AND normalized_code = '083230/3';
