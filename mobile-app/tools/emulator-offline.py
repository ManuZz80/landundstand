import importlib.util,time,json
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
wifi=u.adb('shell','settings','get','global','wifi_on').strip();data=u.adb('shell','settings','get','global','mobile_data').strip()
try:
 u.adb('shell','svc','wifi','disable');u.adb('shell','svc','data','disable');time.sleep(2);u.tap('Aktualisieren');time.sleep(18);labels=u.snapshot('offline-warm');assert '28 Stände' in labels;assert any('Gespeicherte Stände' in v for v in labels)
 u.adb('shell','am','force-stop','de.landundstand.app');u.adb('shell','am','start','-a','android.intent.action.MAIN','-c','android.intent.category.LAUNCHER','-n','de.landundstand.app/.MainActivity');time.sleep(3);u.tap('Karte');u.wait('28 Stände');u.snapshot('offline-cold');print('Offline warm/cold: cached stands retained')
finally:
 u.adb('shell','svc','wifi','enable' if wifi=='1' else 'disable');u.adb('shell','svc','data','enable' if data=='1' else 'disable');print('Network settings restored')
