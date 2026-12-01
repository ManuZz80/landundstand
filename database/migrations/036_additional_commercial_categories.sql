INSERT INTO categories (slug, name, icon, sort_order, is_active) VALUES
('spirituosen', 'Spirituosen', '🥃', 230, 1),
('futtermittel', 'Futtermittel', '🌾', 240, 1),
('koerbe', 'Körbe', '🧺', 250, 1),
('oele', 'Öle', '🫒', 260, 1),
('mehl-muesli', 'Mehl und Müsli', '🥣', 270, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);
