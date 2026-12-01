# APP_KEY – Verschlüsselungsschlüssel

## Abhängige Funktionen

Der `APP_KEY` wird an zwei Stellen verwendet:

1. **AES-256-GCM-Verschlüsselung** (`App\Support\Crypto`)
   - E-Mail-Adressen in `stand_followers.email_encrypted`
   - E-Mail-Adressen in `operator_permissions.email_encrypted`
   - Kontaktdaten (Telefon, Name, Adresse) in verschlüsselten Feldern der `stands`-Tabelle
   - Anfragedaten in `stand_update_requests`
   - Mail-Relay-Konversationsdaten

2. **HMAC-SHA256 E-Mail-Lookup-Hashes** (`OperatorAccessService::emailHash()`)
   - `stand_followers.email_lookup_hash`
   - `operator_permissions.email_lookup_hash`
   - `operator_magic_links.email_lookup_hash`

## Auswirkungen eines Schlüsselwechsels

Ein ungeplanter Wechsel des `APP_KEY` hat folgende Konsequenzen:

- Alle verschlüsselten E-Mail-Adressen sind nicht mehr entschlüsselbar. `Crypto::decrypt()` gibt einen leeren String zurück und protokolliert den Fehler.
- Alle E-Mail-Lookup-Hashes stimmen nicht mehr mit neuen Hash-Berechnungen überein. Magic-Link-Anmeldungen, Follower-Zuordnungen und Duplikaterkennung funktionieren nicht mehr.
- Betreiber verlieren den Zugang zu ihren Ständen.
- Bestehende Follower-Abonnements können nicht mehr zugestellt werden.
- Der Schaden ist **nicht rückgängig zu machen**, ohne den alten Schlüssel wiederherzustellen.

## Fehlererkennung

- `Crypto::deriveKey()` wirft eine `RuntimeException`, wenn `APP_KEY` leer ist oder weniger als 32 Zeichen hat.
- `Crypto::decrypt()` protokolliert einen Fehler über `error_log()`, wenn die Entschlüsselung fehlschlägt (falscher Schlüssel, beschädigte Daten, ungültiges Format).
- Der Notification-Worker prüft das Entschlüsselungsergebnis und markiert Einträge mit `decryption_or_validation_failed`, statt sie stillschweigend zu überspringen.

## Sichere Aufbewahrung

- Der produktive `APP_KEY` darf **ausschließlich** in der `.env`-Datei auf dem Produktionsserver stehen.
- Der Schlüssel darf **niemals** ins Repository committed, in Logs ausgegeben oder in E-Mails versendet werden.
- Ein Backup des Schlüssels muss **getrennt vom Datenbank-Backup** aufbewahrt werden (z. B. verschlüsselter Passwort-Manager, separater Tresor).
- Ohne den korrekten `APP_KEY` ist ein Datenbank-Backup der verschlüsselten Felder wertlos.

## Schlüsselformat

- Mindestens 32 Zeichen, idealerweise kryptographisch zufällig generiert.
- Beispiel-Erzeugung: `php -r "echo bin2hex(random_bytes(32));"` (erzeugt 64 Hex-Zeichen).

## Schlüsselrotation

Eine Schlüsselrotation erfordert die gleichzeitige Neuverschlüsselung aller betroffenen Datenbankfelder und die Neuberechnung aller Lookup-Hashes. Dies ist ein komplexer Vorgang, der bei tatsächlichem Bedarf als separates Projekt implementiert werden sollte.
