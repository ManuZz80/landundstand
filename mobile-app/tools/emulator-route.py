import importlib.util,time
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
u.tap('Route zu diesem Stand');time.sleep(6);print(u.snapshot('native-route-start'))
