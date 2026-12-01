// Run in functions.exec (Codex tool orchestration), not as a local Node application.
// Start run-host-ui.sh first. Initialize fs and root in the trusted node_repl session.
let last = ''; let calls = 0; const deadline = Date.now() + 650000;
const parse = r => { if (r.isError) throw Error(r.content.filter(c => c.type === 'text').map(c => c.text).join('')); return JSON.parse(r.content.filter(c => c.type === 'text').map(c => c.text).join('')); };
while (Date.now() < deadline) {
  const s = parse(await tools.mcp__node_repl__js({code: "var b=root+'/mobile-app/artifacts/qa/0.4.1/bridge/'; var done=await fs.readFile(b+'done','utf8').catch(()=>null); var req=JSON.parse(await fs.readFile(b+'request.json','utf8').catch(()=>'null')); nodeRepl.write(JSON.stringify({done,req}));", title: 'Android-Test koordinieren'}));
  if (s.done !== null) { text({testExit: Number(s.done), hostAdbCalls: calls}); break; }
  if (s.req && s.req.id !== last) {
    if (!s.req.args.every(a => /^[a-zA-Z0-9_./:=+-]+$/.test(a))) throw Error('Unexpected bridge argument');
    const cmd = s.req.args[0] === 'codex-tree' ? 'adb -s emulator-5554 shell uiautomator dump /sdcard/landstand-window.xml > dump-status.txt && adb -s emulator-5554 exec-out cat /sdcard/landstand-window.xml > output.bin' : 'adb -s emulator-5554 '+s.req.args.join(' ')+' > output.bin';
    const run = await tools.exec_command({cmd, shell: 'cmd.exe', login: false, workdir: 'E:\Mertineit-Workspace\projects\Land & Stand\mobile-app\artifacts\qa\0.4.1\bridge', sandbox_permissions: 'require_escalated', justification: 'Die autorisierten Emulatorprüfungen direkt über Windows-ADB bedienen; der Test läuft in Docker.', prefix_rule: ['adb'], yield_time_ms: 1000, max_output_tokens: 100});
    if (run.session_id) throw Error('Host ADB command still running: '+run.session_id);
    parse(await tools.mcp__node_repl__js({code: "await fs.writeFile(b+'response.json',"+JSON.stringify(JSON.stringify({id:s.req.id,exit_code:run.exit_code}))+ "); nodeRepl.write(JSON.stringify({ok:true}));", title: 'Android-Testantwort übergeben'}));
    last=s.req.id; calls++; if(calls%15===0) notify({hostAdbOperations:calls});
  } else await new Promise(resolve=>setTimeout(resolve,100));
}
