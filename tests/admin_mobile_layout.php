<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$dashboard = file_get_contents(BASE_PATH . '/app/Views/admin/dashboard.php');
$stand = file_get_contents(BASE_PATH . '/app/Views/admin/stand.php');

$checks = [
    'Dashboard ist als Adminseite markiert' => str_contains($dashboard, 'class="content-shell admin-page"'),
    'Standprüfung ist als Adminseite markiert' => str_contains($stand, 'class="content-shell admin-page admin-stand-page"'),
    'Mobile Adminseiten erhalten kompaktere Außenabstände' => str_contains($css, '.admin-page{padding:1.5rem 0;font-size:.92rem;line-height:1.45}'),
    'Mobile Adminüberschriften werden verkleinert' => str_contains($css, '.admin-page h1{margin:.25rem 0 .8rem;font-size:1.85rem}'),
    'Mobile Adminboxen verwenden die zentralen Abstände' => str_contains($css, '.admin-page .panel{margin:var(--box-gap) 0;padding:var(--box-padding)}'),
    'Mobile Adminaktionen bleiben gut bedienbar' => str_contains($css, '.admin-page .button{min-height:44px;padding:.6rem .8rem;font-size:.9rem}'),
    'Mobile Adminformulare halten den verbindlichen Mindestabstand ein' => str_contains($css, '.admin-page .admin-action-form,.admin-page .form-stack{gap:1rem}'),
    'Mehrere Mitbetreiber stehen im selben Verwaltungscontainer' => str_contains($stand, '$adminCoOperators = $operatorAssignments[\'co_operators\'] ?? []')
        && str_contains($stand, 'Mitbetreiber <?= (int) $index + 1 ?>')
        && str_contains($stand, 'Alle vier Mitbetreiberplätze sind belegt.'),
    'Adminaktionen adressieren jeden Mitbetreiber eindeutig und mit Abstand' => substr_count($stand, 'name="permission_id"') >= 2
        && str_contains($stand, 'class="button-row cooperator-actions"')
        && str_contains($stand, 'class="form-stack cooperator-remove-form"')
        && str_contains($stand, 'class="admin-action-form form-stack cooperator-invite-form"'),
];

$failed = array_keys(array_filter($checks, static fn (bool $passed): bool => !$passed));
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL;
}

exit($failed ? 1 : 0);
