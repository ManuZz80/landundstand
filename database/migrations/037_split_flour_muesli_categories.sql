INSERT INTO categories (slug, name, icon, sort_order, is_active) VALUES
('mehl', 'Mehl', '🌾', 270, 1),
('muesli', 'Müsli', '🥣', 280, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);

INSERT IGNORE INTO stand_categories (stand_id, category_id, publication_status, reviewed_at, reviewed_by, internal_decision)
SELECT sc.stand_id, replacement.id, sc.publication_status, sc.reviewed_at, sc.reviewed_by, sc.internal_decision
FROM stand_categories sc
JOIN categories combined ON combined.id = sc.category_id AND combined.slug = 'mehl-muesli'
JOIN categories replacement ON replacement.slug IN ('mehl', 'muesli');

UPDATE categories
SET is_active = 0
WHERE slug = 'mehl-muesli';
