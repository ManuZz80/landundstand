import importlib.util,time
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
u.adb('shell','input','swipe','520','700','520','1780','350');time.sleep(.4)
print(u.snapshot('native-route-result'))
