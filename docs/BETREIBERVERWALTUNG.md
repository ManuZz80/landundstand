# Passwortlose Betreiberverwaltung

## Ablauf

Neue Eigenmeldungen erzeugen zusammen mit dem bestehenden Standdatensatz eine Betreiber-Stand-Zuordnung. Der vorhandene E-Mail-Bestätigungsprozess markiert diese Zuordnung als verifiziert; die administrative Standfreigabe bleibt davon unabhängig.

Auf der öffentlichen Standseite kann ein Betreiber einen Verwaltungslink anfordern. Die Rückmeldung ist für bekannte und unbekannte Adressen identisch. Ein Link ist 15 Minuten gültig, wird nur gehasht gespeichert und beim ersten GET nicht verbraucht. Erst eine CSRF-geschützte POST-Bestätigung löst den Link atomar ein, regeneriert die Session-ID und richtet die Betreiber-Sitzung ein. Die Sitzung endet nach 60 Minuten Inaktivität oder spätestens nach acht Stunden.

Altbestände werden automatisch nur dann zugeordnet, wenn eine rechtzeitig abgeschlossene frühere Betreiberbestätigung nachweisbar ist. Sonstige Altbestände benötigen im Adminbereich eine dokumentierte Besitzprüfung und ausdrückliche Freigabe.

## Betreiberfunktionen

- Beschreibung, Angebot und Öffnungszeiten pflegen
- bis zu 20 bestehend abgesicherte Standbilder verwalten
- Neuigkeiten mit optionalem, neu codiertem WebP-Bild veröffentlichen, ändern und entfernen
- „Frisch aufgefüllt“ für 24 Stunden hervorheben
- bei mehreren berechtigten Ständen zwischen diesen wechseln
- sicher abmelden

Standort-, Betreiber- und E-Mail-Änderungen nutzen weiterhin den vorhandenen geprüften Änderungsweg.

## Follower und Versand

Follower wählen Neuigkeiten, Auffüllmeldungen oder beides. Ein Abonnement bleibt bis zur Double-Opt-in-Bestätigung inaktiv. E-Mail-Adressen sind verschlüsselt, für die Eindeutigkeitsprüfung wird ein HMAC verwendet. Betreiber erhalten keinen Zugriff auf Adressen oder Listen.

Benachrichtigungen landen in `notification_queue`. `bin/process-notification-queue.php` verarbeitet sie begrenzt, prüft vor dem Versand erneut Abonnement- und Standstatus und versieht jede Nachricht mit einem Abmeldelink. Betreiber können separat und freiwillig in der geschützten Standverwaltung in den Funktions-Newsletter einwilligen. Dort werden Einwilligung, Wortlaut, Version, Herkunft und Zeitpunkt gespeichert und die Einstellung kann jederzeit wieder geändert werden. Die Loginseiten selbst enthalten keine Newsletter-Abfrage.

Betreiber ohne bisherige Newsletter-Entscheidung sehen beim nächsten Aufruf ihrer geschützten Verwaltung einmalig einen hervorgehobenen Hinweis. Haupt- und Mitbetreiber erhalten den Hinweis jeweils in ihrem eigenen Zugang und entscheiden getrennt. „Später entscheiden“ blendet den Hinweis dauerhaft aus; die reguläre Newsletter-Einstellung bleibt weiterhin erreichbar.

Hauptadministratoren können unter `/admin/system/betreiber-mitteilungen` zwei strikt getrennte Versandarten einplanen. Feature-Newsletter werden an jede eingetragene Haupt- oder Mitbetreiberadresse mit eigener aktiver Einwilligung eingeplant und vor jeder Zustellung erneut geprüft. Notwendige Betriebsmitteilungen erreichen dedupliziert alle aktiven, bestätigten Haupt- und Mitbetreiberadressen, erfordern einen festgelegten betrieblichen Anlass und die ausdrückliche Bestätigung, dass die Nachricht keine Werbung oder Feature-News enthält. `bin/process-operator-broadcast-queue.php` verarbeitet die Warteschlange begrenzt. Zusätzlich verarbeitet der etablierte `bin/process-notification-queue.php` dieselbe Betreiberwarteschlange mit, damit bestehende Cron-Konfigurationen auch freigegebene Bewertungsnachrichten zuverlässig zustellen. Der Compose-Dienst `notification-worker` führt die Worker zusammen mit `process-pending-confirmations.php` minütlich aus.

Die Testmail-Funktion auf derselben Adminseite legt genau eine Nachricht an die E-Mail-Adresse des aktuell angemeldeten Hauptadministrators in diese Warteschlange. Sie prüft dadurch Queue, Cronjob und Mailtransport gemeinsam, ohne Betreiber anzuschreiben.

Die Trennung orientiert sich an [§ 7 UWG](https://www.gesetze-im-internet.de/uwg_2004/__7.html), der [DSGVO](https://eur-lex.europa.eu/legal-content/DE-EN/TXT/?from=de&uri=CELEX%3A32016R0679) und der [Orientierungshilfe der Datenschutzkonferenz zur Direktwerbung](https://www.datenschutzkonferenz-online.de/media/oh/OH-Werbung_Februar%202022_final.pdf). Betriebsmitteilungen ohne Newsletter-Einwilligung sind deshalb auf tatsächlich notwendige, nicht werbliche Informationen zu Ausfall, Wartung, Sicherheit oder erheblichen Zugangsproblemen beschränkt.

## Betrieb

1. Vor der Migration ein Datenbankbackup erstellen.
2. `php bin/migrate.php` ausführen.
3. Den `notification-worker` oder äquivalente Cronjobs für `process-notification-queue.php` und `process-pending-confirmations.php` aktivieren. Der Standard-Benachrichtigungsworker verarbeitet auch Betreiber- und Bewertungsnachrichten; `process-operator-broadcast-queue.php` kann weiterhin separat ausgeführt werden. Versandworker möglichst minütlich, den Bestätigungs-Worker mindestens alle 15 Minuten ausführen.
4. SMTP-Konfiguration und Zustellung in der Zielumgebung prüfen.
5. `php bin/purge-privacy-data.php` weiterhin täglich ausführen, damit abgelaufene Tokens und nicht mehr benötigte Abonnementdaten bereinigt werden.

Magic-Link-Routen setzen `no-referrer`, `no-store` und eine restriktive Content-Security-Policy. Matomo, GA4 und Werbung sind für Betreiberansichten deaktiviert. Die bestehende GA4-/Consent-Implementierung wurde nicht neu eingebaut oder verändert; ergänzt wurde nur der Ausschluss der neuen sensiblen Ansichten.
