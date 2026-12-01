"""Docker UI tests can use the explicitly authorized Windows-host ADB via Codex tool orchestration.
The bridge exchanges local files only; no server or extra package is installed.
"""
import pathlib,json,time,uuid
ROOT=pathlib.Path('/workspace/mobile-app/artifacts/qa/0.4.1/bridge')
def adb(*args,binary=False):
 ROOT.mkdir(parents=True,exist_ok=True);request={'id':uuid.uuid4().hex,'args':list(args)}
 tmp=ROOT/'request.tmp';tmp.write_text(json.dumps(request));tmp.replace(ROOT/'request.json')
 deadline=time.monotonic()+90
 while time.monotonic()<deadline:
  try:response=json.loads((ROOT/'response.json').read_text())
  except (FileNotFoundError,json.JSONDecodeError):response={}
  if response.get('id')==request['id']:
   if response.get('exit_code')!=0:raise RuntimeError('Host ADB operation failed')
   data=(ROOT/'output.bin').read_bytes();return data if binary else data.decode('utf-8','replace')
  time.sleep(.15)
 raise TimeoutError('Host ADB bridge was not serviced within 90 seconds')
