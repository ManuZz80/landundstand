# Fester Hinweis bei Stand-Neuigkeiten

Normale Neuigkeiten und der optionale feste Hinweis sind voneinander unabhängig. Auf der Standdetailseite können gleichzeitig die neueste noch aktive 24-Stunden-Neuigkeit und genau ein fester Hinweis erscheinen.

## Betreiberablauf

- Eine neue Meldung ist standardmäßig 24 Stunden sichtbar.
- Mit der kompakten Checkbox „Fester Hinweis“ wird sie ohne Ablauf veröffentlicht und ersetzt den bisherigen festen Hinweis.
- Die allgemeine Anzeige fester Hinweise und die Auswahl an einer aktuell veröffentlichten Meldung speichern sich unmittelbar beim Anklicken.
- Beim Deaktivieren oder Ersetzen wandert der bisherige feste Hinweis sofort ins Neuigkeiten-Archiv.
- Das Bearbeiten von Text oder Bild verändert den festen Status nicht und erzeugt keine neue Follower-Benachrichtigung.

Im Betreiber-Dashboard stehen aktuelle und archivierte Meldungen in getrennten, einklappbaren Bereichen. Abgelaufene oder entfernte Meldungen lassen sich aus dem Archiv erneut als normale 24-Stunden-Meldung oder als fester Hinweis veröffentlichen.

## Datenmodell

Migration 060 ergänzt `stands.fixed_news_enabled` und `stand_news.is_fixed`. Der `FixedNewsService` sperrt Stand und Auswahl innerhalb einer Transaktion und stellt sicher, dass je Stand höchstens eine veröffentlichte Meldung fest ist.

Migration 061 ergänzt `stand_news.expires_at`. Migration 062 versieht bestehende normale Meldungen ohne Ablauf nachträglich mit `published_at + 24 Stunden`; bestehende feste Hinweise bleiben unverändert.

Öffentliche Lese-, Bild- und Like-Pfade prüfen denselben Sichtbarkeitszustand. Ein Bereinigungs-Cronjob ist nicht erforderlich.
