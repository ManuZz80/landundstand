import importlib.util,sys,time
spec=importlib.util.spec_from_file_location('flow','tools/emulator-usability.py');f=importlib.util.module_from_spec(spec);sys.argv=['emulator-usability.py','helpers'];spec.loader.exec_module(f);u=f.u
mode=sys.argv[1] if len(sys.argv)>1 else 'prepare'
f.start();u.tap('Mein Standort');time.sleep(4);u.snapshot('map-dahme-ready');print('Map ready for visible-marker selection')
