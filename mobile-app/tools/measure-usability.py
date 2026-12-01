import pathlib,xml.etree.ElementTree as ET,re,json
root=pathlib.Path('/workspace/mobile-app/artifacts/qa/0.4.1');tree=ET.fromstring((root/'emulator/detail-top.xml').read_text())
items={}
for node in tree.iter('node'):
 label=node.get('content-desc') or node.get('text') or ''
 if label in ['Was gibt es an diesem Stand?','Route zu diesem Stand','Als Lieblingsstand speichern','Stand bewerten','♡ Stand folgen'] or label.startswith('Foto') or label=='Standgut':
  items[label]=node.get('bounds')
(root/'detail-visible-bounds.json').write_text(json.dumps(items,ensure_ascii=False,indent=2));assert 'Was gibt es an diesem Stand?' in items
print('Offer visible in first viewport; bounds recorded')
