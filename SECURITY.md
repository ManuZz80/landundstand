# Sicherheit

- PDO arbeitet mit nativen Prepared Statements.
- Formulare nutzen synchronisierte CSRF-Token.
- Öffentliche Meldungen und Loginversuche sind datenbankgestützt begrenzt.
- Administratorkennwörter werden mit `password_hash()` gespeichert; wiederholte Fehlversuche führen zu einer zeitlichen Sperre.
- Betreiberkontakte werden mit AES-256-GCM und dem Anwendungsschlüssel verschlüsselt und nie über die öffentliche API ausgegeben.
- Bilder werden anhand ihrer tatsächlichen Bilddaten sowie harter Breiten-, Höhen- und Pixelgrenzen geprüft, neu skaliert und als zufällig benannte WebP-Datei neu codiert. Originale und deren EXIF-/GPS-Daten werden nicht gespeichert.
- Sicherheitsheader werden in `public/.htaccess` gesetzt. Produktionswerte müssen nach Änderungen an externen Diensten erneut geprüft werden.
- Sessions verwenden HttpOnly, SameSite=Lax und im Produktivbetrieb Secure-Cookies.
- Ausführliche Fehler und Stacktraces werden ausschließlich lokal protokolliert.
- Weiterleitungsheader beeinflussen Rate-Limits nur bei einer konkreten IP-/CIDR-Allowlist der direkten Proxy-Gegenstelle. Wildcards aktivieren kein Proxy-Vertrauen.
- Ausführbarer MapLibre-Code wird lokal und fest versioniert ausgeliefert.

Sicherheitsmeldungen sollen vertraulich an den noch festzulegenden Plattformbetreiber gehen. Vor dem Produktivstart muss dafür eine reale Kontaktadresse ergänzt werden.

