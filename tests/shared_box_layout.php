<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
foreach (['admin/login'=>['error'=>''], 'operator/global-login'=>['sent'=>false]] as $template=>$data) {
    ob_start(); App\Support\View::render($template,$data,'Layoutprüfung'); $html=(string)ob_get_clean();
    $dom=new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">'.$html); $xp=new DOMXPath($dom);
    assert_true($xp->query('//*[contains(concat(" ",normalize-space(@class)," ")," content-shell ")]//*[contains(concat(" ",normalize-space(@class)," ")," content-shell ")]')->length===0, 'One content container');
    assert_true($xp->query('//main//form[contains(concat(" ",normalize-space(@class)," ")," form-stack ")]')->length===1, 'Stacked form uses central spacing');
    assert_true($xp->query('//main//form//button[@type="submit" and contains(@class,"primary")]')->length===1, 'Primary form action retained');
    if (($argv[1]??'')==='--fixtures') file_put_contents(BASE_PATH.'/QA/STAND-UX-1.2.18/rendered/'.str_replace('/','-',$template).'.html',$html);
}
$css=file_get_contents(BASE_PATH.'/public/assets/css/app.css');
assert_true(str_contains($css,'.form-stack{display:grid;gap:var(--dashboard-field-gap)}'), 'Central field spacing token controls form rows');
assert_true(str_contains($css,':root{--dashboard-card-padding:var(--box-padding);--dashboard-card-gap:var(--box-gap);--dashboard-section-gap:1rem;--dashboard-heading-gap:var(--label-gap);--dashboard-field-gap:1rem;--dashboard-action-gap:var(--action-gap)}'), 'Dashboard layout tokens derive from the shared spacing scale');
assert_true(str_contains($css,'--box-padding:.75rem;--box-gap:.625rem;--content-gap:.5rem'), 'Compact mobile spacing tokens');
assert_true(str_contains($css,'--box-padding:1.15rem;--box-gap:1rem;--box-heading:1.4rem'), 'Desktop reference spacing');
assert_true(str_contains($css,'.form-section:not(.panel){border:0;padding:0}'), 'Fieldsets preserve panel padding');
echo "PASS shared box tokens, form spacing, container structure and primary actions
";
