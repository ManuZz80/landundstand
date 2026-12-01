import importlib.util,time,re,sys
spec=importlib.util.spec_from_file_location('flow','tools/emulator-usability.py');f=importlib.util.module_from_spec(spec);sys.argv=['emulator-usability.py','helpers'];spec.loader.exec_module(f);u=f.u
size=u.adb('shell','wm','size');scale=u.adb('shell','settings','get','system','font_scale').strip();override=re.search(r'Override size: (\d+x\d+)',size)
try:
 u.adb('shell','wm','size','945x1680');u.adb('shell','settings','put','system','font_scale','1.3');time.sleep(1);f.start()
 for label in ['Karte','Entdecken','Favoriten','Neuigkeiten','Stand melden','Profil']:assert u.find(label) is not None,label
 u.snapshot('small-map');u.tap('Profil');u.wait('Meine Stände verwalten');u.snapshot('small-profile');f.seek('Stand verifizieren');assert u.find('Mehr') is not None;u.snapshot('small-profile-scrolled');u.tap('Mehr');u.wait('Werkzeuge');u.snapshot('small-more');f.seek('Nutzungsbedingungen');u.snapshot('small-more-bottom');f.back();u.tap('Neuigkeiten');u.wait('Newsletter abonnieren');u.snapshot('small-news')
 u.adb('shell','am','start','-W','-a','android.intent.action.VIEW','-c','android.intent.category.BROWSABLE','-d','https://www.landundstand.de/stand/standgut-15936');u.wait('Standgut');time.sleep(3);u.snapshot('small-detail');f.seek('Was gibt es an diesem Stand?');u.snapshot('small-detail-offer')
 print('Small screen 360dp and 130% font: PASS')
finally:
 u.adb('shell','wm','size',override.group(1) if override else 'reset');u.adb('shell','settings','put','system','font_scale',scale if scale!='null' else '1.0');print('Display settings restored')
