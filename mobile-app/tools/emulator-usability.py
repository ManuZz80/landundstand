"""Read-only live UI regression for the 0.4.1 usability changes."""
import importlib.util,time,json,pathlib,re,sys
spec=importlib.util.spec_from_file_location('ui','tools/emulator-ui.py');u=importlib.util.module_from_spec(spec);spec.loader.exec_module(u)
u.OUT=pathlib.Path('/workspace/mobile-app/artifacts/qa/0.4.1/emulator');u.OUT.mkdir(parents=True,exist_ok=True)
def start():
 u.adb('shell','am','force-stop','de.landundstand.app');u.adb('shell','am','start','-a','android.intent.action.MAIN','-c','android.intent.category.LAUNCHER','-n','de.landundstand.app/.MainActivity');u.wait('Legende')
def back():u.adb('shell','input','keyevent','4');time.sleep(.6)
def swipe():
 size=u.adb('shell','wm','size');w,h=map(int,re.findall(r'(\d+)x(\d+)',size)[-1]);u.adb('shell','input','swipe',str(w//2),str(int(h*.77)),str(w//2),str(int(h*.35)),'350');time.sleep(.3)
def seek(label):
 for i in range(12):
  if u.find(label) is not None:return
  swipe()
 raise AssertionError('Missing reachable action: '+label)
mode=sys.argv[1] if len(sys.argv)>1 else 'profile'
if mode=='profile':
 start();u.tap('Profil');u.wait('Meine Stände verwalten');labels=u.snapshot('profile-logged-out')
 assert u.find('Als Betreiber anmelden') is not None
 seek('Stand verifizieren');assert u.find('Neuen Stand melden') is None
 u.tap('Als Betreiber anmelden');u.wait('E-Mail');u.snapshot('operator-login');back();u.wait('Meine Stände verwalten')
 seek('Stand verifizieren');u.tap('Stand verifizieren');u.wait('Stand verifizieren');u.snapshot('verification');back()
 u.tap('Neuigkeiten');u.wait('Newsletter abonnieren');u.snapshot('news-newsletter');u.tap('Newsletter abonnieren');u.wait('Newsletter');time.sleep(2);u.snapshot('newsletter-from-news');back()
 u.tap('Mehr');u.wait('Werkzeuge');u.snapshot('more-top');u.tap('Newsletter');u.wait('Newsletter');time.sleep(2);u.snapshot('newsletter-from-more');back()
 seek('Impressum');u.snapshot('more-bottom');u.tap('Impressum');u.wait('Impressum');time.sleep(1);u.snapshot('impressum');back();back()
 u.tap('Stand melden');u.wait('Stand');time.sleep(2);u.snapshot('report');u.tap('Karte');u.wait('Legende')
 for label in ['Karte','Entdecken','Favoriten','Neuigkeiten','Stand melden','Profil']:assert u.find(label) is not None,label
 print('Profile, menu, newsletter and six tabs: PASS')
elif mode=='detail':
 u.adb('shell','am','force-stop','de.landundstand.app');u.adb('shell','am','start','-W','-a','android.intent.action.VIEW','-c','android.intent.category.BROWSABLE','-d','https://www.landundstand.de/stand/standgut-15936');u.wait('Was gibt es an diesem Stand?');time.sleep(2)
 labels=u.snapshot('detail-top');assert u.find('Als Lieblingsstand speichern') is not None or u.find('Als Lieblingsstand gespeichert') is not None
 assert u.find('Stand bewerten') is not None
 assert u.find('♡ Stand folgen') is not None
 u.tap('Stand bewerten');u.wait('Bewertung');u.snapshot('review-form');back()
 u.tap('♡ Stand folgen');u.wait('folgen');u.snapshot('follow-form');back()
 seek('Betreiber kontaktieren');u.snapshot('detail-further-actions');u.tap('Betreiber kontaktieren');u.wait('Nachricht');u.snapshot('contact-form');back()
 print('Detail information, compact actions and existing forms: PASS')
elif mode=='snapshot':print(json.dumps(u.snapshot(sys.argv[2]),ensure_ascii=False))
