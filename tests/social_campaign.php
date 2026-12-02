<?php
declare(strict_types=1);
ob_start();
require __DIR__ . '/bootstrap.php';
require BASE_PATH . '/app/Support/functions.php';
require __DIR__ . '/support/SocialCampaignFixture.php';

use App\Services\SocialCampaignTemplates as Templates;
use App\Services\SocialCampaignService as Campaign;
use App\Services\OperatorFeatureNoticeService;
use App\Support\Database;
use App\Support\OperatorAuth;
use App\Support\Csrf;
use App\Controllers\SocialCampaignController;
use App\Repositories\StandRepository;

$results = [];
$fixture = null;
function socialCheck(string $name, callable $test): void {
    global $results;
    try { $test(); $results[$name] = ['passed' => true]; }
    catch (Throwable $e) { $results[$name] = ['passed' => false, 'cause' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]; }
}
try {
    $fixture = SocialCampaignFixture::create();
    $pdo = Database::connection();
    $service = new Campaign();
    $repo = new StandRepository();
    $stand = $service->standData($repo->findPublished($fixture['slugs']['custom']));
    $automatic = $service->standData($repo->findPublished($fixture['slugs']['automatic']));
    $actor = Campaign::actor($fixture['identity']);
    $url = canonical('stand/' . $stand['slug']);
    $templates = Templates::forStand($stand, $url);
    socialCheck('200 original templates / 50 per channel / stable unique IDs', function () use ($templates) {
        assert_true(count(Templates::all()) === 200, 'count');
        assert_true(count(array_unique(array_column(Templates::all(), 'id'))) === 200, 'unique ids');
        foreach ($templates as $rows) assert_true(count($rows) === 50, 'channel count');
        foreach (Templates::all() as $row) assert_true(!str_contains($row['body'], 'Redaktionsnotiz') && !str_contains($row['body'], '[BILDLINK]'), 'editorial metadata');
        $source = str_replace("\r\n", "\n", file_get_contents(BASE_PATH . '/docs/social-campaign/editorial-source.txt'));
        foreach (Templates::all() as $row) {
            assert_true(str_contains($source, $row['body']), 'Original editorial text not preserved: ' . $row['id']);
        }
        $whatsApp = array_values(array_filter(Templates::all(), static fn(array $row): bool => $row['channel'] === 'whatsapp_status'));
        assert_true($whatsApp[0]['title'] === 'Kleines Update'
            && $whatsApp[0]['body'] === "Hallo! Ich wollte dir kurz etwas zeigen: Unser Verkaufsstand ist jetzt auch auf Land & Stand zu finden. Vielleicht magst du mal reinschauen.\n[STANDLINK]", 'corrected first WhatsApp direct message');
        assert_true($whatsApp[49]['title'] === 'Zum Schluss'
            && $whatsApp[49]['body'] === "Zum Schluss noch eine kleine Nachricht von mir: Unser Verkaufsstand ist auf Land & Stand zu finden. Vielleicht schaust du ja mal vorbei.\n[STANDLINK]", 'corrected last WhatsApp direct message');
    });
    socialCheck('Real name, generated name and missing locality', function () use ($stand, $automatic, $url) {
        $template = Templates::all()[0];
        assert_true(str_contains(Templates::personalize($template, $stand, $url), 'Miras Hofladen'), 'real name missing');
        $body = Templates::personalize($template, $automatic, $url);
        assert_true(!str_contains($body, 'Gemüse in Dahme/Mark') && str_contains($body, 'Unser Verkaufsstand in Dahme/Mark'), 'synthetic name');
        $automatic['locality'] = '';
        assert_true(Templates::personalize($template, $automatic, $url) === null, 'missing town filtering');
        foreach (Templates::forStand($automatic, $url) as $rows) {
            assert_true(count($rows) > 0, 'no fallback templates');
            foreach ($rows as $row) assert_true(!preg_match('/\[[A-Z_]+\]/', $row['body']), 'unresolved placeholder');
        }
        $automatic['approved_category_slugs'] = ['eier'];
        $automatic['locality'] = 'Dahme/Mark';
        assert_true(str_contains(Templates::personalize($template, $automatic, $url), 'Unser Eierstand'), 'approved product reference');
        assert_true(Templates::personalize(array_replace($template, ['active' => false]), $stand, $url) === null, 'inactive template');
    });
    socialCheck('Account notice persists across stands and existing accounts', function () use ($fixture) {
        $notice = new OperatorFeatureNoticeService();
        assert_true($notice->pending($fixture['identity'], Templates::CAMPAIGN), 'new notice');
        $notice->acknowledge($fixture['identity'], Templates::CAMPAIGN);
        $notice->acknowledge($fixture['identity'], Templates::CAMPAIGN);
        assert_true(!$notice->pending($fixture['identity'], Templates::CAMPAIGN), 'persistent dismissal');
    });
    socialCheck('Navigation and automatic copy/image/share tracking remain separate and deduplicated', function () use ($service, $stand, $actor, $templates, $pdo) {
        $base = ['draft_id' => str_repeat('b',32), 'channel' => 'facebook_personal', 'template_id' => 'facebook_personal-01', 'image_kind' => 'none'];
        $before = $service->statistics('all')['totals'];
        foreach (['generator_opened','category_selected','preview_viewed','template_changed'] as $action) $service->record((int)$stand['id'], $actor, $base + ['action' => $action, 'event_id' => bin2hex(random_bytes(16))], $templates);
        $after = $service->statistics('all')['totals'];
        assert_true((int)$after['operators'] === (int)$before['operators'] + 1, 'distinct operator');
        foreach (['stands','copied','images','shared'] as $key) assert_true((int)$before[$key] === (int)$after[$key], 'preview counted as use: ' . $key);
        foreach (Campaign::RELEVANT as $action) {
            $event = $base + ['action' => $action, 'event_id' => bin2hex(random_bytes(16))];
            $service->record((int)$stand['id'], $actor, $event, $templates);
            $service->record((int)$stand['id'], $actor, $event, $templates);
        }
        $after = $service->statistics('all')['totals'];
        foreach (['stands','copied','images','shared'] as $key) assert_true((int)$after[$key] === (int)$before[$key] + 1, 'counter / duplicate: ' . $key);
        assert_true(in_array('facebook_personal-01', $service->recent((int)$stand['id'], $actor)), 'recent templates');
        foreach (['today','7','30','all'] as $period) assert_true(count($service->statistics($period)['events']) > 0, 'period filter');
        $pdo->prepare('UPDATE social_campaign_events SET created_at = DATE_SUB(NOW(), INTERVAL 40 DAY) WHERE actor_key = ?')->execute([$actor]);
        assert_true((int)$service->statistics('30')['totals']['copied'] === (int)$before['copied'], 'time filter cutoff');
        $pdo->prepare('UPDATE social_campaign_events SET created_at = NOW() WHERE actor_key = ?')->execute([$actor]);
    });
    socialCheck('Isolated campaign uploads / gallery ownership / expiry', function () use ($service, $stand, $actor, $fixture, $pdo) {
        $before = $service->gallery($stand);
        $upload = $service->upload((int)$stand['id'], $actor, ['error' => UPLOAD_ERR_OK, 'size' => filesize($fixture['source']), 'tmp_name' => $fixture['source']]);
        assert_true($service->gallery($stand) === $before, 'gallery modified');
        assert_true($service->imagePath($stand,$actor,'gallery',$fixture['photos']['custom'][0]) !== null, 'main photo unavailable');
        assert_true($service->imagePath($stand,$actor,'gallery',$fixture['photos']['foreign'][0]) === null, 'foreign photo accessible');
        assert_true($service->imagePath($stand,str_repeat('c',64),'upload',$upload['id']) === null, 'wrong actor');
        $path = $service->imagePath($stand,$actor,'upload',$upload['id']);
        assert_true(is_file($path), 'private image');
        $pdo->prepare('UPDATE social_campaign_images SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE id = ?')->execute([$upload['id']]);
        assert_true($service->imagePath($stand,$actor,'upload',$upload['id']) === null, 'expired image');
        $service->purge();
        assert_true(!is_file($path), 'expired image not deleted');
    });
    socialCheck('Endpoint permissions and request validation', function () use ($fixture, $stand, $service, $actor, $templates) {
        $controller = new SocialCampaignController();
        unset($_SESSION['operator_access']);
        ob_start(); $controller->data($fixture['slugs']['custom']); ob_end_clean();
        assert_true(http_response_code() === 403, 'anonymous access');
        OperatorAuth::login($fixture['identity']);
        ob_start(); $controller->data($fixture['slugs']['foreign']); ob_end_clean();
        assert_true(http_response_code() === 403, 'foreign stand access');
        $_POST = [];
        ob_start(); $controller->write($fixture['slugs']['custom'], 'hinweis'); ob_end_clean();
        assert_true(http_response_code() === 419, 'missing csrf');
        $_POST = ['csrf_token' => Csrf::token()];
        ob_start(); $controller->write($fixture['slugs']['custom'], 'hinweis'); ob_end_clean();
        assert_true(http_response_code() === 200, 'valid notice request');
        ob_start(); $controller->data($fixture['slugs']['custom']); $data = json_decode(ob_get_clean(),true);
        assert_true(http_response_code() === 200 && count($data['templates']) === 4, 'data route');
        $invalid = ['action'=>'publication_confirmed','template_id'=>'facebook_personal-01','channel'=>'facebook_personal','event_id'=>str_repeat('d',32),'draft_id'=>str_repeat('d',32)];
        try { $service->record((int)$stand['id'],$actor,$invalid,$templates); throw new RuntimeException('removed manual publication confirmation accepted'); } catch (DomainException) {}
        $invalid['action'] = 'preview_viewed'; $invalid['template_id'] = 'unknown';
        try { $service->record((int)$stand['id'],$actor,$invalid,$templates); throw new RuntimeException('unknown template accepted'); } catch (DomainException) {}
    });
    socialCheck('Dashboard/admin structure and spacing', function () {
        $operator = file_get_contents(BASE_PATH . '/app/Views/operator/social-campaign.php');
        $dashboard = file_get_contents(BASE_PATH . '/app/Views/operator/dashboard.php');
        $admin = file_get_contents(BASE_PATH . '/app/Views/admin/social-campaign.php');
        $css = file_get_contents(BASE_PATH . '/public/assets/css/app.css');
        $script = file_get_contents(BASE_PATH . '/public/assets/js/social-campaign.js');
        assert_true(!str_contains($operator,'content-shell') && substr_count($admin, 'content-shell') === 1, 'nested shells');
        assert_true(str_contains($dashboard,'data-social-notice') && str_contains($dashboard,"require __DIR__ . '/social-campaign.php'"), 'dashboard integration');
        assert_true(str_contains($css,'.operator-dashboard>#neuigkeiten-archiv{order:21}.operator-dashboard>#stand-bekannter-machen{order:22}') && str_contains($css,'.operator-dashboard>.social-feature-notice{order:-10}'), 'visual order');
        assert_true(str_contains($operator, 'class="form-stack" data-social-upload') && str_contains($admin, '<form class="form-stack"'), 'form spacing');
        assert_true(!str_contains($operator, 'social-channel-wide') && str_contains($operator, 'data-social-open-wrap'), 'compact four-channel markup');
        assert_true(str_contains($css, '.social-channel[open]{grid-column:1/-1;order:-1}')
            && str_contains($css, '.social-channel[open]{grid-column:auto;order:-1}')
            && str_contains($css, '.social-campaign>p{margin:0}'), 'selected channel is not first and full-width above the compact choices');
        assert_true(str_contains($operator, 'dashboard-card form-stack operator-feature-panel social-campaign') && str_contains($operator, 'operator-feature-intro dashboard-card__description'), 'campaign does not use shared feature-panel hierarchy');
        assert_true(str_contains($css, '.social-campaign{scroll-margin-top:6rem;min-width:0;padding:var(--dashboard-card-padding)')
            && str_contains($css, '@media(max-width:700px){.social-campaign{scroll-margin-top:12rem;padding:var(--dashboard-card-padding)')
            && str_contains($css, '.social-campaign.form-stack{gap:var(--dashboard-card-gap)}')
            && str_contains($css, '.operator-feature-intro{display:grid;gap:var(--content-gap);margin:0}'), 'campaign overview spacing does not match shared panel template');
        assert_true(!str_contains($operator, 'data-social-confirm') && !array_key_exists('publication_confirmed', Campaign::ACTIONS), 'manual publication confirmation remains');
        assert_true(strpos($operator, 'data-social-counter') < strpos($operator, 'data-social-prev'), 'counter is not above pagination actions');
        assert_true(strpos($operator, 'social-channel-help') > strpos($operator, 'social-share-actions'), 'help text is not below sharing actions');
        assert_true(str_contains($operator, 'class="button-row social-share-destinations"')
            && str_contains($operator, 'class="button secondary social-share-other" type="button" data-social-share')
            && substr_count($operator, 'data-social-share') === 1
            && substr_count($operator, 'data-social-facebook') === 1
            && !str_contains($operator, 'class="link-button" type="button" data-social-share')
            && str_contains($css, '.social-share-destinations{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap}')
            && str_contains($css, '.social-share-actions,.social-share-destinations{display:grid;grid-template-columns:minmax(0,1fr)}'), 'other-app action is not styled and grouped beside the platform action');
        assert_true(str_contains($operator, 'Bild in Zwischenablage') && str_contains($css, 'overflow:hidden'), 'clipboard or mobile textarea contract');
        assert_true(str_contains($operator, 'data-social-instagram')
            && str_contains($operator, 'Instagram öffnen')
            && str_contains($operator, 'direkt WhatsApp')
            && str_contains($operator, 'Teilen-Menü deines Geräts')
            && str_contains($operator, 'keinen zuverlässigen direkten Einstieg in einen normalen Feed-Beitrag'), 'channel-specific share guidance');
        assert_true(Templates::CHANNELS['facebook_personal'] === 'Facebook'
            && Templates::CHANNELS['facebook_groups'] === 'Facebook-Gruppen und öffentliche Seiten'
            && Templates::CHANNELS['whatsapp_status'] === 'WhatsApp-Direktnachricht', 'channel labels');
        assert_true(str_contains($operator, 'Wichtig für Facebook:')
            && strpos($operator, 'Wichtig für Facebook:') < strpos($operator, 'data-social-copy')
            && str_contains($operator, 'Facebook ihn nicht zuverlässig automatisch übernimmt'), 'Facebook copy-first guidance is visible above actions');
        assert_true(strpos($operator, 'Instagram unterstützt aus einer Webseite') < strpos($operator, 'data-social-copy')
            && substr_count($operator, 'Instagram unterstützt aus einer Webseite') === 1
            && str_contains($operator, 'Bitte prüfe Text, Bildrechte und aktuelle Angaben vor dem Teilen.'), 'Instagram guidance surrounds actions correctly');
        assert_true(!str_contains($script, 'instagram://')
            && !str_contains($script, 'instagram.com/create/select')
            && str_contains($script, "[data-social-instagram]")
            && str_contains($script, "https://www.instagram.com/"), 'Instagram opens the supported profile entry without pretending to open a composer');
        foreach (['data-social-prev','data-social-next','data-social-random','data-social-copy','data-social-share','data-social-download'] as $action) assert_true(str_contains($operator,$action), $action);
    });
} finally {
    if ($fixture) SocialCampaignFixture::cleanup($fixture);
    unset($_SESSION['operator_access']);
    ob_end_clean();
}
file_put_contents(BASE_PATH . '/QA/social-campaign-results.json', json_encode($results, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$failed = array_filter($results, static fn($row) => !$row['passed']);
echo $failed ? "NICHT OK\n" : "OK\n";
exit($failed ? 1 : 0);
