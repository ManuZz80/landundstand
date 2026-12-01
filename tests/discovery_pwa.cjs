'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const script=fs.readFileSync('public/sw.js','utf8');
let handler,online=true,calls=0;
const origin='https://www.landundstand.de';
vm.runInNewContext(script,{URL,Response,self:{location:{origin},addEventListener:(name,h)=>handler=h},fetch:async()=>{calls++;if(!online)throw Error();return new Response(String(calls));}});
const dispatch=(path,mode='navigate',method='GET')=>{let response;handler({request:{url:new URL(path,origin).href,mode,method},respondWith:p=>response=p});return response;};
(async()=>{
  for(const path of ['/admin','/betreiber-login','/stand/test/verwalten','/betreiber/anmelden/example','/api/stands','/api/lieblingsstaende','/stand/test','https://other.example/'])assert.equal(dispatch(path),undefined);
  assert.equal(dispatch('/','navigate','POST'),undefined);
  assert.equal(await (await dispatch('/')).text(),'1');assert.equal(await (await dispatch('/')).text(),'2');
  online=false;const offline=await dispatch('/saisonkalender');assert.equal(offline.status,503);assert.equal(offline.headers.get('Cache-Control'),'no-store');assert.match(await offline.text(),/offline/);
  const manifest=JSON.parse(fs.readFileSync('public/manifest.webmanifest'));assert.equal(manifest.display,'standalone');assert.equal(manifest.start_url,'/');
  for(const n of [192,512]){const icon=manifest.icons.find(i=>i.sizes===n+'x'+n);const png=fs.readFileSync('public'+icon.src);assert.equal(png.readUInt32BE(16),n);assert.equal(png.readUInt32BE(20),n);}
  const events={},install={hidden:true,addEventListener:(name,fn)=>install[name]=fn};
  let prompted=0,prevented=0;
  vm.runInNewContext(fs.readFileSync('public/assets/js/discovery.js','utf8'),{
    document:{querySelector:()=>install,querySelectorAll:()=>[]},window:{addEventListener:(name,fn)=>events[name]=fn},navigator:{}});
  events.beforeinstallprompt({preventDefault:()=>prevented++,prompt:async()=>prompted++});
  assert.equal(install.hidden,false);await install.click();await install.click();
  assert.equal(prompted,1);assert.equal(prevented,1);assert.equal(install.hidden,true);
  console.log('PWA manifest, updates and offline checks passed');
})().catch(e=>{console.error(e);process.exitCode=1;});
