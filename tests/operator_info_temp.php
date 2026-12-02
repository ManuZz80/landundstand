<?php
require '/var/www/app/bootstrap.php';
$pdo = App\Support\Database::connection();

echo "=== Operator Permissions ===\n";
$stmt = $pdo->query('SELECT op.id, op.stand_id, s.name as stand_name, s.slug, s.sale_type, s.status, pt.slug as provider_slug, pt.public_label as provider_label, op.role, op.email_encrypted, op.email_lookup_hash, op.email_verified_at, op.is_active FROM operator_permissions op JOIN stands s ON s.id = op.stand_id LEFT JOIN provider_types pt ON pt.id = s.provider_type_id ORDER BY op.stand_id, op.role');
foreach ($stmt as $r) {
    $email = App\Support\Crypto::decrypt($r['email_encrypted']) ?? '[decrypt-fail]';
    echo "Stand #{$r['stand_id']} ({$r['stand_name']}) [{$r['slug']}] sale={$r['sale_type']} provider={$r['provider_slug']}({$r['provider_label']}) status={$r['status']}\n";
    echo "  -> {$r['role']} email={$email} verified=" . ($r['email_verified_at'] ? 'yes' : 'no') . " active={$r['is_active']}\n";
}

echo "\n=== Stand Summary ===\n";
$stmt2 = $pdo->query("SELECT s.id, s.name, s.slug, s.sale_type, s.status, s.self_service, s.trust_box, s.description, s.exact_offer, s.availability_text, s.accepts_paypal, s.accepts_wero, pt.slug as provider_slug, pt.public_label as provider_label FROM stands s LEFT JOIN provider_types pt ON pt.id = s.provider_type_id ORDER BY s.id");
foreach ($stmt2 as $r) {
    echo "#{$r['id']} {$r['name']} [{$r['slug']}] status={$r['status']} sale={$r['sale_type']} provider={$r['provider_slug']}({$r['provider_label']}) ss={$r['self_service']} tb={$r['trust_box']} paypal={$r['accepts_paypal']} wero={$r['accepts_wero']}\n";
    echo "  offer: " . ($r['exact_offer'] ?: '-') . "\n";
    echo "  avail: " . ($r['availability_text'] ?: '-') . "\n";
}
