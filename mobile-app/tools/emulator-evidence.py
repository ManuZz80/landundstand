import importlib.util,re,json
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
pid=u.adb('shell','pidof','de.landundstand.app').strip();logs=u.adb('logcat','-d','--pid='+pid,'-v','brief');(u.OUT/'app-logcat.txt').write_text(logs,encoding='utf-8')
summary={'pidPresent':bool(pid),'fatal':bool(re.search(r'FATAL EXCEPTION|JavascriptException|Fatal signal',logs)),'reactErrors':len(re.findall(r'E ReactNativeJS',logs))};(u.OUT/'logcat-summary.json').write_text(json.dumps(summary,indent=2));print(json.dumps(summary))
