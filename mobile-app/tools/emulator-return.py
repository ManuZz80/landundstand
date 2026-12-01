import importlib.util
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
u.adb('shell','input','keyevent','4');u.adb('shell','input','keyevent','4');u.wait('Mein Standort')
