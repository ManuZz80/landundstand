const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const {webcrypto} = require('node:crypto');

// In-memory DOM harness. Browser rendering is tested separately in Codex's browser.
class Element {
  constructor() { this.nodes = new Map(); this.listeners = {}; this.dataset = {}; this.style = {}; this.scrollHeight = 180; this.hidden = false; this.disabled = false; this.value = ''; this.textContent = ''; }
  querySelector(key) { if (!this.nodes.has(key)) this.nodes.set(key, new Element()); return this.nodes.get(key); }
  querySelectorAll() { return this.cards || []; }
  addEventListener(type, fn) { this.listeners[type] = fn; }
  async trigger(type) { if (this.disabled) return; return this.listeners[type]?.({target:this,currentTarget:this,preventDefault(){}}); }
  set open(value) { this._open = value; if (value) void this.trigger('toggle'); }
  get open() { return this._open; }
  append() {} remove() {} removeAttribute(name) { delete this[name]; } reset() {} focus() {} select() {}
  click() { return this.trigger('click'); }
}
class Form { constructor() {this.values=new Map();} set(k,v){this.values.set(k,String(v));} get(k){return this.values.get(k);} }
const root = new Element();
root.dataset.endpoint = '/stand/test/verwalten/social';
root.cards = ['facebook_personal','whatsapp_status','instagram','facebook_groups'].map(channel=>{const card=new Element();card.dataset.channel=channel;return card;});
root.nodes.set('[data-channel]',root.cards[0]);
const page = new Element();
page.nodes.set('[data-social-campaign]',root);
page.querySelector('input[name="csrf_token"]').value='a'.repeat(64);
const calls = [];
const saved = new Map();
const data = {stand_id:1,url:'https://example.invalid/stand/test',photos:[{id:1},{id:2}],recent:[],templates:Object.fromEntries(root.cards.map(card=>[card.dataset.channel,Array.from({length:50},(_,i)=>({id:`${card.dataset.channel}-${i+1}`,body:`Beitrag ${i+1} https://example.invalid/stand/test`}))]))};
const nav = {clipboard:{async writeText(text){nav.copied=text;},async write(items){nav.clipboardItems=items;}}};
let failEvent = false;
let shareResult = Promise.resolve();
class ClipboardItemMock { constructor(items){this.items=items;} }
const ctx = {document:{querySelector:page.querySelector.bind(page),createElement:()=>new Element(),body:new Element()},navigator:nav,crypto:webcrypto,window:{location:{hash:'',assign(){}},open(url){calls.push({external:url});}},sessionStorage:{getItem:k=>saved.get(k),setItem:(k,v)=>saved.set(k,v)},FormData:Form,File,ClipboardItem:ClipboardItemMock,URL,console,setTimeout:()=>0,clearTimeout,Math,Map,Set,Promise,fetch:async(url,options)=>{
  if(url.endsWith('/daten'))return {ok:true,json:async()=>data};
  if(url.endsWith('.png'))return {ok:true,headers:{get:()=> 'image/png'},blob:async()=>new Blob(['image'],{type:'image/png'})};
  const payload=Object.fromEntries(options.body.values);calls.push(payload);
  return {ok:!failEvent,json:async()=>failEvent?{error:'Nicht gespeichert'}:{ok:true}};
}};
const flush = async()=>{for(let i=0;i<30;i++)await new Promise(resolve=>setImmediate(resolve));};
const button=(card,action)=>card.querySelector(`[data-social-${action}]`);
const count=action=>calls.filter(item=>item.action===action).length;
(async()=>{
  vm.runInNewContext(fs.readFileSync('/app/public/assets/js/social-campaign.js','utf8'),ctx);
  await button(root,'open').trigger('click');await flush();
  const card=root.cards[0];
  assert.equal(count('generator_opened'),1);
  assert(root.cards.every(item=>!item.open),'channel cards must initially stay collapsed');
  assert(root.querySelector('[data-social-open-wrap]').hidden,'empty discover-button row remains visible');
  card.open=true;await flush();
  const first=button(card,'text').value;
  assert.equal(button(card,'text').style.height,'180px','textarea did not grow to its full content height');
  await button(card,'next').trigger('click');await button(card,'prev').trigger('click');await flush();
  assert.equal(button(card,'text').value,first);
  button(card,'text').value='Individuell bearbeitet';await button(card,'text').trigger('input');
  await button(card,'next').trigger('click');await button(card,'prev').trigger('click');
  assert.equal(button(card,'text').value,'Individuell bearbeitet');
  await button(card,'copy').trigger('click');await flush();
  assert.equal(nav.copied,'Individuell bearbeitet');assert.equal(count('text_copied'),1);
  nav.clipboard.writeText=async()=>{throw Error('denied');};
  await button(card,'copy').trigger('click');await flush();assert.equal(count('text_copied'),1);
  const selected = button(card,'counter').textContent;
  const seen=new Set([selected]);
  for(let i=0;i<10;i++){await button(card,'random').trigger('click');const current=button(card,'counter').textContent;assert(!seen.has(current),'random repeated visited template before exhausting unseen');seen.add(current);}
  assert.equal(count('share_started'),0);
  const edited=button(card,'text').value;
  root.cards[1].open=true;assert.equal(card.open,false,'opening another channel must collapse the previous channel');card.open=true;assert.equal(root.cards[1].open,false,'only one channel may stay open');assert.equal(button(card,'text').value,edited);
  button(card,'gallery').value='2';await button(card,'gallery').trigger('change');await flush();
  assert(button(card,'image').src.includes('/gallery/2.webp'));
  await button(card,'next').trigger('click');assert(button(card,'image').src.includes('/gallery/1.webp'),'image leaked to next draft');
  await button(card,'prev').trigger('click');assert(button(card,'image').src.includes('/gallery/2.webp'));
  await button(card,'download').trigger('click');await flush();assert.equal(count('image_downloaded'),1);assert.equal(nav.clipboardItems.length,1);
  await button(card,'share').trigger('click');await flush();assert.equal(count('share_started'),0,'unsupported sharing counted');
  const selectedText=button(card,'text').value;
  await button(card,'facebook').trigger('click');await flush();
  assert(calls.at(-2).external.includes(`quote=${encodeURIComponent(selectedText)}`),'Facebook fallback omitted selected text');
  assert.equal(count('share_started'),1);
  nav.canShare=()=>true;nav.share=payload=>{nav.payload=payload;return shareResult;};
  await button(card,'share').trigger('click');await flush();assert.equal(count('share_started'),2);assert.equal(nav.payload.files[0].type,'image/png');assert.equal(nav.payload.text,selectedText);
  const desktopExternalBefore=calls.filter(item=>item.external).length;
  const desktopSharePayload=nav.payload;
  await button(card,'facebook').trigger('click');await flush();
  assert.equal(calls.filter(item=>item.external).length,desktopExternalBefore+1,'desktop Facebook action did not open Facebook directly');
  assert.equal(nav.payload,desktopSharePayload,'desktop Facebook action incorrectly opened the system share sheet');
  assert.equal(count('share_started'),3);
  const whatsapp=root.cards[1];whatsapp.open=true;await flush();
  const whatsappText=button(whatsapp,'text').value;
  const sharePayloadBeforeWhatsapp=nav.payload;
  await button(whatsapp,'whatsapp').trigger('click');await flush();
  assert(calls.filter(item=>item.external).at(-1).external.startsWith('https://wa.me/?text='),'WhatsApp action did not open WhatsApp directly');
  assert(calls.filter(item=>item.external).at(-1).external.includes(encodeURIComponent(whatsappText)),'WhatsApp action omitted selected text');
  assert.equal(nav.payload,sharePayloadBeforeWhatsapp,'WhatsApp action incorrectly opened the system share sheet');
  assert.equal(count('share_started'),4);
  card.open=true;await flush();
  await button(card,'next').trigger('click');await flush();
  shareResult=Promise.reject(Object.assign(Error('cancel'),{name:'AbortError'}));shareResult.catch(()=>{});
  await button(card,'share').trigger('click');await flush();assert.equal(count('share_started'),5,'automatic share-start tracking missing');
  button(card,'text').value='Offen [ORT]';await button(card,'text').trigger('input');
  const before=count('share_started');await button(card,'share').trigger('click');await flush();assert.equal(count('share_started'),before);
  failEvent=true;button(card,'text').value='Fertig';await button(card,'text').trigger('input');
  for(const item of calls.filter(item=>item.action))assert(!('text' in item),'edited text sent to analytics');
  assert.equal(count('publication_confirmed'),0,'removed manual publication confirmation was still tracked');
  console.log('OK: Navigation, Zufallsauswahl, Entwurfsisolation, Kopieren, Bildübernahme, Sharing und Zähler.');
})().catch(error=>{console.error(error);process.exitCode=1;});
