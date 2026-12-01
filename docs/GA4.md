# Google Analytics 4

Die Web-Datenquelle verwendet die Measurement-ID `G-V62PBV33S3`. Das Tag wird ausschließlich durch `public/assets/js/consent.js` geladen, nachdem Googles zentrale CMP sowohl einen zulässigen Analytics-Consent-Mode-Status als auch die Publisher-Einwilligungen für Zwecke 1 und 8 zurückgemeldet hat.

## Verbindliche Property-Einstellungen

In der GA4-Web-Datenquelle muss die erweiterte Ereignismessung vollständig deaktiviert bleiben. Dadurch bleiben nur die im Projekt ausdrücklich gesendeten Ereignisse aktiv und es werden keine automatischen Such-, Formular-, Download-, Scroll- oder Link-Ereignisse ergänzt.

Google-Signale, personalisierte Werbung, User-ID und bereitgestellte Nutzerdaten dürfen für diese Einbindung nicht aktiviert werden. Datenaufbewahrung und interne Zugriffsrechte sind in der Google-Analytics-Verwaltung so restriktiv wie betrieblich möglich zu konfigurieren und regelmäßig zu prüfen.

## Ereignisse

- `page_view`: bereinigter Pfad ohne Suchparameter, Fragment, Referrer oder individuellen Seitentitel
- `stand_view`: Aufruf einer öffentlichen Stand-Detailseite ohne zusätzliche Parameter

Weitere Ereignisse dürfen nur ergänzt werden, wenn sie an den Statistik-Consent gebunden sind und weder personenbezogene Daten noch interne Kennungen oder Token enthalten.

## Widerruf

Bei einem Widerruf setzt die Consent-Steuerung den Analytics-Status auf verweigert, aktiviert die GA-Deaktivierung für die Measurement-ID und entfernt erreichbare Google-Analytics-Cookies für Host- und übergeordnete Domainpfade. Das Tag wird auf neuen Seiten ohne Statistik-Einwilligung nicht geladen.
