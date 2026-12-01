import { nativeRequest,flatten,type NativeResponse } from './native';
// Memory only. Concurrent/duplicate Android intents share one consumption attempt.
const pending=new Map<string,{created:number;result:Promise<NativeResponse>}>();
export function clearCompletedLogins(){pending.clear();}
export function finishLogin(path:string):Promise<NativeResponse>{
  for(const [key,item] of pending)if(Date.now()-item.created>300000)pending.delete(key);
  const existing=pending.get(path);if(existing)return existing.result;
  if(pending.size>=32)pending.delete(pending.keys().next().value!);
  const result=(async()=>{
    const inspected=await nativeRequest(path);
    if(inspected.data.kind==='screen' && flatten(inspected.data.nodes || []).some(node=>node.kind==='submit' && node.text==='Jetzt anmelden'))return nativeRequest(path,{});
    return inspected;
  })();
  pending.set(path,{created:Date.now(),result});
  // Failed transport may be retried; inspect again before any consumption.
  void result.catch(()=>{if(pending.get(path)?.result===result)pending.delete(path);});
  return result;
}
