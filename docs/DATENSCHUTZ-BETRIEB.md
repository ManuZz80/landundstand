# Datenschutz-Betriebskonfiguration

Dieses Dokument ist eine interne Betriebsunterlage und darf nicht als öffentliche Datenschutzerklärung ausgeliefert werden.

## Anwendung

- zentrale Google-CMP: einziger Dialog für Werbung, Matomo, GA4 und Affiliate-Messung; kein paralleles lokales Consent-Cookie im aktiven CMP-Pfad
- Matomo und GA4: erst nach Publisher-Einwilligungen für Zwecke 1 und 8; HTTPS-Endpunkt, Site-ID 11, URL ohne Suchparameter
- AdSense: produktiv aktiviert; CMP-Bootstrap bei vollständig bestätigter Anwendungskonfiguration, Anzeigen ausschließlich nach gültiger TCF-/Consent-Mode-Freigabe
- ADCELL-Affiliate-Link: erst nach Publisher-Einwilligungen für Zwecke 1 und 7; sonst direkter trackingfreier Produktlink
- Geocoding: Geoapify über `https://api-eu.geoapify.com` als primäre serverseitige Hausadressenauflösung; lokale Orts- und Postleitzahldaten als Fallback; keine Schlüssel oder Adressanfragen in Anwendungslogs
- Neuigkeiten-Likes: zufälliges HttpOnly-Browser-Token erst bei aktiver Nutzung; serverseitig ausschließlich HMAC-Zuordnung zur Neuigkeit, keine E-Mail und keine IP-Adresse im Like-Datensatz; Löschung beim Unlike oder Entfernen der Neuigkeit
- Standmeldungen: nach 30 Tagen als manuelle Datenschutz-Fristprüfung vormerken
- Private Nachweisfotos: spätestens 14 Tage nach Entfernung eines Stands bereinigen
- Abgeschlossene Moderationsmeldungen: nach 365 Tagen bereinigen
- Ablauf: täglicher Worker über `removal-purger`

## Extern fortlaufend zu prüfen

- Geoapify-Auftragsverarbeitungsvereinbarung vor Produktivaktivierung abschließen beziehungsweise wirksam einbeziehen und dokumentieren
- ausschließlich das Geoapify-EU-Projekt und den EU-Endpunkt verwenden; Anbieter- und Unterauftragnehmerliste regelmäßig prüfen
- den im Entwicklungsverlauf offengelegten API-Schlüssel vor dem Produktivstart erneuern, serverseitig hinterlegen, einschränken und Verbrauchslimits überwachen
- Geoapify- und OpenStreetMap-Attribution im Standortformular nicht entfernen
- Matomo-IP-Anonymisierung aktivieren
- Matomo-Rohdaten nach 180 Tagen löschen
- Matomo-Archivberichte nach 730 Tagen löschen
- Serverlogs nach spätestens 180 Tagen rotieren und löschen
- Backups nach spätestens 30 Tagen aus der Rotation entfernen
- CMP- und gegebenenfalls TCF-Konfiguration im AdSense-Konto regelmäßig prüfen; der Anwendungscode allein belegt keine externe Zertifizierung
- ADCELL ausschließlich als gekennzeichneten Link oder lokales Banner ohne Vorabrequest einbinden

## Abnahme

- Netzwerkprotokoll vor und nach jeder Consent-Auswahl prüfen
- Keine Analyse- oder Werbeanfrage vor Zustimmung zulassen
- Geoapify-Anfragen ausschließlich serverseitig über den EU-Endpunkt zulassen; Schlüssel und vollständige Anfragen nicht protokollieren
- Keine internen Adressen, Betreiber-E-Mails oder Nachweisfotos öffentlich ausliefern
- Löschworker mit datierten Testdatensätzen prüfen
- Wiederherstellung und manuelle Löschentscheidung für Standdaten prüfen
