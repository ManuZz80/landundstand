# Bewertungsbenachrichtigungen mit Varianten

## Integration

Die Betreiberbenachrichtigung wird weiterhin ausschließlich nach der administrativen Freigabe einer Bewertung erzeugt. `StandReviewService` legt dafür innerhalb derselben Datenbanktransaktion über `ReviewNotificationService` einen Versandauftrag in der bereits vorhandenen Tabelle `operator_broadcasts` an. Die vorhandene `operator_broadcast_queue` übernimmt Empfänger, Sperrung, Zustellversuche und Deduplizierung; der bestehende `process-operator-broadcast-queue.php`-Worker versendet die Nachricht. Ein zweites Versandsystem und ein zusätzlicher Cronjob sind nicht erforderlich.

Die 30 unveränderten Textvarianten liegen zentral in `ReviewNotificationVariants`. Jede Varianten-ID gehört fest zu genau einer Sternezahl und enthält gemeinsam Betreff, Überschrift und Nachrichtentext. Das bestehende `EmailTemplate` rendert Sterne, optionalen Bewertungstext, HTML- und Textdarstellung sowie den Button zur öffentlichen Standseite.

## Auswahl und Persistenz

Für jede Kombination aus Verkaufsstand und Sternezahl speichert `review_notification_variant_state` die noch nicht verwendeten Varianten-IDs des aktuellen Durchgangs. Beim Start eines neuen Durchgangs werden alle sechs IDs zufällig gemischt. Eine ID wird danach aus dem persistenten Restbestand entnommen. Der neue Durchgang beginnt nicht mit der zuletzt verwendeten Variante; drei gleiche Varianten in Folge sind damit ausgeschlossen.

Vor der Auswahl wird die vorhandene Standzeile mit `FOR UPDATE` gesperrt. Dadurch werden gleichzeitig freigegebene Bewertungen desselben Standes transaktional nacheinander verarbeitet, ohne den Zustand unterschiedlicher Stände gegenseitig zu blockieren.

Der erzeugte Versandauftrag speichert Varianten-ID, Sternezahl, Betreff, Überschrift, Nachrichtentext, optionalen Kommentar und Ziel-URL. Alle Empfänger derselben Bewertung referenzieren diesen einen Auftrag. Wiederholungsversuche rendern deshalb unverändert aus denselben gespeicherten Daten. Eine eindeutige Zuordnung zur Bewertungs-ID verhindert doppelte Aufträge.

## Produktivübernahme

Vor dem FTP-Upload von Release 1.1.15 ist nach einem Datenbankbackup die additive Migration `database/migrations/050_review_notification_variants.sql` einmalig in der Produktivdatenbank auszuführen. Danach wird das reguläre Updatepaket hochgeladen. Der bestehende Betreiber-Versandworker und dessen Cronjob bleiben unverändert in Betrieb.

## Automatisierte Nachweise

- exakt sechs Varianten je Sternezahl und insgesamt 30 eindeutige Varianten
- sichere HTML- und Textdarstellung jeder Variante mit und ohne Kommentar
- vollständige Shuffle-Bag-Durchgänge ohne Wiederholung
- persistenter Zustand über Service- und Prozessneustarts
- unabhängige Zustände je Stand und Sternezahl
- konkurrierende Freigaben ohne beschädigte Reihenfolge
- identische Variante für mehrere Betreiber und bei Zustellwiederholungen
- keine doppelte Benachrichtigung bei wiederholter Freigabe
- unveränderte Bewertungsmoderation und öffentliche Bewertungsaggregation
