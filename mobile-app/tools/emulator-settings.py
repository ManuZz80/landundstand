import importlib.util,sys,time
spec=importlib.util.spec_from_file_location('flow','tools/emulator-usability.py');f=importlib.util.module_from_spec(spec);sys.argv=['emulator-usability.py','helpers'];spec.loader.exec_module(f);u=f.u
f.start();u.tap('Mehr');u.wait('Einstellungen');u.snapshot('more-final');u.tap('Einstellungen');time.sleep(2);root=u.tree();assert any(n.get('package')=='com.android.settings' for n in root.iter('node'));u.snapshot('android-settings');f.back();u.wait('Werkzeuge');print('Android app settings and return: PASS')
