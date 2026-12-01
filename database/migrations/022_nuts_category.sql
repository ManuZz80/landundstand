INSERT INTO categories (slug, name, icon, sort_order, is_active)
VALUES ('nuesse', 'Nüsse', '🌰', 100, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);

UPDATE categories
SET sort_order = CASE slug
    WHEN 'selbstgemachtes' THEN 110
    WHEN 'buecher-zu-verschenken' THEN 120
    WHEN 'sonstiges' THEN 130
    ELSE sort_order
END
WHERE slug IN ('selbstgemachtes', 'buecher-zu-verschenken', 'sonstiges');
