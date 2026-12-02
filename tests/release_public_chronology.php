<?php
declare(strict_types=1);

// Exercise the real builder's refusal before it creates or copies any package.
$root=dirname(__DIR__);
$dir=sys_get_temp_dir().'/ls-public-release-'.bin2hex(random_bytes(6));
foreach(['tools','app/Content','releases/1.1.96'] as $p) mkdir("$dir/$p",0700,true);
try {
    copy("$root/tools/build-release.php","$dir/tools/build-release.php");
    file_put_contents("$dir/FEATURE_CATALOG.md","Katalogstand: Release 1.1.97 · Test\n");
    foreach([['1.1.96'=>[]],['1.1.97'=>[]]] as $incomplete){
        file_put_contents("$dir/app/Content/platform-releases.php",'<?php return '.var_export($incomplete,true).';');
        $out=[]; $rc=null;
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg("$dir/tools/build-release.php").' 1.1.97 2>&1',$out,$rc);
        if($rc!==1 || !str_contains(implode("\n",$out),'Öffentliche Funktionsliste') || is_dir("$dir/releases/1.1.97")) throw new RuntimeException('Unvollständige Funktionschronik muss den Build blockieren.');
    }
    echo "PASS Release ohne aktuellen oder vorangegangenen Chronikeintrag abgewiesen\n";
} finally {
    foreach(['tools/build-release.php','FEATURE_CATALOG.md','app/Content/platform-releases.php'] as $p) if(is_file("$dir/$p"))unlink("$dir/$p");
    foreach(['releases/1.1.96','releases','app/Content','app','tools'] as $p) rmdir("$dir/$p");
    rmdir($dir);
}
