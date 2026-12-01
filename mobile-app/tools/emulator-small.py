import importlib.util,time,re,json
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
size=u.adb('shell','wm','size');scale=u.adb('shell','settings','get','system','font_scale').strip();override=re.search(r'Override size: (\d+x\d+)',size)
try:
 u.adb('shell','wm','size','945x1680');u.adb('shell','settings','put','system','font_scale','1.3');time.sleep(2);u.adb('shell','am','force-stop','de.landundstand.app');u.adb('shell','am','start','-a','android.intent.action.MAIN','-c','android.intent.category.LAUNCHER','-n','de.landundstand.app/.MainActivity');u.wait('Legende');labels=u.snapshot('small-font130');assert all(u.find(l) is not None for l in ['Karte','Entdecken','Favoriten','Neuigkeiten','Stand melden','Profil']);print('Small display with 130 percent font: six tabs available')
finally:
 u.adb('shell','wm','size',override.group(1) if override else 'reset');u.adb('shell','settings','put','system','font_scale',scale if scale!='null' else '1.0');print('Display settings restored')
