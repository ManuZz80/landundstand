const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const Module = require('node:module');
const ts = require('typescript');
function load(name, mocks) {
  const file = path.resolve(__dirname, '../src/' + name);
  const mod = new Module(file, module); mod.paths = module.paths;
  mod.require = id => Object.hasOwn(mocks, id) ? mocks[id] : Module.createRequire(file)(id);
  mod._compile(ts.transpileModule(fs.readFileSync(file, 'utf8'), { compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 } }).outputText, file);
  return mod.exports;
}
const native = load('data/native.ts', { 'expo-secure-store': {}, './client': { API_URL: 'https://www.landundstand.de' } });
const rules = load('data/formRules.ts', { './native': native });
test('native form defaults retain selected arrays and omit unchecked choices', () => {
  assert.deepEqual(native.initialValues([{ kind:'field', name:'categories[]', type:'checkbox', value:'1', checked:true }, { kind:'field', name:'categories[]', type:'checkbox', value:'2', checked:true }, { kind:'field', name:'optional', type:'checkbox', value:'1' }, { kind:'field', name:'name', value:'Stand' }]), { 'categories[]':['1','2'], name:'Stand' });
});
test('conditional forms preserve root context through nested groups', () => {
  const nodes = [{kind:'field',name:'provider_type_id',options:[{value:'1',provider:'agricultural'}]}, {kind:'group',nodes:[{kind:'group',when:['agricultural'],nodes:[{kind:'field',name:'farm'}]}]}];
  assert.equal(rules.formFields(nodes,{provider_type_id:'1'},1).some(n=>n.name==='farm'),true);
  assert.equal(rules.formFields(nodes,{provider_type_id:'2'},1).some(n=>n.name==='farm'),false);
});
test('deletion evidence and route stops appear only in their applicable scope', () => {
  assert.equal(rules.visible({when:['deletion']},{report_type:'complaint'},[],1),false);
  assert.equal(rules.visible({when:['deletion']},{report_type:'deletion'},[],1),true);
  assert.equal(rules.visible({routeIndex:1},{},[],1),false);
  assert.equal(rules.visible({routeIndex:1},{},[],2),true);
});
test('organic certification fields follow the current checkbox', () => {
  assert.equal(rules.visible({when:['organic']},{organic_declared:'1'},[],1),true);
  assert.equal(rules.visible({when:['organic']},{},[],1),false);
});
const calls=[];
const links=load('data/links.ts', { 'expo-router':{router:{push:v=>calls.push(['native',v]),navigate:v=>calls.push(['native',v])}}, 'expo-web-browser':{openBrowserAsync:async v=>calls.push(['browser',v])}, 'react-native':{Alert:{alert:()=>{}},Linking:{openURL:async v=>calls.push(['app',v])}}, './client':{SITE_URL:'https://www.landundstand.de'} });
test('agreed browser exceptions use the browser', async()=>{
  for(const url of ['/etiketten-generator','/angebote/a5-aufsteller','/stand/test/verwalten/massenimport','https://instagram.com/test','https://betreiber.example']) { calls.length=0; await links.followLink(url); assert.equal(calls[0][0],'browser'); }
});
test('print materials and stand QR use native file actions',async()=>{
  for(const url of ['/downloads/vorlage.pdf','/qr/stand/123.png']) { calls.length=0; await links.followLink(url); assert.equal(calls[0][1].pathname,'/document'); }
});
test('payment signs stay native and shared bike links retain their token',async()=>{
  calls.length=0; await links.followLink('/stand/test/verwalten/zahlungsschild/wero'); assert.equal(calls[0][1].pathname,'/screen');
  calls.length=0; await links.followLink('/routenplaner#rad=example'); assert.equal(calls[0][1].params.shared,'example');
});
test('administration has no native destination',async()=>{
  calls.length=0; await links.followLink('/admin'); await links.followLink('/admin/stands'); assert.equal(calls.length,0);
});
require('../../public/assets/js/tour-costs.js');
require('../../public/assets/js/tour-bike.js');
test('route handoff covers the destination for many stops',()=>{
  const stops=Array.from({length:30},(_,i)=>[13+i/100,52]);
  const links=globalThis.LandStandTour.links([13,52],stops,[14,53]);
  assert.ok(links.length>1); assert.equal(new URL(links.at(-1)).searchParams.get('destination'),'53,14');
});
test('bike GPX exports track and escaped waypoint names',()=>{
  const xml=globalThis.LandStandBike.gpx({track:[[13,52],[14,53]],stops:[{name:'A & B',point:[13,52]}]});
  assert.match(xml,/A &amp; B/); assert.equal((xml.match(/<trkpt /g)||[]).length,2);
});

test('third-party stand reports require the complete operator contact from web release 1.2.125', () => {
  const { submissionIssue } = load('data/submissionPresentation.ts', {});
  for (const name of ['operator_name', 'operator_email', 'operator_email_confirmation', 'operator_phone', 'operator_address']) {
    assert.ok(submissionIssue({ name }, { ownership: 'found', [name]: '   ' }), name);
    assert.equal(submissionIssue({ name }, { ownership: 'own' }), undefined, name);
  }
  const phone = { name: 'operator_phone' };
  assert.ok(submissionIssue(phone, { ownership: 'found', operator_phone: '123ab45' }));
  assert.equal(submissionIssue(phone, { ownership: 'found', operator_phone: '+49 (30) 123456' }), undefined);
});

test('editorial screens on previous and current servers retain only the requested disclosure content', () => {
  const { editorialNodes } = load('data/editorialPresentation.ts', {});
  const text = text => ({kind:'text',text});
  const h = (text, tag) => ({kind:'heading',text,tag});
  const p = value => ({kind:'group',tag:'p',nodes:[text(value)]});
  const article = nodes => ({kind:'group',tag:'article',nodes});
  for (const legacy of [true,false]) {
    const heading=(t,g)=>h(t,legacy?undefined:g);
    const faq=article([heading('Häufige Fragen und Antworten','h1'),p('Intro'),heading('Fragen zur Suche','h2'),heading('Wo?','h3'),p('Antwort')]);
    const out=editorialNodes('/fragen-und-antworten',[faq])[0].nodes;
    assert.equal(out[2].kind,'heading'); assert.deepEqual(out[3].nodes,[p('Antwort')]);
    assert.equal(out[3].kind,'section');
    const provider=article([heading('Mach deinen Verkaufsstand sichtbar','h1'),heading('Erster Abschnitt','h2'),p('Text'),{kind:'group',tag:'section',nodes:[heading('Kontakt','h2'),p('Inhalt')]}]);
    const items=editorialNodes('/fuer-anbieter',[provider])[0].nodes;
    assert.deepEqual(items.map(n=>n.kind),['heading','section','section']);
    const about=article([{kind:'group',tag:'span',nodes:[text('01')]},heading('Projektstart','h3'),p('2026')]);
    assert.equal(editorialNodes('/ueber-uns',[about])[0].nodes.length,2);
  }
});

test('print topics keep the individual PDFs and order form inside their own disclosures', () => {
  const { editorialNodes } = load('data/editorialPresentation.ts', {});
  const heading = (tag, text) => ({ kind: 'heading', tag, text });
  const pdf = { kind: 'link', text: 'Herunterladen', url: '/druck/flyer.pdf' };
  const form = { kind: 'form', action: '/markenmaterial/versenden', nodes: [{ kind: 'field', name: 'csrf_token', type: 'hidden' }] };
  const page = { kind: 'group', tag: 'article', nodes: [
    heading('h1', 'Markenmaterialien'), { kind: 'group', classes: 'material-grid', nodes: [
      { kind: 'group', tag: 'article', nodes: [heading('h2', 'Flyer'), pdf] },
    ] }, heading('h2', 'Druckdateien per E-Mail erhalten'), form,
  ] };
  const [title, flyer, mail] = editorialNodes('/markenmaterial', [page])[0].nodes;
  assert.equal(title.tag, 'h1');
  assert.deepEqual([flyer.kind, flyer.text, flyer.nodes], ['section', 'Flyer', [pdf]]);
  assert.deepEqual([mail.kind, mail.nodes], ['section', [form]]);
});

test('the mobile bug report preserves file acceptance and replaces the desktop paste surface', () => {
  const { editorialNodes } = load('data/editorialPresentation.ts', {});
  const file = { kind: 'field', name: 'screenshot', type: 'file', accept: 'image/png' };
  const help = { kind: 'text', id: 'bug-screenshot-help', text: 'Maximal 5 MB' };
  const form = { kind: 'form', action: '/fehler-melden', nodes: [
    { kind: 'group', classes: 'bug-screenshot-upload', nodes: [{ kind: 'text', text: 'Cmd+V' }, file, help] },
  ] };
  const [out] = editorialNodes('/fehler-melden', [form]);
  assert.equal(out.action, form.action);
  assert.deepEqual(out.nodes[0].nodes, [{ ...file, label: 'Screenshot (optional)' }, help]);
});
