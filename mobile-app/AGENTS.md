# Expo-App-Entwicklung

- Für Expo-/EAS-Arbeiten zuerst den installierten Skill `expo2:expo-overview` lesen und anschließend nur die für den Auftrag passenden installierten Expo-Skills verwenden. Verfügbarkeit und Voraussetzungen vor Nutzung prüfen.
- Die übergeordneten Browser-, Docker-, Release- und Deployment-Regeln gelten weiterhin.
- Bestehende EAS-Verknüpfung: Projekt-ID `54ed0aec-e4b7-4ce7-9790-5cc7ed8549e1`, Slug `landandstand`. Android-Application-ID `de.landundstand.app` und vorhandene Signaturschlüssel erhalten.
- Verifikationsstand und offene Einrichtungspunkte stehen in `docs/EAS_LINKING.md`. Die Verknüpfung ist keine Freigabe für Cloud-Builds, Uploads oder Veröffentlichungen.

## Signierte EAS-Gerätebuilds

Android und iOS vom selben freigegebenen GitHub-Commit aus einem temporären lokalen Checkout mit `mobile-app/tools/eas-device-build.py` bauen. Staging und Live über das Profil wählen. Beide Build-IDs, Prüfsummen, Signaturprüfung und Gerätetestergebnisse unter `mobile-app/artifacts/` festhalten. Cloud-Build und Store-Upload erfordern die ausdrückliche Freigabe.
