import { useEffect } from 'react';
import { Tabs } from 'expo-router';
import { Pressable,Text,View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg,{ Path } from 'react-native-svg';
import { nativeRequest } from '../../data/native';
import { useOperator } from '../../data/useOperator';
import { colors } from '../../theme';
const items=[['index','Karte','M20.5 3l-5.5 2L9 3 3 5v16l6-2 6 2 6-2V3zM9 5v12m6-10v12'],['discover','Entdecken','M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM16 8l-3 5-5 3 3-5z'],['favorites','Favoriten','M12 21l-8-8C-2 7 6-1 12 6c6-7 14 1 8 7z'],['news','Neuigkeiten','M3 3h18v18H3zM6 7h12M6 11h5M6 15h5M15 11h3v6h-3z'],['report','Stand melden','M12 3v18M3 12h18'],['profile','Profil','M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM4 21v-3c0-7 16-7 16 0v3z']];
export default function TabsLayout(){
  const account=useOperator(),insets=useSafeAreaInsets();
  useEffect(()=>{void nativeRequest('/betreiber-login').catch(()=>undefined);},[]);
  const visible=items.filter(([name])=>name!=='report'||!account);
  return <Tabs screenOptions={{headerShown:false}} tabBar={({state,emitter,navigateToTab})=><View accessibilityRole="tablist" style={{flexDirection:'row',backgroundColor:colors.surface,paddingBottom:insets.bottom,paddingLeft:insets.left,paddingRight:insets.right,borderTopWidth:1,borderColor:colors.pale}}>{visible.map(([name,label,path])=>{const route=state.routes.find(route=>route.name===name)!;const active=state.routes[state.index]?.name===name;const color=active?colors.primary:colors.muted;return <Pressable key={name} accessibilityRole="tab" accessibilityLabel={label} accessibilityState={{selected:active}} onPress={()=>{const event=emitter.emit({type:'tabPress',target:route.key,canPreventDefault:true});if(!active&&!event.defaultPrevented)navigateToTab(route.key);}} style={{flex:1,minHeight:68,paddingVertical:8,paddingHorizontal:1,alignItems:'center',gap:4}}><Svg width={24} height={24} viewBox="0 0 24 24"><Path d={path} fill="none" stroke={color} strokeWidth={1.8} strokeLinejoin="round" strokeLinecap="round"/></Svg><Text style={{color,fontSize:10,fontWeight:'600',textAlign:'center'}}>{name==='report'?'Stand\nmelden':label}</Text></Pressable>;})}</View>}>
    {items.map(([name,label])=><Tabs.Screen key={name} name={name!} options={{title:label,href:name==='report'&&account?null:undefined}}/>)}
  </Tabs>;
}
