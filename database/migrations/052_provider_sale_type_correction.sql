UPDATE stands s
JOIN provider_types previous_type ON previous_type.id = s.provider_type_id AND previous_type.slug = 'vending-machine'
JOIN provider_types commercial_type ON commercial_type.slug = 'commercial'
SET s.provider_type_id = commercial_type.id,
    s.sale_type = 'machine';

UPDATE provider_types
SET public_label = 'Verkaufsautomat', is_active = 0
WHERE slug = 'vending-machine';
