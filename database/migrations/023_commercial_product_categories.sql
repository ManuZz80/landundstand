INSERT INTO categories (slug, name, icon, sort_order, is_active) VALUES
('grillfleisch', 'Grillfleisch', '🥩', 140, 1),
('wuerste', 'Würste', '🌭', 150, 1),
('kaese', 'Käse', '🧀', 160, 1),
('milch', 'Milch', '🥛', 170, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);
