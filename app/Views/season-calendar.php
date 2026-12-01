<?php use App\Services\{SeasonCalendar, ActivityAward};
$months=ActivityAward::MONTHS;
$names=array_column($categories,'name','slug');
$groups=[];
foreach(SeasonCalendar::WINDOWS as $key=>$item){
    $cat=$item[5]??$item[1];
    if(isset($names[$cat]) && SeasonCalendar::inMonth($item,$month)) $groups[$cat][$key]=$item;
} ?>
<section class="content-shell discovery"><p class="eyebrow">Regional einkaufen</p><h1>Saisonkalender für Brandenburg</h1>
<p>Wann gibt es Birnen vom Baum, Kohl vom Feld, frischen Honig aus der Imkerei oder Weihnachtsbäume aus der Region? Wähle einen Monat. Die Gruppen entsprechen den Produktarten beim Eintragen eines Stands.</p>
<nav class="button-row months" aria-label="Saisonmonat"><?php foreach ($months as $n=>$name): ?><a class="button <?= $n===$month?'primary':'secondary' ?>" <?= $n===$month?'aria-current="page"':'' ?> href="?monat=<?= $n ?>"><?= e($name) ?><?= $n===(int)date('n')?' · jetzt':'' ?></a><?php endforeach; ?></nav>
<h2>Typisch im <?= e($months[$month]) ?></h2>
<?php foreach($names as $cat=>$name): if(empty($groups[$cat]))continue; ?>
<h3><?= e($name) ?></h3><ul class="season-list"><?php foreach($groups[$cat] as $slug=>$item): ?>
<li><strong><a href="/?saisonprodukt=<?= e($slug) ?>#results-heading"><?= e($item[0]) ?><span class="sr-only">: passende Verkaufsstände finden</span></a></strong><br><?= $cat==='honig'?'Typische Honigernte: ':'' ?><?= e($months[$item[2]].' bis '.$months[$item[3]]) ?></li>
<?php endforeach; ?></ul><?php endforeach; ?>
<?php if(isset($names['honig'])): ?><aside class="panel"><h3>Honig aus der Region</h3><p>Im Glas kann Honig auch lange nach der Ernte erhältlich sein. Die Sorten hängen davon ab, welche Pflanzen rund um den Bienenstand blühen. Manche Imkereien bieten auch Wabenhonig an: Das ist Honig in der Wabe, keine eigene Blütensorte.</p><a href="/?saisonprodukt=honig#results-heading">Stände mit Honig entdecken</a></aside><?php endif; ?>
<details><summary>Wie sind die Zeiten zu verstehen?</summary><p>Die Monate zeigen typische regionale Ernte- oder Verkaufsschwerpunkte, bei Gemüse aus dem Freiland. Lagerware, geschützter Anbau, Sorte, Wetter und die Angaben der Anbieter können das Angebot verändern. Eine Saisonangabe garantiert keinen Vorrat.</p><p>Zum Nachlesen: <a href="https://www.verbraucherzentrale.de/wissen/lebensmittel/gesund-ernaehren/saisonkalender-obst-und-gemuese-frisch-und-regional-einkaufen-17229">Saisonkalender der Verbraucherzentralen</a> und <a href="https://www.bienenklang.de/honigernte.html">Honigsorten aus der Brandenburger Imkerei Bienenklang</a>.</p></details></section>
