# Staging bei Webgo

## Stand vom 2. Dezember 2026

Der Betreiber hat die Subdomain, das Webgo-Zertifikat und eine leere Testdatenbank angelegt. Der öffentliche TLS-Abruf von staging.landundstand.de über Cloudflare war erfolgreich (TLS 1.3). Nach der Ausstellung lieferte die Startseite HTTP 403, beide Zuordnungsdateien unter /.well-known/ lieferten HTTP 404. Es gab bei diesen drei Abrufen keine Weiterleitung. Die Verbindung von Cloudflare zum Origin und der Datenbankzugang sind noch nicht verifiziert.

## Webroot beim ersten Upload prüfen

1. Aus dem NAS-Verzeichnis `mobile-app/artifacts/qa/webgo-staging/01-Webroot/` den **Inhalt** in den leeren Projektordner der Staging-Subdomain hochladen. Dadurch entstehen dort `public/staging-pfadpruefung.txt` und die harmlose Kontrolldatei `staging-ordnerpruefung.txt` neben `public/`.
2. Im Webgo-Kundenportal ausschließlich das Ziel von `staging.landundstand.de` auf das Unterverzeichnis `public/` dieses Projektordners setzen. Das Ziel ist ein Verzeichnis, keine URL-Weiterleitung.
3. Über HTTPS muss `/staging-pfadpruefung.txt` direkt HTTP 200 mit dem Inhalt der öffentlichen Prüfdatei liefern. `/staging-ordnerpruefung.txt` und `/public/staging-pfadpruefung.txt` dürfen keinen Marker ausliefern. Erst danach die privaten Backend-Dateien und eine gesondert übertragene Staging-Konfiguration bereitstellen.

## Weitere Einrichtung und spätere Updates

- Das Deployment übernimmt der Betreiber. Einen geprüften Release-Vollstand bei Erstinstallation so kopieren, dass `app/`, `config/`, `vendor/` und `bootstrap.php` neben `public/` liegen. Für spätere Updates die zum installierten Vorgänger passenden Änderungen unter Beibehaltung der Struktur einspielen. Commit, Release, Backup und Testergebnis im Deployment-Protokoll festhalten. Datenbankmigrationen separat kontrollieren, da der Vollstand von 1.2.117 kein Verzeichnis `database/` enthält.
- Staging-Schlüssel und Datenbankzugang gehören in eine private Konfiguration neben `public/`. Vor der ersten Migration Datenbankname, angemeldeten Benutzer und dessen Rechte gegen die neu angelegte Testdatenbank prüfen. Nur synthetische Testdaten laden.
- Eigene Host-Adresse, eigener Anwendungsschlüssel und hostgebundene sichere Cookies. Mail ausschließlich zu einer isolierten Mail-Senke zustellen, bevor Anmelde-E-Mails erprobt werden. Produktive SMTP-, SES-, Relay- und Push-Zugänge sowie produktive Cronjobs bleiben aus dem Staging-Setup heraus.
- Vor der Freischaltung PHP-Version und Erweiterungen mit Produktion abgleichen, TLS auch zwischen Cloudflare und Webgo prüfen, `X-Robots-Tag: noindex, nofollow` sowie eine sperrende robots.txt verifizieren. Für Apple und Google müssen die öffentlichen Zuordnungsdateien ohne Anmeldung und Weiterleitung lesbar bleiben. Native API-Aufrufe benötigen Zugriff ohne Browser-Challenge. Keine Zugangstokens ins App-Bundle aufnehmen.
- Apple App Attest bei verteilten Ad-hoc- und Store-Builds mit der Umgebung des signierten Entitlements prüfen. Google Play Integrity mit verknüpftem Cloud-Projekt, öffentlichem Play-App-Signing-Fingerabdruck und serverseitiger Identität prüfen. Erst ein echter Test auf beiden Geräten belegt die Funktion.
- Staging-Deployment, Live-Deployment, EAS-Cloud-Build und Store-Upload getrennt protokollieren. Live-Deployment, Cloud-Build und interner Store-Upload benötigen jeweils die Freigabe des Betreibers.

## Webroot-Abnahme und bereitgestelltes Backend-Paket

Am 2. Dezember 2026 lieferte der öffentliche Host die exakte öffentliche Markierung direkt mit HTTP 200. Die beiden Kontrollpfade neben dem Document Root und mit doppeltem public lieferten direkt HTTP 404.

Das geprüfte ZIP unter `mobile-app/artifacts/qa/webgo-staging/Land-und-Stand-Staging-Backend-1.2.117.zip` verwendet den lokalen Release-Vollstand 1.2.117, die vorhandenen 75 unveränderten Migrationen, die regulären Kategorien und die CLI-Einstiegspunkte migrate.php und seed.php. Es enthält keine konfigurierte .env. Das Archiv lokal entpacken und den Inhalt in den Staging-Projektordner übertragen. Zuerst die beiden .htaccess-Dateien im Projektordner und in public übertragen. Die PHP-Anwendung bleibt für die Einrichtung gesperrt. Upload mit /staging-backendstand.txt und gesperrtem /index.php prüfen. Erst nach privater Konfiguration, eingerichteter Zugriffskontrolle, Mail-Senke und Prüfung der neuen Datenbank mit den Integrationstests beginnen.

## Abnahme der Staging-Datenbank

Am 2. Dezember 2026 wurde das bereitgestellte Staging-Konto über die HTTPS-Adresse von Webgo-phpMyAdmin authentifiziert. Vor dem Import bestätigte eine SQL-Abfrage die erwartete Datenbank und null Tabellen. Importiert wurden die unveränderten Migrationen 001 bis 075 aus dem bereitgestellten Backend-ZIP und die regulären Produktkategorien. Die Migrationshistorie wurde nach jedem Block und abschließend gegen alle 75 Dateinamen geprüft. Die abschließenden SQL-Abfragen ergaben 80 Tabellen, 32 Kategorien, null Stände und die vorhandene Tabelle native_app_attest_keys. Es wurde ausschließlich die separate Testdatenbank verwendet.

Die Verbindung des PHP-Prozesses im Staging-Webspace zur Datenbank und die native Attestierung sind separat zu testen. Während der Einrichtung liefert /index.php absichtlich HTTP 403. Die öffentlich erlaubte Backend-Kennung und die vier öffentlichen Dateien unter /.well-known/ entsprachen dem Paket bytegenau. Cloudflare ergänzt die robots.txt, deren abschließende Sperre erhalten ist. Die gemeldete Ablage der .env auf dem Server wurde nicht per HTTP abgefragt.

## Öffentlicher Staging-Zugang

Die Staging-Website und die App-API sind zur öffentlichen Erreichbarkeit vorgesehen. Die vorläufige Apache-Sperre im Erstinstallationspaket wird vom Betreiber durch `02-Staging-freigeben/public/.htaccess` ersetzt. Der übergeordnete Ordner bleibt gesperrt. Berechtigungen einzelner Aktionen, App-Nachweise und Website-Schutz bleiben anwendungsseitig wirksam. Die lokale Apache-Prüfung bestätigte Routing zum Einstieg mit HTTP 200 und noindex sowie HTTP 403 für .htaccess. Vor Gerätetests das Update aus 1.2.118 in den Staging-Projektordner einspielen und /api/v1/config auf JSON der Testumgebung prüfen.
