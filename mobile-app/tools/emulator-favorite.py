import importlib.util,sys
spec=importlib.util.spec_from_file_location('flow','tools/emulator-usability.py');f=importlib.util.module_from_spec(spec);sys.argv=['emulator-usability.py','helpers'];spec.loader.exec_module(f);u=f.u
u.adb('shell','am','start','-W','-a','android.intent.action.VIEW','-c','android.intent.category.BROWSABLE','-d','https://www.landundstand.de/stand/standgut-15936');u.wait('Standgut')
a='Als Lieblingsstand speichern';b='Als Lieblingsstand gespeichert';original=b if u.find(b) is not None else a;changed=a if original==b else b
try:
 u.tap(original);u.wait(changed);u.snapshot('favorite-toggled')
finally:
 if u.find(changed) is not None:u.tap(changed);u.wait(original)
print('Favorite toggle and original state restored: PASS')
