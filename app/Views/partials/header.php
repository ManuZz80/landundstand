<?php $operatorStand = \App\Support\OperatorAuth::managedStandSummary(); ?>
<header class="site-header" google-side-rail-overlap="false">
    <div class="shell header-inner">
        <a class="brand" href="/" aria-label="<?= e(\App\Support\Config::appName()) ?> – Startseite" data-ux-click="navigation_main">
            <img class="brand-logo" src="<?= e($brand['logo']) ?>" width="580" height="158" alt="<?= e($brand['name'] . ' – ' . $brand['claim']) ?>">
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" data-ux-click="navigation_mobile">
            <span class="nav-toggle-icon" aria-hidden="true"><span></span><span></span><span></span></span>
            <span>Menü</span>
        </button>
        <nav id="primary-navigation" class="primary-nav" aria-label="Hauptnavigation">
            <div class="header-account">
        <?php if ($operatorStand !== null): ?>
            <div class="operator-session-actions"><a class="operator-session-marker" href="/stand/<?= e(rawurlencode($operatorStand['slug'])) ?>/verwalten" aria-label="Eingeloggt – <?= e($operatorStand['name']) ?> verwalten"><span aria-hidden="true">✓</span> Eingeloggt</a><form class="operator-header-logout" method="post" action="/stand/<?= e(rawurlencode($operatorStand['slug'])) ?>/verwalten/abmelden"><?= csrf_field() ?><button class="operator-logout-button" type="submit">Ausloggen</button></form></div>
        <?php else: ?><a class="operator-login-action operator-login-standalone" href="/betreiber-login">Betreiber-Login</a><?php endif; ?>
            </div>
            <?php foreach ($navigation['items'] as $item): ?>
                <a class="nav-link<?= $item['href'] === '/' ? ' nav-search-action' : '' ?><?= $item['active'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?> data-ux-click="navigation_main"><?= e($item['label']) ?></a>
            <?php endforeach; ?>
            <a class="nav-action<?= $navigation['submissionActive'] ? ' is-active' : '' ?>" href="/stand-melden"<?= $navigation['submissionActive'] ? ' aria-current="page"' : '' ?> data-ux-click="submission_cta" data-ux-visible="submission_cta">Stand eintragen</a>
        </nav>
    </div>
</header>
