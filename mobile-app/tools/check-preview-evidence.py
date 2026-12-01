import xml.etree.ElementTree as ET,json,re
from pathlib import Path
base=Path('artifacts/qa/0.4.3')
def nodes(name): return list(ET.parse(base/(name+'.xml')).iter('node'))
def texts(name): return [n.get('text','') for n in nodes(name)]
def find(name,key,value): return next(n for n in nodes(name) if value in n.get(key,''))
def box(n): return list(map(int,re.findall(r'\d+',n.get('bounds'))))
for name,width in [('one-stop',1080),('final-route-top',1080),('final-small-stops',720)]:
 n=find(name,'text','Gärtnerei Josua'); r=find(name,'content-desc','Zwischenstopp entfernen: Gärtnerei'); a,b=box(n),box(r)
 assert a[2] <= b[0] and b[2] <= width and a[3] > a[1]
 assert 'Zwischenstopp 1' in texts(name)
 assert any('Weiteren Zwischenstopp hinzufügen' in t for t in texts(name))
a=[t for t in texts('two-stops') if 'Gärtnerei' in t or 'Kemlitz' in t]
b=[t for t in texts('reordered') if 'Gärtnerei' in t or 'Kemlitz' in t]
assert 'Gärtnerei' in a[0] and 'Kemlitz' in b[0]
assert not any('Kemlitz' in t for t in texts('removed'))
assert 'Zwischenstopps (1)' in texts('removed')
assert '29.2 km · 31 Min.' in texts('final-calculated')
assert 'Ausgewählt: 51.86900, 13.42900' in texts('final-gps-result')
assert any('Werbematerial' in t and 'Foto' in t for t in texts('final-profile'))
assert not any('bereits auf der Karte' in t for t in texts('final-profile'))
assert any('Foto einreichen' in t for t in texts('final-verification'))
assert 'Regulärer Betrieb' in texts('final-preview')
assert 'Land & Stand – verifiziert' in texts('final-preview')
assert '✓' in texts('final-preview')
(base/'ui-assertions.json').write_text(json.dumps({'status':'PASS','checks':['long-name-standard','long-name-small-130','count-and-add-label','reorder','remove','live-route-result','gps-start','profile-photo-verification','verification-navigation','stand-status-graphics']},indent=2))
print('10 UI evidence checks passed')
