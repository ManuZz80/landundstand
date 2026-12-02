<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$checks = ['unit','integration','upload_limits','image_authenticity_notice','operator_dashboard_layout','operator_dashboard_completeness','operator_dashboard_information_architecture','operator_stand_profile_flow','ui_usability_regressions','admin_mobile_layout','social_campaign'];
$results = [];
foreach ($checks as $name) {
    $process = proc_open(['timeout','-k','5','120','php',$root . '/tests/' . $name . '.php'], [0=>['file','/dev/null','r'],1=>['file',$root . '/QA/social-check-' . $name . '.log','w'],2=>['redirect',1]], $pipes, $root);
    $exit = is_resource($process) ? proc_close($process) : -1;
    $results[$name] = ['exit' => $exit, 'passed' => $exit === 0];
    file_put_contents($root . '/QA/social-release-checks.json', json_encode($results,JSON_PRETTY_PRINT));
    if (in_array($exit,[124,137],true)) { echo "INCOMPLETE\n"; exit(2); }
}
echo array_filter($results,static fn($r)=>!$r['passed']) ? "NICHT OK\n" : "OK\n";
exit(array_filter($results,static fn($r)=>!$r['passed']) ? 1 : 0);
