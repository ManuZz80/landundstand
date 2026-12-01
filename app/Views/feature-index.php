<div class="content-shell news-index-page feature-index-page">
    <p class="eyebrow">Land &amp; Stand entwickelt sich weiter</p>
    <h1>Neue Funktionen bei Land &amp; Stand</h1>
    <p class="intro">Verfolge Schritt für Schritt, welche Funktionen, Verbesserungen und Fehlerkorrekturen zur Plattform hinzugekommen sind.</p>

    <section class="news-editorial news-editorial--intro" id="feature-editorial-intro" aria-labelledby="feature-editorial-intro-title">
        <h2 id="feature-editorial-intro-title">Wie Land &amp; Stand regionale Angebote sichtbarer macht</h2>
        <p>Land &amp; Stand hilft dabei, kleine Verkaufsstände, Hofläden, Marktstände und mobile Verkaufsangebote in Brandenburg leichter zu entdecken. Viele dieser Orte liegen abseits großer Einkaufsstraßen, werden von Familien, landwirtschaftlichen Betrieben oder engagierten Selbstvermarktern geführt und sind online nur schwer zu finden. Genau hier setzt die Plattform an: Eine übersichtliche <a href="/">Suche nach Verkaufsständen</a> verbindet regionale Anbieter mit Menschen, die Eier, Honig, Gemüse, Marmelade, Holz oder andere Erzeugnisse aus ihrer Umgebung kaufen möchten. Dadurch werden auch kleine, saisonal geöffnete Angebote über Ortsgrenzen hinweg dauerhaft auffindbar.</p>
        <p>Auf dieser Seite dokumentieren wir, wie Land &amp; Stand Schritt für Schritt weiterentwickelt wird. Neue Funktionen werden einzeln vorgestellt, Fehlerkorrekturen bleiben als Bugfixing sichtbar und kleinere Verbesserungen an bestehenden Abläufen werden als Usability-Fixes gebündelt. Dadurch lässt sich nachvollziehen, welche Möglichkeiten inzwischen verfügbar sind und wie die Bedienung für Besucher und Betreiber verbessert wurde. Die Einträge sind bewusst chronologisch angeordnet, verzichten aber auf Datumsangaben und technische Release-Bezeichnungen.</p>
        <p>Im Mittelpunkt steht immer ein praktischer Nutzen: Interessierte sollen passende regionale Verkaufsstellen finden, während Betreiber ihre Angebote selbstständig und verständlich präsentieren können. Dazu gehören öffentliche Standseiten, Karten- und Umkreissuche, Bilder, Öffnungszeiten, Produktangaben, Neuigkeiten und Hinweise zu besonderen Verkaufsterminen. Wer einen bislang fehlenden Ort kennt, kann ihn kostenlos über <a href="/stand-melden">Stand melden</a> vorschlagen. Bestehende Betreiber erhalten einen geschützten Bereich, in dem sie ihre Angaben aktualisieren und Neuigkeiten veröffentlichen können.</p>
    </section>

    <section class="news-section" id="plattform" aria-labelledby="platform-news-title">
        <h2 id="platform-news-title">Die Feature-Chronologie</h2>
        <?php
        $typeLabels = ['feature' => 'Feature', 'bugfix' => 'Bugfixing', 'usability' => 'Usability-Fix'];
        $typeClasses = ['feature' => '', 'bugfix' => 'platform-news-item--bugfix', 'usability' => 'platform-news-item--usability'];
        ?>
        <p class="platform-news-summary">Features, Bugfixing-Schritte und gebündelte Usability-Fixes – die neuesten Einträge stehen oben, ohne Datumsangaben.</p>
        <div class="news-index-list platform-news-list">
            <?php foreach (array_reverse($platformNews) as $item): ?>
                <article class="panel news-index-item platform-news-item <?= e($typeClasses[$item['type']]) ?>" id="<?= e($item['id']) ?>">
                    <p class="feature-category"><?= e($typeLabels[$item['type']]) ?></p>
                    <h3><?= e($item['title']) ?></h3>
                    <p><?= e($item['body']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="news-editorial news-editorial--outro" id="feature-editorial-outro" aria-labelledby="feature-editorial-outro-title">
        <h2 id="feature-editorial-outro-title">Regionale Produkte und Verkaufsstellen einfacher entdecken</h2>
        <p>Regionale Direktvermarktung ist vielfältig. Manche Verkaufsstellen sind rund um die Uhr als Selbstbedienungsstand geöffnet, andere verkaufen zu festen Marktzeiten oder fahren mit einem Verkaufswagen mehrere Haltepunkte an. Hofläden ergänzen ihr dauerhaftes Sortiment gelegentlich um Veranstaltungen, saisonale Angebote oder besondere Aktionstage. Land &amp; Stand bildet diese Unterschiede möglichst verständlich ab, damit Besucher nicht nur einen Punkt auf der Karte sehen, sondern bereits vor der Fahrt wissen, welches Angebot sie erwartet.</p>
        <p>Jede Erweiterung soll eine konkrete Aufgabe einfacher machen. Filter helfen bei der Suche nach bestimmten Produkten oder Verkaufsstellenarten. Kartenansichten erleichtern die Orientierung, während aussagekräftige Detailseiten Öffnungszeiten, Sortiment, Zahlungsarten und Bilder zusammenführen. Aktuelle Meldungen der eingetragenen Verkaufsstände stehen bewusst auf einer <a href="/neuigkeiten">eigenen Neuigkeiten-Seite</a>. So bleibt diese Feature-Chronologie eine klare Dokumentation der Plattform, getrennt von den laufenden Informationen der Anbieter.</p>
        <p>Auch die technische Entwicklung folgt diesem Ziel. Verbesserungen an Suche, Kartenansicht, mobilen Ansichten und barrierearmen Bedienelementen sollen den Zugang so einfach wie möglich machen. Funktionen für Fotos, Bewertungen, Teilen, Folgen und persönliche Beitragsvorlagen helfen dabei, interessante Verkaufsstellen weiterzuempfehlen und Neuigkeiten bekannt zu machen. Gleichzeitig werden Fehler behoben, Abläufe vereinfacht und unnötige Hürden entfernt. Die Kategorien Feature, Bugfixing und Usability-Fix zeigen deshalb nicht nur neue Werkzeuge, sondern auch die kontinuierliche Pflege der Plattform.</p>
        <p>Land &amp; Stand versteht sich als kostenloser Wegweiser zu guten Produkten vom Wegesrand. Das Angebot richtet sich an Verbraucher, private Verkaufsstände, landwirtschaftliche Betriebe, gewerbliche Anbieter, Markthändler und Hofläden in Brandenburg. Weitere Informationen zur Nutzung und zu den Möglichkeiten für Betreiber stehen auf der Seite <a href="/fuer-anbieter">Für Anbieter</a>. Wer mehr über Idee und Motivation erfahren möchte, findet die Hintergründe unter <a href="/ueber-uns">Über uns</a>. Die hier gesammelten Entwicklungsschritte zeigen dauerhaft nachvollziehbar, wie aus diesem Anspruch konkrete Funktionen für die Region entstehen.</p>
    </section>
</div>

<script nonce="<?= e(CSP_NONCE) ?>" src="/assets/js/feature-index.js?v=2" defer></script>
