import importlib.util,time,json,pathlib
spec=importlib.util.spec_from_file_location('flow','tools/emulator-usability.py');f=importlib.util.module_from_spec(spec)
# Import helper functions without running a scenario.
import sys
sys.argv=['emulator-usability.py','helpers'];spec.loader.exec_module(f);u=f.u
f.start();u.tap('Mehr');u.wait('Werkzeuge')
results=[]
for index,label in enumerate(['Druckvorlagen & Markenmaterialien','Hilfe & häufige Fragen','Für Anbieter','Über Land & Stand','Neue Funktionen','Kontakt','Fehler melden','Datenschutz','Impressum','Nutzungsbedingungen']):
 f.seek(label);u.tap(label)
 deadline=time.monotonic()+35
 while time.monotonic()<deadline:
  rows=[u.text(n) for n in u.tree().iter('node') if u.text(n)]
  if 'Daten werden geladen …' not in rows and len(rows)>6:break
  time.sleep(.5)
 assert not any('Erneut versuchen'==s or 'nicht verfügbar' in s or 'Keine Verbindung' in s for s in rows),label
 assert 'Werkzeuge' not in rows,label
 u.snapshot('menu-destination-'+str(index));results.append({'label':label,'opened':True});f.back();u.wait('Werkzeuge',contains=False) if index<1 else None
(u.OUT/'menu-destinations.json').write_text(json.dumps(results,ensure_ascii=False,indent=2))
print('10 existing native menu destinations: PASS')
