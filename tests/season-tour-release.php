<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_once BASE_PATH.'/app/Support/functions.php';
use App\Services\SeasonCalendar as S;
use App\Repositories\StandRepository;
$repo=new StandRepository();$categories=$repo->categories();$slugs=array_column($categories,'slug');
foreach(S::WINDOWS as $key=>$row){assert_true(in_array($row[5]??$row[1],$slugs,true),"Category $key");assert_true(in_array($row[0],$row[4],true),"Recognizes own product $key");}
foreach(['blumenkohl','wirsing','gruenkohl','rotkohl','birnen','rapshonig','heidehonig'] as $key)assert_true(isset(S::WINDOWS[$key]),$key);
assert_true(S::inMonth(S::WINDOWS['gruenkohl'],1) && !S::inMonth(S::WINDOWS['lauch'],6),'Winter/summer split');
$month=9;ob_start();require BASE_PATH.'/app/Views/season-calendar.php';$html=ob_get_clean();
assert_true(str_contains($html,'Birnen</') || str_contains($html,'>Birnen<span'),'Pear in September');
assert_true(str_contains($html,'saisonprodukt=heidehonig') && str_contains($html,'saisonprodukt=honig#'),'Specific and general honey');
foreach(['honig','robinienhonig','birnen','kuerbis'] as $key)assert_true(is_array($repo->search(null,null,20,null,season:S::lookup($key))),'Lookup '.$key);
$q=file_get_contents(BASE_PATH.'/app/Views/operator/status-qr.php');
assert_true(str_contains($q,'class="form-stack"') && str_contains($q,'class="button-row"') && str_contains($q,'Saisonprodukte speichern') && !str_contains($q,'content-shell'),'Operator form spacing and main action');
echo "PASS calendar, search and operator UI\n";
