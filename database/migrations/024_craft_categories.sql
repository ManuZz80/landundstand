INSERT INTO categories (slug, name, icon, sort_order, is_active) VALUES
('deko', 'Deko', '🎀', 110, 1),
('3d-druck', '3D-Druck', '🧊', 120, 1),
('kerzen', 'Kerzen', '🕯️', 130, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);

UPDATE categories
SET sort_order = CASE slug
    WHEN 'selbstgemachtes' THEN 140
    WHEN 'buecher-zu-verschenken' THEN 150
    WHEN 'sonstiges' THEN 160
    WHEN 'grillfleisch' THEN 170
    WHEN 'wuerste' THEN 180
    WHEN 'kaese' THEN 190
    WHEN 'milch' THEN 200
    ELSE sort_order
END
WHERE slug IN ('selbstgemachtes', 'buecher-zu-verschenken', 'sonstiges', 'grillfleisch', 'wuerste', 'kaese', 'milch');
