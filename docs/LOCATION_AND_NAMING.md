# Standort, Benennung und Eier-Freigabe

## Standort

Die öffentliche Meldemaske verlangt keine Koordinateneingabe. Straße und Hausnummer sind bei regulären Adressen Pflichtfelder. Nur über die ausdrückliche Auswahl „Keine offizielle Straßenadresse vorhanden“ können beide entfallen; in diesem Fall werden eine genaue Standortbeschreibung und die direkte Auswahl auf der Karte verpflichtend. Ein Standort wird entweder nach einer serverseitigen Adresssuche oder direkt auf der Karte gewählt und anschließend ausdrücklich bestätigt. Straße und Hausnummer werden verschlüsselt intern gespeichert. Der Meldende entscheidet getrennt, ob öffentlich nur Ort/PLZ, zusätzlich die Straße oder die vollständige Adresse und ob ein exakter oder angenäherter Marker erscheinen darf.

Die produktive Geocoding-Konfiguration verwendet Geoapify über den EU-Endpunkt für eindeutige Hausadressen. Bei fehlender Konfiguration, Providerfehlern, Limits oder nicht eindeutig passender Straße, Hausnummer und Postleitzahl bleibt `postal_places` als Fallback aktiv. Lokale Treffer sind Orts- oder Ortsteilpositionen, werden als manuell zu korrigieren gekennzeichnet und niemals als hausnummerngenau ausgegeben. Die direkte Kartenwahl bleibt unabhängig davon möglich; die genaue Position wird in allen Fällen einmal ausdrücklich bestätigt.

## Automatische Benennung

Der Anzeigename wird deterministisch aus den öffentlich freigegebenen Kategorien und dem Ort gebildet. Bei mehr als zwei Kategorien werden die ersten beiden Kategorien und „& mehr“ verwendet. Ein optionaler individueller Name hat Vorrang, solange er keine gesperrten Inhalte öffentlich macht. Bestehende Namen werden bei der Migration als individuelle Namen markiert und nicht überschrieben. QR-Codes auf Schildern und in Freigabe-E-Mails führen einheitlich zur öffentlichen Suchseite; die `public_id` bleibt lediglich als stabiles Ziel für ältere direkte Links erhalten.

## Eierangebote

Die Kategorie wird je Stand separat als freigegeben, prüfbedürftig, mangels Bestätigung gesperrt oder abgelehnt gespeichert. Eine Eigenmeldung kann die versionierte Erklärung selbst bestätigen. Bei Fremdmeldungen muss eine tatsächliche Betreiberbestätigung dokumentiert werden. Erst danach kann die Administration Eier freigeben. Freitext und Fotos bleiben bis zur Moderationsentscheidung verborgen. Ein Widerruf entfernt Eier aus öffentlichen Abfragen und aktualisiert automatisch erzeugte Namen; ein ausschließlich aus Eiern bestehender Stand wird dann vorübergehend deaktiviert.
