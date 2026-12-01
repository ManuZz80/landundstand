"""Free local Android UI checks; Docker client talks to the Windows-host ADB server."""
import subprocess,sys,time,re,json,pathlib,xml.etree.ElementTree as ET
OUT=pathlib.Path('/workspace/mobile-app/artifacts/qa/0.4.1/emulator');OUT.mkdir(parents=True,exist_ok=True)
ADB=['adb','-H','host.docker.internal','-P','5037','-s','emulator-5554']
def adb(*args,binary=False):
    p=subprocess.run(ADB+list(args),capture_output=True,timeout=25)
    if p.returncode: raise RuntimeError('ADB operation failed: '+str(p.returncode))
    return p.stdout if binary else p.stdout.decode('utf-8','replace')
# Optional tool-driven Windows ADB bridge avoids the unreliable Docker-to-host TCP transfer.
if __import__('os').environ.get('LANDSTAND_HOST_ADB_BRIDGE') == '1':
    import importlib.util
    bridge_spec=importlib.util.spec_from_file_location('host_adb_bridge','tools/host-adb-bridge.py')
    bridge=importlib.util.module_from_spec(bridge_spec);bridge_spec.loader.exec_module(bridge)
    adb=bridge.adb

def tree():
    if __import__('os').environ.get('LANDSTAND_HOST_ADB_BRIDGE') == '1':
        raw=adb('codex-tree')
    else:
        adb('shell','uiautomator','dump','/sdcard/landstand-window.xml')
        raw=adb('exec-out','cat','/sdcard/landstand-window.xml')
    return ET.fromstring(raw[raw.index('<?xml'):])
def text(node):return (node.get('text','')+' '+node.get('content-desc','')).strip()
def find(label,contains=False):
    rows=list(tree().iter('node'))
    return next((n for n in rows if (label in text(n) if contains else label==n.get('text') or label==n.get('content-desc'))),None)
def tap(label,contains=False):
    n=find(label,contains)
    if n is None:raise AssertionError('Control not found: '+label)
    x1,y1,x2,y2=map(int,re.findall(r'\d+',n.get('bounds')))
    adb('shell','input','tap',str((x1+x2)//2),str((y1+y2)//2))
def snapshot(name):
    (OUT/(name+'.png')).write_bytes(adb('exec-out','screencap','-p',binary=True))
    root=tree();(OUT/(name+'.xml')).write_text(ET.tostring(root,encoding='unicode'),encoding='utf-8')
    return [text(n) for n in root.iter('node') if text(n)]
def wait(label,seconds=20,contains=True):
    until=time.monotonic()+seconds
    while time.monotonic()<until:
        if find(label,contains) is not None:return
        time.sleep(.5)
    raise AssertionError('UI did not show: '+label)
if __name__=='__main__':
    mode=sys.argv[1] if len(sys.argv)>1 else 'snapshot'
    if mode=='snapshot':
        labels=snapshot(sys.argv[2] if len(sys.argv)>2 else 'current');print(json.dumps(labels,ensure_ascii=False))
    elif mode=='tap':tap(sys.argv[2],len(sys.argv)>3)
    elif mode=='smoke':
        adb('shell','am','force-stop','de.landundstand.app');adb('shell','am','start','-a','android.intent.action.MAIN','-c','android.intent.category.LAUNCHER','-n','de.landundstand.app/.MainActivity');wait('Karte');tap('Karte');wait('Legende');snapshot('01-map')
        for label in ['Karte','Entdecken','Favoriten','Neuigkeiten','Stand melden','Profil']:assert find(label) is not None,label
        tap('Legende');wait('Regulärer Betrieb');assert find('Zeitweise geschlossen') is not None;assert find('Unterschiedlicher Status') is not None;snapshot('02-legend');tap('Legende schließen')
        tap('Entdecken');wait('Stände');snapshot('03-discover');tap('Favoriten');snapshot('04-favorites');tap('Neuigkeiten');time.sleep(2);snapshot('05-news');tap('Stand melden');time.sleep(2);snapshot('06-report');tap('Profil');time.sleep(2);snapshot('07-profile');tap('Karte');snapshot('08-map-return');print('UI smoke passed')
