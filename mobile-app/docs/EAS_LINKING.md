# Bestehendes Expo-Projekt verknüpft

Stand: 30.11.2026. Die lokale App ist mit dem bereits vorhandenen EAS-Projekt verknüpft.

- Projekt: `@it-services-manuel-mertineit/landandstand`
- Projekt-ID: `54ed0aec-e4b7-4ce7-9790-5cc7ed8549e1`
- Konfiguration: `app.config.ts`, `extra.eas.projectId`
- Android-Application-ID unverändert: `de.landundstand.app`
- App-Version unverändert: `0.3.0`; Android-VersionCode unverändert: `4`

Der erste Aufruf von `npx --yes eas-cli@latest project:info` erkannte die ID, scheiterte jedoch am Unterschied zwischen dem lokalen Slug `land-und-stand` und dem EAS-Slug `landandstand`. Nach ausdrücklicher Zustimmung des Nutzers wurde ausschließlich der lokale Slug entsprechend angepasst. Zusätzlich wurde die Projekt-ID ergänzt; sämtliche anderen vorhandenen Konfigurationseinstellungen wurden erhalten. Signaturschlüssel und `eas.json` wurden nicht geändert.

## Prüfung

Die Prüfungen liefen im vorhandenen Docker-Node-Service mit endlichen harten Timeouts. Die bestehende EAS-Anmeldung wurde ausschließlich über ein lesendes Mount des lokalen Expo-Konfigurationsverzeichnisses genutzt; Zugangsdaten wurden nicht in das Repository kopiert. `EAS_NO_VCS=1` war nur für den lesenden Prüfaufruf im Container gesetzt.

| Prüfung | Ergebnis |
| --- | --- |
| `npx --yes eas-cli@latest project:info` nach Slug-Korrektur | Bestanden, Exitcode 0; Projektname und ID wie oben bestätigt |
| Gezielte TypeScript-Prüfung von `app.config.ts` | Bestanden, Exitcode 0 |
| Allgemeine App-Prüfung `npm run typecheck` | Fehlgeschlagen, Exitcode 1; siehe offenen Punkt |

Die gezielte Prüfung verwendete den vorhandenen Compiler mit `app.config.ts --ignoreConfig --noEmit --skipLibCheck --moduleResolution bundler --module preserve`. Ein erster Aufruf ohne `--ignoreConfig` wurde vom installierten TypeScript mit TS5112 zurückgewiesen; der korrigierte Aufruf bestand. Kein Test erreichte sein Timeout.

## Noch offene Punkte

Für die Projektverknüpfung selbst sind keine weiteren Schritte erforderlich. Die allgemeine TypeScript-Prüfung meldet in `src/app/(tabs)/_layout.tsx:14:68` den Fehler TS2339: `navigation` ist nicht Bestandteil von `BottomTabBarProps`. Diese Datei wurde im Verknüpfungsauftrag nicht verändert. Der Fehler ist vor einer allgemeinen Build-Freigabe gesondert zu korrigieren und die vollständige Typprüfung anschließend zu wiederholen.

Store-/Signatureinrichtung und Gerätetests wurden in diesem Auftrag weder vorgenommen noch geprüft. Die erfolgreiche Verknüpfung bestätigt keine Store- oder Build-Bereitschaft. Für spätere Arbeiten sind die bestehenden Voraussetzungen in der README und die jeweils passenden installierten Expo-Skills maßgeblich.

Es wurde kein Cloud-Build gestartet, keine App gebaut, kein Quellcode hochgeladen und nichts veröffentlicht. Kein neues Web-Release: Dieser Auftrag änderte ausschließlich die lokale Expo-Projektzuordnung und Entwicklungsdokumentation; `mobile-app/` gehört nicht zu den Produktivquellen des Web-Release-Builders. Bestehende Releases und sonstige vorhandene Arbeitskopieänderungen bleiben unberührt.
