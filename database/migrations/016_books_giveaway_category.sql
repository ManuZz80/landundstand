INSERT INTO categories (slug, name, icon, sort_order, is_active)
VALUES ('buecher-zu-verschenken', 'Bücher (zu verschenken)', '📚', 110, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);

UPDATE categories
SET sort_order = 120
WHERE slug = 'sonstiges' AND sort_order <= 110;
