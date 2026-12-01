<?php
declare(strict_types=1);

// One-time, reproducible import of the owner's editorial source. No generated copy.
$root = dirname(__DIR__);
$source = file_get_contents($root . '/docs/social-campaign/editorial-source.txt');
$sections = [
    'facebook_groups' => 'Facebook – Gruppen und öffentliche Seiten · 50 Vorlagen',
    'facebook_personal' => 'Facebook – persönliches Profil · 50 Vorlagen',
    'whatsapp_status' => 'WhatsApp – persönlicher Status · 50 Vorlagen',
    'instagram' => 'Instagram – persönliches Profil · 50 Vorlagen',
];
$templates = [];
foreach ($sections as $channel => $heading) {
    $start = strpos($source, $heading);
    if ($start === false) throw new RuntimeException('Missing section: ' . $channel);
    $end = strlen($source);
    foreach ($sections as $next) {
        $position = strpos($source, $next, $start + strlen($heading));
        if ($position !== false) $end = min($end, $position);
    }
    $section = substr($source, $start, $end - $start);
    preg_match_all('/^(?:Gruppe )?(\d{2}) · ([^\r\n]+)\R(.*?)\RRedaktionsnotiz:[^\r\n]*/msu', $section, $matches, PREG_SET_ORDER);
    if (count($matches) !== 50) throw new RuntimeException('Expected 50 templates: ' . $channel);
    foreach ($matches as $match) {
        $body = trim(preg_replace('/(?:\R| · )Bild: \[BILDLINK\]/u', '', $match[3]));
        $templates[] = ['id' => $channel . '-' . $match[1], 'channel' => $channel, 'active' => true, 'title' => trim($match[2]), 'body' => $body];
    }
}
if (count(array_unique(array_column($templates, 'id'))) !== 200) throw new RuntimeException('Duplicate IDs');
$path = $root . '/app/Content/social-campaign.json';
if (!is_dir(dirname($path))) mkdir(dirname($path), 0755, true);
file_put_contents($path, json_encode(['version' => '2026-11-01', 'campaign' => 'stand-entdecken-2026', 'templates' => $templates], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
echo "Imported 200 editorial templates.\n";
