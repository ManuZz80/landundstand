import { router } from 'expo-router';
import { Pressable, Text } from 'react-native';
import Svg, { Path } from 'react-native-svg';
import { menuIcons } from './MenuRow';
import { colors, ui } from '../theme';
export function MoreAccess() {
  return <Pressable accessibilityRole="button" accessibilityLabel="Mehr" onPress={() => router.navigate('/more')} style={({ pressed }) => [ui.moreAccess, pressed && { backgroundColor: colors.pale }]}><Svg width={26} height={26} viewBox="0 0 24 24" accessible={false}><Path d={menuIcons.menu} stroke={colors.primary} strokeWidth={2.2}/></Svg><Text style={[ui.actionText, { fontSize: 18, lineHeight: 24 }]}>Mehr</Text></Pressable>;
}
