import importlib.util,time,re
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
u.adb('shell','am','start','-a','android.intent.action.VIEW','-c','android.intent.category.BROWSABLE','-d','https://www.landundstand.de/stand/standgut-15936');u.wait('Standgut')
for i in range(12):
 if u.find('Navigation zum Stand') is not None:break
 u.adb('shell','input','swipe','520','1800','520','650','300');time.sleep(.2)
u.tap('Navigation zum Stand');time.sleep(3);tree=u.tree();packages=sorted(set(n.get('package','') for n in tree.iter('node')));u.snapshot('external-navigation');assert 'com.google.android.apps.maps' in packages;print('Stand navigation handed to installed Google Maps');u.adb('shell','input','keyevent','4')
