import importlib.util,time,json
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
for permission in ['ACCESS_COARSE_LOCATION','ACCESS_FINE_LOCATION']:u.adb('shell','pm','grant','de.landundstand.app','android.permission.'+permission)
name=__import__('sys').argv[1]
u.tap('Mein Standort');time.sleep(3);u.wait('Mein Standort');labels=u.snapshot('gps-'+name);assert '28 Stände' in labels;print(name+': 28 stands retained')
