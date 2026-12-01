<article class="content-shell editorial-page">
    <p class="eyebrow">Öffentliche Schnittstelle</p>
    <h1>API-Dokumentation</h1>
    <p class="intro">Land &amp; Stand stellt eine kleine, anonym nutzbare Lese-API für Ortsvorschläge und die Suche nach veröffentlichten Verkaufsständen bereit.</p>

    <h2>Zugriff</h2>
    <ul>
        <li>Basisadresse: <code>https://www.landundstand.de</code></li>
        <li>Authentifizierung: nicht erforderlich</li>
        <li>Zugriffsart: ausschließlich lesend über <code>GET</code> und <code>HEAD</code></li>
        <li>Antwortformat: JSON; die Standsuche unterstützt zusätzlich Markdown über den <code>Accept</code>-Header</li>
    </ul>
    <p>Die öffentliche API ermöglicht keine Registrierung, Anmeldung oder Änderung von Verkaufsständen. Geschützte Betreiber- und Verwaltungsfunktionen sind nicht Bestandteil dieser API.</p>

    <h2>Endpunkte</h2>
    <h3><code>GET /api/stands</code></h3>
    <p>Durchsucht ausschließlich veröffentlichte Verkaufsstände. Unterstützte Suchparameter und Antwortschemata sind in der OpenAPI-Beschreibung dokumentiert.</p>

    <h3><code>GET /api/places</code></h3>
    <p>Liefert Ortsvorschläge für die Suchfunktion. Der Suchbegriff wird mit dem Parameter <code>q</code> übergeben.</p>

    <h3><code>GET /health</code></h3>
    <p>Liefert den technischen Betriebsstatus der Anwendung.</p>

    <h2>Maschinenlesbare Beschreibung</h2>
    <ul>
        <li><a href="/openapi.json">OpenAPI 3.1</a></li>
        <li><a href="/.well-known/api-catalog">API-Katalog nach RFC 9727</a></li>
    </ul>

    <h2>Nutzungsgrenzen</h2>
    <p>Für die öffentlichen Endpunkte gelten bestehende Rate-Limits. Es werden nur freigegebene öffentliche Daten ausgegeben. Interne Kontaktdaten, Verifizierungsnachweise, Sitzungsdaten und nicht veröffentlichte Verkaufsstände gehören nicht zur öffentlichen API.</p>
</article>
