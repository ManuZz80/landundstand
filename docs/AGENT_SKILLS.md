# Agent Skills Discovery

## Veröffentlichte Ressourcen

- Index: `https://www.landundstand.de/.well-known/agent-skills/index.json`
- Skill: `https://www.landundstand.de/.well-known/agent-skills/find-roadside-stands/SKILL.md`

Der Index folgt dem Cloudflare-Entwurf „Agent Skills Discovery via Well-Known URIs“ in Version 0.2.0. Der einzelne Skill folgt dem Agent-Skills-Format mit YAML-Frontmatter und Markdown-Anweisungen.

## Fachlicher Umfang

`find-roadside-stands` beschreibt ausschließlich die bereits vorhandene öffentliche Lese-API zur Suche nach veröffentlichten Verkaufsständen und Ortsvorschlägen. Der Skill führt keine neue Funktion, Registrierung, Anmeldung oder Berechtigung ein.

Nicht enthalten sind Betreiber- und Administratorfunktionen, nicht veröffentlichte Stände, interne Kontaktdaten, Verifizierungsnachweise, Sitzungsdaten, Tokens oder schreibende API-Aufrufe.

## HTTP-Verhalten

- `index.json`: `application/json; charset=utf-8`
- `SKILL.md`: `text/markdown; charset=utf-8`
- GET und HEAD werden unterstützt.
- Unbekannte Skills bleiben 404.
- Die Dateien werden öffentlich gecacht und für browserbasierte Clients per CORS lesbar ausgeliefert.
- Der Index enthält den SHA-256-Digest der exakten ausgelieferten Bytes von `SKILL.md`.

## Lokale Prüfung

```text
docker compose exec -T web php tests/agent_skills.php
```

Der Test validiert Schema, Pflichtfelder, Namensregeln, übereinstimmende Metadaten, Digest, fachliche Grenzen, Medientypen, CORS, GET, HEAD und 404-Verhalten.

## Live-Prüfung nach FTP-Deployment

```text
curl -i https://www.landundstand.de/.well-known/agent-skills/index.json
curl -I https://www.landundstand.de/.well-known/agent-skills/index.json
curl -i https://www.landundstand.de/.well-known/agent-skills/find-roadside-stands/SKILL.md
curl -I https://www.landundstand.de/.well-known/agent-skills/find-roadside-stands/SKILL.md
curl -i https://www.landundstand.de/.well-known/agent-skills/does-not-exist/SKILL.md
```

Danach den öffentlichen Agent-Readiness-Scan erneut ausführen. Die Agent-Skills-Prüfung darf erst als bestanden dokumentiert werden, wenn der externe Live-Scan nach dem Upload tatsächlich `pass` meldet.
