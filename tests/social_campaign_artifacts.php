<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$version = $argv[1] ?? '1.1.68';
if (!preg_match('/^\d+\.\d+\.\d+$/D',$version)) exit(2);
$release = $root . '/releases/' . $version;
function socialFiles(string $root): array {
    $files=[];
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $file) if($file->isFile()) $files[str_replace('\\','/',substr($file->getPathname(),strlen($root)+1))]=$file->getPathname();
    ksort($files);return $files;
}
$full=socialFiles($release.'/full');$update=socialFiles($release.'/update');
$versions=[];
foreach ([$root.'/releases',$root.'/releases/_Archiv'] as $base) foreach(glob($base.'/*',GLOB_ONLYDIR)?:[] as $dir) if(preg_match('/^\d+\.\d+\.\d+$/D',basename($dir)) && version_compare(basename($dir),$version,'<'))$versions[basename($dir)]=$dir;
uksort($versions,'version_compare');$previous=end($versions);$prior=socialFiles($previous.'/full');
$errors=[];$expected=[];$hashes=[];$phpCount=0;
$children=array_values(array_diff(scandir($release),['.','..']));sort($children);
if($children!==['FEATURE_CATALOG.md','full','update'])$errors[]='Unexpected release root';
foreach($full as $relative=>$file){
    if(!isset($prior[$relative])||hash_file('sha256',$file)!==hash_file('sha256',$prior[$relative]))$expected[]=$relative;
    if(str_contains($relative,'qa-social')||str_contains($relative,'FEATURE_CATALOG')||str_ends_with($relative,'.sql'))$errors[]='Excluded file: '.$relative;
    if(str_ends_with($relative,'.php')){
        $process=proc_open(['timeout','-k','2','20','php','-l',$file],[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);
        $exit=is_resource($process)?proc_close($process):-1;
        if($exit!==0)$errors[]='PHP syntax exit '.$exit.': '.$relative;
        $phpCount++;
    }
}
if($expected!==array_keys($update))$errors[]='Update differs from previous-release delta';
foreach($update as $relative=>$file){
    $hashes[$relative]=hash_file('sha256',$file);
    if(!isset($full[$relative])||$hashes[$relative]!==hash_file('sha256',$full[$relative]))$errors[]='Update hash mismatch: '.$relative;
}
file_put_contents($root.'/QA/social-release-checksums.json',json_encode($hashes,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
file_put_contents($root.'/QA/social-release-artifacts.json',json_encode(['version'=>$version,'previous'=>basename($previous),'full'=>count($full),'update'=>count($update),'php_syntax'=>$phpCount,'errors'=>$errors],JSON_PRETTY_PRINT));
echo $errors?"NICHT OK\n":"OK\n";exit($errors?1:0);
