<?php
declare(strict_types=1);
namespace App\Services;

final class SeasonCalendar
{
    // Editorial harvest windows, not a product catalogue. Slugs refer to existing categories;
    // aliases match individual names in stand_products exactly.
    public const WINDOWS = [
        'lauch'=>['Lauch','gemuese',9,3,['Lauch','Porree']],
        'spargel'=>['Spargel','gemuese',4,6,['Spargel','Grüner Spargel','Weißer Spargel']],
        'blumenkohl'=>['Blumenkohl','gemuese',6,10,['Blumenkohl']],
        'wirsing'=>['Wirsing','gemuese',7,2,['Wirsing','Wirsingkohl']],
        'gruenkohl'=>['Grünkohl','gemuese',11,2,['Grünkohl']],
        'rotkohl'=>['Rotkohl','gemuese',8,11,['Rotkohl','Blaukraut']],
        'kohlrabi'=>['Kohlrabi','gemuese',5,10,['Kohlrabi']],
        'moehren'=>['Möhren','gemuese',6,11,['Möhren','Möhre','Karotten']],
        'zucchini'=>['Zucchini','gemuese',7,10,['Zucchini']],
        'bohnen'=>['Grüne Bohnen','gemuese',7,9,['Grüne Bohnen','Buschbohnen','Stangenbohnen']],
        'gurken'=>['Freilandgurken','gemuese',7,9,['Freilandgurken','Einlegegurken']],
        'rotebete'=>['Rote Bete','gemuese',7,11,['Rote Bete','Rote Beete']],
        'pastinaken'=>['Pastinaken','gemuese',10,3,['Pastinaken','Pastinake']],
        'feldsalat'=>['Feldsalat','gemuese',10,3,['Feldsalat']],
        'kuerbis'=>['Kürbisse','gemuese',9,11,['Kürbis','Kürbisse','Hokkaido','Butternut'],'kuerbisse'],
        'kartoffeln'=>['Kartoffeln','kartoffeln',6,10,['Kartoffeln','Kartoffel'],'kartoffeln'],
        'erdbeeren'=>['Erdbeeren','obst',6,7,['Erdbeere','Erdbeeren']],
        'kirschen'=>['Kirschen','obst',6,8,['Kirschen','Süßkirschen','Sauerkirschen']],
        'himbeeren'=>['Himbeeren','obst',6,9,['Himbeeren','Himbeere']],
        'johannisbeeren'=>['Johannisbeeren','obst',6,8,['Johannisbeeren','Johannisbeere']],
        'heidelbeeren'=>['Heidelbeeren','obst',7,9,['Heidelbeeren','Blaubeeren']],
        'brombeeren'=>['Brombeeren','obst',8,9,['Brombeeren','Brombeere']],
        'pflaumen'=>['Pflaumen und Zwetschgen','obst',7,9,['Pflaumen','Zwetschgen','Pflaumen und Zwetschgen']],
        'aepfel'=>['Äpfel','obst',8,10,['Apfel','Äpfel']],
        'birnen'=>['Birnen','obst',8,10,['Birnen','Birne']],
        'quitten'=>['Quitten','obst',9,10,['Quitten','Quitte']],
        'walnuesse'=>['Walnüsse','nuesse',9,10,['Walnuss','Walnüsse']],
        'weihnachtsbaeume'=>['Weihnachtsbäume','weihnachtsbaeume',11,12,['Weihnachtsbäume','Weihnachtsbaum','Christbaum','Christbäume','Tannenbaum','Tannenbäume'],'weihnachtsbaeume',true],
        'tannengruen'=>['Tannengrün','tannengruen',10,12,['Tannengrün','Tannenzweige','Schnittgrün','Reisig','Tannenreisig','Nadelgrün'],'tannengruen',true],
        'fruehtracht'=>['Frühtrachthonig','honig',5,6,['Frühtrachthonig','Frühtracht','Frühjahrstracht','Frühjahrsblütenhonig']],
        'rapshonig'=>['Rapshonig','honig',5,6,['Rapshonig','Rapsblütenhonig']],
        'robinienhonig'=>['Robinienhonig','honig',6,7,['Robinienhonig','Akazienhonig']],
        'lindenhonig'=>['Lindenhonig','honig',6,7,['Lindenhonig','Lindenblütenhonig']],
        'sommerbluete'=>['Sommertrachthonig','honig',7,8,['Sommertrachthonig','Sommerblütenhonig','Sommerhonig','Sommerblüte']],
        'heidehonig'=>['Heidehonig','honig',8,9,['Heidehonig','Heideblütenhonig']],
    ];
    public static function lookup(string $key): ?array
    {
        return $key==='honig' ? ['Honig','honig',1,12,['Honig'],'honig'] : (self::WINDOWS[$key]??null);
    }

    public static function canonicalSearchTerm(string $term): string
    {
        $normalized=mb_strtolower(trim($term));
        foreach (self::WINDOWS as $window) {
            foreach (array_unique([$window[0], ...$window[4]]) as $candidate) {
                if ($normalized===mb_strtolower($candidate)) return $window[0];
            }
        }
        return trim($term);
    }

    public static function assigned(int $standId): array
    {
        $stmt=\App\Support\Database::connection()->prepare('SELECT season_key FROM stand_products WHERE stand_id=? AND season_key IS NOT NULL');
        $stmt->execute([$standId]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function save(int $standId, array $selected): void
    {
        $pdo=\App\Support\Database::connection();
        $pdo->beginTransaction();
        try {
            $lock=$pdo->prepare('SELECT id FROM stands WHERE id=? FOR UPDATE'); $lock->execute([$standId]);
            $categories=$pdo->prepare("SELECT c.slug FROM stand_categories sc JOIN categories c ON c.id=sc.category_id AND c.is_active=1 WHERE sc.stand_id=? AND sc.publication_status='approved'");
            $categories->execute([$standId]); $slugs=$categories->fetchAll(\PDO::FETCH_COLUMN);
            $remove=$pdo->prepare('DELETE FROM stand_products WHERE stand_id=? AND season_key=?');
            $add=$pdo->prepare('INSERT INTO stand_products (stand_id,name,season_key) VALUES (?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name)');
            foreach (self::WINDOWS as $key=>$item) {
                if (in_array($key,$selected,true) && (in_array($item[1],$slugs,true) || in_array($item[5]??null,$slugs,true))) $add->execute([$standId,$item[0],$key]);
                else $remove->execute([$standId,$key]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {if ($pdo->inTransaction()) $pdo->rollBack(); throw $e;}
    }

    public static function inMonth(array $window,int $month): bool
    {
        [,,$start,$end]=$window;
        return $start<=$end ? $month>=$start && $month<=$end : $month>=$start || $month<=$end;
    }
}
