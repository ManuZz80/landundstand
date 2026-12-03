const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),Module=require('node:module'),ts=require('typescript');
function load(name,mocks={},before){const file=path.resolve(__dirname,'../src/'+name),mod=new Module(file,module);mod.paths=module.paths;mod.require=id=>id.endsWith('/markers')?{markers:require('../../public/assets/js/map-presentation.js')}:id.endsWith('.png')?1:id.endsWith('.json')?require(path.resolve(path.dirname(file),id)):Object.hasOwn(mocks,id)?mocks[id]:require(id);mod._compile(ts.transpileModule(fs.readFileSync(before||file,'utf8'),{compilerOptions:{module:ts.ModuleKind.CommonJS,target:ts.ScriptTarget.ES2022,jsx:ts.JsxEmit.ReactJSX}}).outputText,file);return mod.exports;}
function harness(){let cursor=0;const slots=[];return {react:{useState(v){const i=cursor++;if(!(i in slots))slots[i]=typeof v==='function'?v():v;return [slots[i],v=>slots[i]=typeof v==='function'?v(slots[i]):v];},useRef(v){const i=cursor++;return slots[i]||={current:v};},useEffect(){},useMemo:f=>f(),useCallback:f=>f},render:f=>{cursor=0;return f();}};}
function nodes(tree){if(!tree||typeof tree!=='object')return [];if(Array.isArray(tree))return tree.flatMap(nodes);return [tree,...nodes(tree.props?.children)];}
const rn={ActivityIndicator:'ActivityIndicator',Alert:{alert(){}},Modal:'Modal',Pressable:'Pressable',ScrollView:'ScrollView',Text:'Text',View:'View',StyleSheet:{create:x=>x}};
for (const os of ['android','ios']) test(os + ': map mounts markers after style readiness with explicit native zoom and stacking, moves never query stands',()=>{const h=harness();let requests=0,searchChanges=0;const style={version:8,sources:{},layers:[{id:'base',type:'background'}]},record={public_id:'A',slug:'a',name:'A',sale_type_label:'Stand',latitude:51.87,longitude:13.42};const resource={data:{data:[record],meta:{}},retry:()=>requests++};const {StandMap}=load('components/StandMap.tsx',{react:h.react,'react-native':{...rn,Platform:{OS:os}},'react-native-safe-area-context':{SafeAreaView:'Safe'},'@maplibre/maplibre-react-native':{Camera:'Camera',GeoJSONSource:'Source',Layer:'Layer',Images:'Images',Map:'Map',Marker:'Marker',ViewAnnotation:'ViewAnnotation'},'expo-location':{},'../data/deviceLocation':{deviceLocation:async()=>({point:[13.4,51.8]})},'expo-router':{router:{}},'../data/mapSearch':load('data/mapSearch.ts'),'../data/mapBounds':load('data/mapBounds.ts'),'../data/SearchProvider':{useSearch:()=>({config:{data:{data:{sale_types:[]}}},mapStyle:{data:style},stands:resource,search:{},setSearch:()=>searchChanges++})},'../theme':{colors:{primary:'green',rust:'red'},ui:{}},'./common':{Brand:'Brand',Button:'Button',Status:'Status'},'./SearchControls':{SearchControls:'Search'},'./StandCard':{StandCard:'StandCard'}},process.env.MAP_BEFORE?path.resolve(__dirname,'../artifacts/qa/0.3.0/before-StandMap.tsx.txt'):undefined);
let tree=h.render(StandMap); nodes(tree).find(n=>n.type==='View'&&n.props.onLayout).props.onLayout({nativeEvent:{layout:{width:412,height:544}}});
tree=h.render(StandMap);let all=nodes(tree),map=all.find(n=>n.type==='Map');assert.equal(all.some(n=>n.type==='Marker'),false);assert.equal(typeof map.props.onDidFinishLoadingStyle,'function');map.props.onDidFinishLoadingStyle();tree=h.render(StandMap);all=nodes(tree);map=all.find(n=>n.type==='Map');
const layers=all.filter(n=>n.type==='Layer');assert.equal(layers.length,2);for(const layer of layers){assert.ok(layer.props.maxzoom>=20);assert.equal(layer.props.minzoom,0);assert.ok(layer.props.afterId);}assert.deepEqual(layers.map(n=>n.props.id),['brandenburg-area','brandenburg-outline']);
const marker=all.find(n=>n.type===(os==='android'?'ViewAnnotation':'Marker'));assert.deepEqual(marker.props.lngLat,[13.42,51.87]);assert.equal(marker.props.children.type,'View');assert.ok(nodes(marker).some(n=>n.props?.style?.backgroundColor==='#ffffff'));assert.equal(layers.some(n=>n.props.layout?.['text-field']),false);
const camera=all.find(n=>n.type==='Camera');assert.ok(camera.props.minZoom>5);assert.deepEqual(camera.props.maxBounds,load('data/mapBounds.ts').brandenburgBounds);assert.equal(map.props.dragPan,false);
map.props.onRegionDidChange({nativeEvent:{center:[14,52],zoom:12}});assert.equal(requests,0);assert.equal(searchChanges,0);assert.equal(nodes(h.render(StandMap)).find(n=>n.type==='Map').props.mapStyle,style);assert.equal(nodes(h.render(StandMap)).find(n=>n.type==='Map').props.dragPan,true);
marker.props.onPress();let modal=nodes(h.render(StandMap)).find(n=>n.type==='Modal'&&n.props.visible);assert.ok(nodes(modal).some(n=>n.type==='StandCard'));nodes(modal).find(n=>n.type==='Pressable').props.onPress();assert.equal(nodes(h.render(StandMap)).some(n=>n.type==='Modal'&&n.props.visible),false);
map.props.onDidFailLoadingMap();assert.equal(nodes(h.render(StandMap)).some(n=>n.props?.title==='Karte erneut laden'),false);});
test('Brandenburg geometry matches website and overview fits small and wide maps',()=>{const data=load('data/mapBounds.ts');assert.deepEqual(data.brandenburgBoundary,JSON.parse(fs.readFileSync(path.resolve(__dirname,'../../public/assets/data/brandenburg-boundary.geojson'),'utf8')));for(const [width,height]of [[360,480],[720,250],[412,544]]){const view=data.overviewCamera(width,height);const [w,s,e,n]=data.brandenburgBounds;const y=lat=>(1-Math.asinh(Math.tan(lat*Math.PI/180))/Math.PI)/2;const scale=512*2**view.zoom;assert.ok((e-w)/360*scale<width);assert.ok((y(s)-y(n))*scale<height);assert.ok(view.center[0]>w&&view.center[0]<e);assert.ok(view.center[1]>s&&view.center[1]<n);}});
test('six permanent labelled tabs become five for an authenticated operator',()=>{const h=harness();let account=null,navigated;const TabType=Object.assign(()=>null,{Screen:'Screen'});const {default:Tabs}=load('app/(tabs)/_layout.tsx',{react:h.react,'expo-router':{Tabs:TabType},'react-native':{...rn,Pressable:'Pressable'},'react-native-safe-area-context':{useSafeAreaInsets:()=>({bottom:24,left:0,right:0})},'react-native-svg':{default:'Svg',Path:'Path'},'../../data/native':{},'../../data/useOperator':{useOperator:()=>account},'../../theme':{colors:{}}});
const state={index:0,routes:['index','discover','favorites','news','report','profile'].map(name=>({name,key:name}))};const render=()=>nodes(h.render(Tabs).props.tabBar({state,emitter:{emit:()=>({})},navigateToTab:key=>navigated=key}));let buttons=render().filter(n=>n.type==='Pressable');assert.deepEqual(buttons.map(n=>n.props.accessibilityLabel),['Karte','Entdecken','Favoriten','Neuigkeiten','Stand melden','Profil']);for(const b of buttons){assert.ok(nodes(b).some(n=>n.type==='Text'));assert.equal(b.props.style.minHeight,68);}buttons[4].props.onPress();assert.equal(navigated,'report');account={stands:[{slug:'hof'}]};buttons=render().filter(n=>n.type==='Pressable');assert.equal(buttons.length,5);assert.equal(buttons.some(n=>n.props.accessibilityLabel==='Stand melden'),false);account=null;assert.equal(render().filter(n=>n.type==='Pressable').length,6);
});
test('marker conversion accepts numeric API strings and excludes invalid coordinates',()=>{const {standFeatures}=load('data/mapSearch.ts');const base={public_id:'A',slug:'a',name:'A',sale_type_label:'Stand',latitude:'51.8',longitude:'13.4'};assert.equal(standFeatures([base]).features.length,1);assert.equal(standFeatures([{...base,latitude:null},{...base,longitude:181}]).features.length,0);});

test('news cards display real images, reactions and update only after successful website toggle',async()=>{const h=harness();let item={id:8,stand_name:'Hof',slug:'hof',published_at:'2026-11-30 12:30:00',body:'Frisch',stand_photo_url:'/media/stand-photo/1.webp',photo_url:'/media/stand-news/8.webp',like_count:5,viewer_liked:false};let changes=0;const {NewsCard}=load('components/NewsCard.tsx',{react:h.react,'react-native':{...rn,Image:'Image',Share:{}},'./common':{Button:'Button'},'../data/links':{followLink(){}},'../data/native':{nativeRequest:async(_path,values)=>({data:values?{ok:true,liked:true,count:6}:{}})},'../data/client':{mediaUrl:p=>'https://www.landundstand.de'+p,SITE_URL:'https://www.landundstand.de'},'../theme':{ui:{}}});const render=()=>h.render(()=>NewsCard({item,onChanged:()=>changes++}));let all=nodes(render());assert.equal(all.filter(n=>n.type==='Image').length,2);let like=all.find(n=>n.props?.title?.includes('Gefällt mir'));assert.match(like.props.title,/5$/);like.props.onPress();await new Promise(r=>setImmediate(r));assert.equal(changes,1);assert.ok(nodes(render()).some(n=>/Like entfernen.*6$/.test(n.props?.title||'')));item={...item,like_count:7,viewer_liked:true};assert.ok(nodes(render()).some(n=>/Like entfernen.*7$/.test(n.props?.title||'')));});
test('operator profile retains the successful email-link confirmation instead of reloading the empty form',()=>{const h=harness();const {OperatorLogin}=load('components/OperatorLogin.tsx',{react:h.react,'react-native':rn,'expo-router':{useFocusEffect(){}},'../data/native':{},'../data/useResource':{useResource:()=>({loading:false,retry(){},data:{data:{kind:'screen',nodes:[{kind:'form',action:'/betreiber-login'}]}}})},'../data/links':{},'./NativeNodes':{NativeNodes:'Nodes'},'./common':{Button:'Button',Status:'Status'},'../theme':{ui:{}}});let node=nodes(h.render(OperatorLogin)).find(n=>n.type==='Nodes');node.props.context.complete({data:{kind:'screen',nodes:[{kind:'text',text:'Anmeldelink wurde angefordert.'}]}});node=nodes(h.render(OperatorLogin)).find(n=>n.type==='Nodes');assert.equal(node.props.nodes[0].text,'Anmeldelink wurde angefordert.');});

test('invalid, abandoned and successful location searches preserve or replace the active selection', async () => {
  const hooks = harness();
  let current = { q: 'Potsdam', category: 'eier' };
  let completed = 0;
  let resolver, blur;
  class ApiError extends Error { status = 404; }
  const { SearchControls } = load('components/SearchControls.tsx', {
    react: hooks.react,
    'expo-router': { router: {}, useFocusEffect: callback => { blur = callback(); } },
    'react-native': { ...rn, TextInput: 'Input' },
    'react-native-safe-area-context': { SafeAreaView: 'Safe' },
    '../data/SearchProvider': { useSearch: () => ({ config: {}, search: current, setSearch: change => { current = change(current); } }) },
    '../data/FavoritesProvider': { useFavorites: () => ({}) },
    '../data/client': { ApiError, request: () => new Promise((resolve, reject) => { resolver = { resolve, reject }; }) },
    '../theme': { ui: {}, colors: {} }, './common': { Button: 'Button' },
  });
  const render = () => nodes(hooks.render(() => SearchControls({ onSearchComplete: () => completed++ })));
  const field = () => render().find(item => item.props.accessibilityLabel === 'Ort / Postleitzahl').props;
  const settle = () => new Promise(resolve => setImmediate(resolve));
  field().onChangeText('Unbekannter Ort');
  field().onSubmitEditing();
  resolver.reject(new ApiError());
  await settle();
  assert.deepEqual(current, { q: 'Potsdam', category: 'eier' });
  assert.ok(render().some(n => n.props.accessibilityRole === 'alert' && /nicht gefunden/.test(n.props.children)));
  field().onChangeText('Berlin');
  field().onSubmitEditing();
  blur();
  resolver.resolve({});
  await settle();
  assert.equal(current.q, 'Potsdam');
  assert.equal(completed, 0);
  field().onChangeText('17291');
  field().onSubmitEditing();
  resolver.resolve({});
  await settle();
  assert.equal(current.q, '17291');
  assert.equal(current.category, 'eier');
  assert.equal(completed, 1);
});
