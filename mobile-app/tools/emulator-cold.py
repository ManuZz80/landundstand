import importlib.util,time
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
u.adb('shell','am','force-stop','de.landundstand.app');u.adb('shell','am','start','-a','android.intent.action.MAIN','-c','android.intent.category.LAUNCHER','-n','de.landundstand.app/.MainActivity');time.sleep(3);print(u.snapshot('cold-start'))
