# Markdown for Agents

## Deployment

Für diese Änderung ist keine SQL-Migration erforderlich. Beim inkrementellen FTP-Deployment werden die geänderten Dateien in ihrer vorhandenen Verzeichnisstruktur übertragen. Neu hinzu kommen die zentrale Negotiation, der Markdown-Renderer, der öffentliche Suchdienst und der Regressionstest; Tests und QA-Berichte gehören nicht auf den Produktiv-Webspace.

Vor dem Upload ist der produktive Dateistand zu sichern. Nach dem Upload muss PHP 8.5 mit aktivierter DOM-Erweiterung verwendet werden. Bei einer Rücknahme werden ausschließlich die hochgeladenen Anwendungsdateien durch den vorher gesicherten Stand ersetzt; die Datenbank bleibt unverändert.

## Verbindliche Live-Prüfungen

Die Prüfungen sind nach dem FTP-Upload sowohl direkt hinter Cloudflare als auch nach einer Cache-Leerung zu wiederholen:

```text
curl -i https://www.landundstand.de/
curl -i -H "Accept: text/html" https://www.landundstand.de/
curl -i -H "Accept: text/markdown" https://www.landundstand.de/
curl -I -H "Accept: text/markdown" https://www.landundstand.de/
```

Zusätzlich zu prüfen:

- Markdown mit höherer Priorität als HTML sowie der Gegenfall;
- `q=0` für Markdown;
- Weiterleitungen mit und ohne abschließenden Schrägstrich;
- Startseite, FAQ, Anbieterinformationen und weitere öffentliche Inhaltsseiten;
- Markdown und HTML eines veröffentlichten Standes;
- 404 für einen nicht veröffentlichten, gesperrten oder unbekannten Stand;
- geschützte Admin-, Betreiber-, Verifizierungs- und Token-Routen bleiben geschützt und liefern keine Markdown-Sonderansicht;
- öffentliche Suche als JSON ohne Markdown-Präferenz und als Markdown mit Markdown-Präferenz;
- mehrere abwechselnde HTML-, JSON- und Markdown-Anfragen auf dieselbe URL, jeweils mit korrektem `Content-Type`, `Vary: Accept` und ohne vertauschte Antwortkörper;
- bestehende Sicherheits- und Content-Signal-Header bleiben erhalten.

Für GET muss ein Markdown-Inhalt erscheinen; HEAD muss denselben Status und dieselben relevanten Header ohne Antwortkörper liefern. Erst ein erfolgreicher externer Lauf darf als bestandene Cloudflare-Prüfung dokumentiert werden.
