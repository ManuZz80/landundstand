<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Support\Database;
use App\Support\Env;

if ((Env::get('APP_ENV', 'production') ?? 'production') !== 'local') {
    fwrite(STDERR, "Demo data is only available in APP_ENV=local.\n");
    exit(1);
}

$pdo = Database::connection();
$pdo->beginTransaction();
try {
    $stands = [
        ['01JDEMO000000000000000001', 'demo-gemuesestand-dahme', '[DEMO] Gemüsestand Dahme', 'Ausschließlich lokaler synthetischer Testdatensatz.', 'Dahme/Mark', '15936', 51.8709, 13.4277],
        ['01JDEMO000000000000000002', 'demo-eierstand-dahme', '[DEMO] Eierstand bei Dahme', 'Ausschließlich lokaler synthetischer Testdatensatz.', 'Dahme/Mark', '15936', 51.9020, 13.3900],
    ];
    $insert = $pdo->prepare("INSERT INTO stands (public_id, slug, name, description, locality, postal_code, latitude, longitude, provider_type_id, self_service, trust_box, status, last_confirmed_at, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, (SELECT id FROM provider_types WHERE slug = 'private'), 1, 1, 'published', NOW(), NOW()) ON DUPLICATE KEY UPDATE name = VALUES(name), provider_type_id = VALUES(provider_type_id)");
    foreach ($stands as $stand) {
        $insert->execute($stand);
    }
    $pdo->exec("INSERT IGNORE INTO stand_categories (stand_id, category_id) SELECT s.id, c.id FROM stands s JOIN categories c ON (s.slug = 'demo-gemuesestand-dahme' AND c.slug = 'gemuese') OR (s.slug = 'demo-eierstand-dahme' AND c.slug = 'eier')");
    $pdo->exec("UPDATE settings SET setting_value = '1' WHERE setting_key = 'demo_data_enabled'");
    $pdo->commit();
    echo "local demo data seeded\n";
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}

