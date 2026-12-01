import importlib.util,time
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
for mode in ['cold','warm']:
 if mode=='cold':u.adb('shell','am','force-stop','de.landundstand.app')
 result=u.adb('shell','am','start','-W','-a','android.intent.action.VIEW','-c','android.intent.category.BROWSABLE','-d','https://www.landundstand.de/stand/standgut-15936');assert 'de.landundstand.app' in result
 u.wait('Standgut');labels=u.snapshot('app-link-'+mode);assert 'Regulärer Betrieb · Verifiziert' in labels;print(mode+' verified stand link: passed')
