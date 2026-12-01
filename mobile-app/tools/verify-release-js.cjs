const fs = require('node:fs');
const path = require('node:path');
const cp = require('node:child_process');
function walk(dir) { return fs.readdirSync(dir,{withFileTypes:true}).flatMap(item=>item.isDirectory()?walk(path.join(dir,item.name)):[path.join(dir,item.name)]); }
const files=walk('/workspace/releases/1.2.106/full').filter(file=>file.endsWith('.js'));
for(const file of files){const result=cp.spawnSync(process.execPath,['--check',file],{encoding:'utf8',timeout:20000});if(result.status!==0){fs.writeFileSync('artifacts/qa/release-js-syntax.log',String(result.stderr));process.exit(1);}}
fs.writeFileSync('artifacts/qa/release-js-syntax.log',JSON.stringify({status:'passed',files:files.length}));
console.log('Release JavaScript syntax passed: '+files.length);
