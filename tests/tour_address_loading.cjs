'use strict';
const fs=require('node:fs'),A=require('node:assert/strict');
const view=fs.readFileSync(__dirname+'/../app/Views/route-planner.php','utf8');
const css=fs.readFileSync(__dirname+'/../public/assets/css/tour.css','utf8');
const js=fs.readFileSync(__dirname+'/../public/assets/js/tour.js','utf8');
for(const key of ['start','end']){
  A.ok(view.includes(`id="search-<?= $key ?>"`) || view.includes('id="search-<?= $key ?>"'));
}
A.ok(view.includes('class="tour-searching"') && view.includes('role="status"') && view.includes('Adresse wird gesucht'));
A.ok(css.includes('@keyframes tour-search-spin') && css.includes('animation:tour-search-spin'));
A.ok(js.includes('function searching(key,active)') && js.includes('searching(key,true)') && js.includes('searching(key,false)'));
A.ok(js.includes('finally{if(n===lookup[key])searching(key,false);}'));
console.log('PASS address lookup exposes and reliably clears its loading indicator');
