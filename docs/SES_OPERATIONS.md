# Amazon SES – Betrieb und kontrollierte Aktivierung

## Feste Architektur

- Region: `eu-central-1` (Frankfurt)
- Versand: SES SMTP mit STARTTLS auf Port 587
- Identität: `landundstand.de`, Easy DKIM mit 2048 Bit
- getrennte MAIL-FROM-Domain: `bounce.landundstand.de`
- Konfigurationsset: `landundstand-production`
- Ereignisse: SNS-Thema `landundstand-ses-events` an `POST /webhooks/aws-ses`
- bestehende Webgo-Postfächer und der Root-MX bleiben unverändert
- der geschützte Kontaktweg verwendet bei `MAIL_PROVIDER=ses_smtp` SES für ausgehende Nachrichten, behält aber `kommunikation@landundstand.de` als sichtbaren Absender und Antwortadresse; eingehende Antworten werden weiterhin über das Webgo-Postfach verarbeitet

## Aktivierungsschranken

SES darf erst produktiv aktiviert werden, wenn alle Punkte erfüllt sind:

1. Domain, DKIM und MAIL FROM stehen in SES auf `SUCCESS`.
2. Der Produktionszugang ist freigegeben (50.000 Nachrichten je 24 Stunden, maximal 14 Nachrichten pro Sekunde).
3. Ein ausschließlich zum Versand berechtigter IAM-/SMTP-Zugang ist vorhanden; Zugangsdaten liegen nur in der geschützten produktiven `.env` außerhalb von `public/` und niemals im Repository oder Release.
4. Migration `072_ses_delivery_events.sql` ist nach einem vollständigen Datenbankbackup ausgeführt.
5. Das SNS-HTTPS-Abonnement ist bestätigt und ein signiertes Testereignis erscheint in der E-Mail-Historie.
6. Der administrative Zustelltest hat je eine Nachricht an Outlook, Gmail und Web.de versendet; Annahme, tatsächliche Zustellung und Spam/Junk werden pro Empfänger geprüft. Weitere Microsoft-Domänen können bei Bedarf in einem getrennten Lauf mit einer passenden Outlook-Testadresse geprüft werden.
7. AWS-DPA/AVV und Datenschutzhinweise sind dokumentiert.

Erst danach wird `MAIL_PROVIDER=ses_smtp` gesetzt. Bis dahin bleibt `MAIL_PROVIDER=smtp` aktiv.

## Erforderliche Servervariablen

Die Namen stehen in `.env.example`. Produktive Werte werden weder in diese Dokumentation noch in Logs, Tickets oder Releases kopiert. `SES_SNS_TOPIC_ARN` muss exakt dem eingerichteten Thema entsprechen. `SES_CONFIGURATION_SET` bleibt `landundstand-production`.

## Ereignisse und Datenschutz

Der öffentliche Webhook akzeptiert ausschließlich korrekt signierte SNS-Nachrichten aus Frankfurt und dem konfigurierten Thema. Gespeichert werden nur die Anbieter-Nachrichtenkennung, Ereignisart und Zeitpunkte. SNS-Nachrichten werden über einen stabilen Hash dedupliziert. Vollständige Ereignispayloads, Nachrichtentexte sowie Magic-Link- und Bestätigungstokens werden nicht gespeichert.

## Rückfall

Bei einem Problem wird ausschließlich `MAIL_PROVIDER=smtp` wiederhergestellt. Nach bestätigter Annahme einer Nachricht darf kein automatischer Versand über den zweiten Anbieter erfolgen, weil dadurch Doppelzustellungen entstehen könnten. DNS-Einträge für SES können für die Diagnose bestehen bleiben; der Webgo-MX wird nicht verändert.

## Kosten

Der bestätigte Plan ist Essentials ohne feste Monatsgebühr. Das Monatsbudget `Land und Stand Monatskosten` warnt bei 85 Prozent, 100 Prozent und prognostizierten 100 Prozent eines Budgets von 5 USD; `info@landundstand.de` ist als Empfänger verifiziert. Das Budget ist keine harte Ausgabengrenze. Dedizierte IPs, globale Endpunkte, Mail Manager und andere kostenpflichtige Add-ons werden nicht aktiviert.
