<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_once BASE_PATH.'/app/Support/functions.php';
$categories=[['name'=>'Honig','slug'=>'honig']]; ob_start();require BASE_PATH.'/app/Views/route-planner.php';$form=ob_get_clean();
$css=file_get_contents(BASE_PATH.'/public/assets/css/app.css').file_get_contents(BASE_PATH.'/public/assets/css/tour.css');
$html='<!doctype html><html lang="de"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style><main>'.$form.'</main></html>';
echo '<!doctype html><meta charset="utf-8"><title>Mobile Routenplanung – Layoutprüfung</title><iframe title="Mobile Routenplanung" style="width:390px;height:844px;border:0" srcdoc="'.htmlspecialchars($html,ENT_QUOTES).'"></iframe>';
