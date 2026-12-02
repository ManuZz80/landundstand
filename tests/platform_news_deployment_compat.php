<?php
declare(strict_types=1);

$version=$argv[1]??'';
if($version!=='source'&&!preg_match('/^1\.1\.\d+$/D',$version))throw new RuntimeException('Releaseversion fehlt.');
$root=dirname(__DIR__);
$legacy=$root.'/releases/1.1.97/full';
$update=$version==='source'?$root:$root.'/releases/'.$version.'/update';
$tmp=sys_get_temp_dir().'/ls-feature-compat-'.bin2hex(random_bytes(5));
foreach(['app/Services','app/Content'] as $directory)mkdir($tmp.'/'.$directory,0700,true);
try{
    foreach(['app/Services/PlatformNews.php','app/Content/platform-news.php','app/Content/platform-releases.php'] as $relative){
        $source=is_file($update.'/'.$relative)?$update.'/'.$relative:$legacy.'/'.$relative;
        if(!is_file($source)||!copy($source,$tmp.'/'.$relative))throw new RuntimeException('Testdatei fehlt: '.$relative);
    }
    require $tmp.'/app/Services/PlatformNews.php';
    $items=require $tmp.'/app/Content/platform-news.php';
    if(!is_array($items)||count($items)<190)throw new RuntimeException('Funktionsseite ist mit dem Update nicht lauffähig.');
    echo "PASS feature update repairs a legacy runtime\n";
}finally{
    foreach(['app/Services/PlatformNews.php','app/Content/platform-news.php','app/Content/platform-releases.php'] as $relative)if(is_file($tmp.'/'.$relative))unlink($tmp.'/'.$relative);
    foreach(['app/Services','app/Content','app'] as $directory)if(is_dir($tmp.'/'.$directory))rmdir($tmp.'/'.$directory);
    if(is_dir($tmp))rmdir($tmp);
}
