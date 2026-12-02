const fs=require('node:fs');
const path=require('node:path');
const {spawnSync}=require('node:child_process');
const root=process.argv[2]||'/app/public/assets/js';
const files=fs.readdirSync(root,{recursive:true}).filter(file=>file.endsWith('.js')).map(file=>path.join(root,file));
let failed=0;
for(const file of files){const result=spawnSync(process.execPath,['--check',file],{timeout:15000,encoding:'utf8'});if(result.status!==0){console.error(file,result.status);failed++;}}
console.log(JSON.stringify({javascript:files.length,failed}));process.exitCode=failed?1:0;
