<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';

$pdo = App\Support\Database::connection();
$pdo->beginTransaction();
$rendered = [];
try {
    $slug = 'qa-compact-layout-' . bin2hex(random_bytes(4));
    $pdo->prepare("INSERT INTO stands (public_id, slug, name, locality, postal_code, latitude, longitude, status) VALUES (?, ?, 'Kleiner Gartenstand', 'Dahme', '15936', 51.87, 13.43, 'published')")->execute([strtoupper(bin2hex(random_bytes(13))), $slug]);
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO stand_categories (stand_id, category_id, publication_status) SELECT ?, id, 'approved' FROM categories WHERE is_active=1 ORDER BY id LIMIT 1")->execute([$id]);
    $base = (new App\Repositories\StandRepository())->findPublished($slug);
    foreach (['empty', 'rich', 'mobile', 'farm', 'unknown'] as $variant) {
        $minimal = in_array($variant, ['empty', 'unknown'], true);
        $stand = array_replace($base, [
            'name' => $minimal ? 'Kleiner Gartenstand' : 'Regionaler Hofstand mit saisonalen Angeboten',
            'exact_offer' => $minimal ? 'Nüsse, Kürbisse, Obst (Angebot je nach Ertrag und Ernte)' : "Eier, Honig, Kartoffeln, Äpfel, Birnen, Kürbisse, Marmelade, Gemüse und Blumen.
Unser Sortiment wechselt mit der Ernte. Bitte Hinweise zur Verfügbarkeit beachten.",
            'description' => $minimal ? '' : 'Regionale Produkte direkt vom Hof. Eigene Behälter sind willkommen.',
            'categories' => $minimal ? ['Obst', 'Nüsse'] : ['Eier', 'Honig', 'Kartoffeln', 'Obst', 'Gemüse', 'Blumen', 'Marmelade'],
            'availability_text' => $minimal ? 'Vorwiegend im Herbst' : 'Montag bis Samstag, 8–18 Uhr. Sonn- und Feiertage geschlossen.',
            'location_description' => 'Am Teich, schräg gegenüber der Bushaltestelle',
            'provider_type' => 'Privater Stand', 'trust_box' => 1,
            'public_marker_precision' => 'approximate', 'fixed_news_enabled' => 1,
            'accepts_paypal' => !$minimal, 'accepts_wero' => !$minimal,
        ]);
        if ($variant === 'unknown') { $stand['availability_text'] = ''; $stand['exact_offer'] = ''; }
        $news = $minimal ? [] : [
            ['id'=>90001, 'body'=>'Heute frisch geerntet: Äpfel und Kürbisse. Nur solange der Vorrat reicht.', 'published_at'=>'2026-11-08 09:00:00', 'image_file_name'=>'fixture.webp', 'image_width'=>1254, 'image_height'=>1254, 'like_count'=>4],
            ['id'=>90002, 'body'=>'Bitte passend bezahlen. Unsere Preisliste bleibt als fester Hinweis sichtbar.', 'published_at'=>'2026-11-01 09:00:00', 'image_file_name'=>null, 'is_fixed'=>1, 'like_count'=>0],
        ];
        $reviews = $minimal ? [] : [['rating'=>5, 'comment'=>'Ein schöner Stand mit gut lesbaren Hinweisen und frischem regionalen Angebot.', 'submitted_at'=>'2026-11-07 08:42:00', 'published_at'=>'2026-11-07 10:00:00', 'visit_date'=>'2026-11-06']];
        $mobileRouteStops = $variant === 'mobile' ? [['weekday_label'=>'Montag', 'stop_name'=>'Marktplatz', 'arrival_time'=>'09:00', 'departure_time'=>'11:00', 'postal_code'=>'15936', 'locality'=>'Dahme', 'recurrence'=>'weekly', 'notes'=>'Am Brunnen', 'latitude'=>51.87, 'longitude'=>13.43]] : [];
        $standEvents = $variant === 'farm' ? [['title'=>'Erntetag auf dem Hof', 'event_date'=>'2026-11-20', 'start_time'=>'10:00:00', 'end_time'=>'16:00:00', 'description'=>'Frische Erzeugnisse entdecken.']] : [];
        $photos = $minimal ? [] : [['id'=>90001, 'alt_text'=>'Standfoto für Layoutprüfung', 'width'=>1254, 'height'=>1254]];
        ob_start();
        $viewData = compact('stand','news','reviews','mobileRouteStops','standEvents','photos') + ['reviewSummary'=>['count'=>count($reviews),'average'=>$reviews ? 5 : null], 'categoryLandings'=>[], 'otherLocations'=>[]];
        App\Support\View::render('stand-detail', $viewData, $stand['name']);
        $html = (string) ob_get_clean();
        $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xp = new DOMXPath($doc);
        $ids = $news ? ['angebot','neuigkeiten','verkaufszeiten','standort','stand-published-reviews','erfahrungen'] : ['angebot','verkaufszeiten','standort','stand-published-reviews','erfahrungen'];
        assert_true($xp->query('//*[@id="neuigkeiten"]')->length === ($news ? 1 : 0), 'Empty news box omitted');
        $previous = -1;
        foreach ($ids as $anchor) {
            assert_true($xp->query('//*[@id="' . $anchor . '"]')->length === 1, $variant . ': unique anchor ' . $anchor);
            $position = strpos($html, 'id="' . $anchor . '"');
            assert_true($position > $previous, $variant . ': document reading order ' . $anchor);
            $previous = $position;
        }
        assert_true($xp->query('//article[contains(@class,"stand-detail")]//*[contains(concat(" ",normalize-space(@class)," ")," content-shell ")]')->length === 0, 'No nested content shells');
        assert_true($xp->query('//form[@id="stand-review-form"]//input[@name="rating"]')->length === 5, 'Five accessible star controls');
        assert_true($xp->query('//form[@id="stand-review-form"]//textarea[@name="comment"]')->length === 1, 'Review comment retained');
        assert_true($xp->query('//*[@id="stand-map-open"]')->length === 1, 'Map action retained');
        assert_true($xp->query('//div[@class="stand-share" and @data-share-panel]')->length === 1, 'Share controls retained');
        assert_true($xp->query('//*[@id="stand-published-reviews"]/div[contains(@class,"section-heading-row")]/h2')->length === 1, 'Review heading row');
        assert_true($xp->query('//*[@id="stand-published-reviews"]/div[contains(@class,"section-heading-row")]//a[@href="#stand-review-form"]')->length === 1, 'Review shortcut shares heading row');
        if ($reviews) {
            assert_true(str_contains($html, '07.11.2026, 08:42 Uhr'), 'Published review shows its submission date and time');
            assert_true(str_contains($html, 'datetime="2026-11-07T08:42:00"'), 'Published review exposes a machine-readable submission timestamp');
        }
        assert_true($xp->query('//*[@id="neuigkeiten"]//article')->length === count($news), 'News retained');
        assert_true($xp->query('//*[contains(@class,"photo-grid")]/img')->length === count($photos), 'Photos retained');
        if ($photos) assert_true(strpos($html, 'class="photo-grid"') < strpos($html, 'id="angebot"'), $variant . ': photos appear before stand content');
        assert_true($xp->query('//*[@id="mobile-route-heading"]')->length === ($mobileRouteStops ? 1 : 0), 'Mobile timetable retained');
        assert_true($xp->query('//*[@id="stand-events-heading"]')->length === ($standEvents ? 1 : 0), 'Events retained');
        assert_true($xp->query('//article[contains(@class,"stand-detail")]/div[contains(@class,"stand-name-row")]/h1/following-sibling::button[contains(@class,"favorite-toggle")]')->length === 1, 'Title precedes favorite heart');
        assert_true(str_contains($html, 'Privater Stand in 15936 Dahme'), 'Stand type precedes postal code and locality');
        assert_true($xp->query('//details[@id="erfahrungen" and not(@open)]/summary/h2')->length === 1, 'Review collapsed by default');
        assert_true($xp->query('//details[@id="folgen" and not(@open)]/summary/h2')->length === 1, 'Follow collapsed by default');
        assert_true($xp->query('//details[@id="kontakt"]/summary/h2 | //details[@id="melden"]/summary/h2')->length === 2, 'Action disclosures use uniform headings');
        assert_true($xp->query('//p[contains(@class,"stand-entry-note")]')->length === 0, 'Redundant stand-entry note is omitted');
        assert_true(strpos($html, 'id="erfahrungen"') < strpos($html, 'id="folgen"'), $variant . ': review precedes follow');
        assert_true(strpos($html, 'id="folgen"') < strpos($html, 'class="stand-social-row"'), $variant . ': follow precedes social controls');
        assert_true(strpos($html, 'class="stand-social-row"') < strpos($html, 'id="kontakt"'), $variant . ': social controls precede contact');
        if ($reviews) {
            assert_true($xp->query('//details[@id="bewertung-melden"]/summary/h2')->length === 1, 'Review report uses uniform heading');
            assert_true(strpos($html, 'id="kontakt"') < strpos($html, 'id="bewertung-melden"') && strpos($html, 'id="bewertung-melden"') < strpos($html, 'id="melden"'), $variant . ': contact, review report and correction report order');
        } else assert_true(strpos($html, 'id="kontakt"') < strpos($html, 'id="melden"'), $variant . ': contact precedes correction report');
        assert_true($xp->query('//*[@id="stand-published-reviews"]/ancestor::details')->length === 0, 'Published reviews remain visible');
        $rendered[$variant] = str_replace(['/media/stand-photo/90001.webp','/media/stand-news/90001.webp'], '/fixtures/stand-news-2.webp', $html);
    }
    $_SESSION['flash_follow'] = 'Test-Rückmeldung Folgen';
    $_SESSION['flash_review'] = 'Test-Rückmeldung Bewertung';
    ob_start(); App\Support\View::render('stand-detail', $viewData, $stand['name']); $feedback = (string) ob_get_clean();
    $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">'.$feedback); $xp = new DOMXPath($doc);
    assert_true($xp->query('//details[@id="folgen" and @open]')->length === 1 && $xp->query('//details[@id="erfahrungen" and @open]')->length === 1, 'Feedback opens both disclosures');
    assert_true(str_contains($feedback, 'Test-Rückmeldung Folgen') && str_contains($feedback, 'Test-Rückmeldung Bewertung'), 'Feedback retained');
    $_COOKIE['landstand_followed_'.$id] = '1';
    ob_start(); App\Support\View::render('stand-detail', $viewData, $stand['name']); $following = (string) ob_get_clean();
    assert_true(!str_contains($following, 'id="folgen"'), 'Existing follower does not see subscription form');
} finally {
    unset($_SESSION['flash_follow'], $_SESSION['flash_review'], $_COOKIE['landstand_followed_'.$id]);
    if ($pdo->inTransaction()) $pdo->rollBack();
}
if (($argv[1] ?? '') === '--fixtures') {
    $directory = BASE_PATH . '/QA/STARTSEITE-UX-1.2.19/rendered';
    if (!is_dir($directory)) mkdir($directory, 0775, true);
    foreach ($rendered as $variant => $html) file_put_contents($directory . '/' . $variant . '.html', $html);
}
echo "PASS five rendered stand variants, content order, anchors, controls and conditional sections
";
