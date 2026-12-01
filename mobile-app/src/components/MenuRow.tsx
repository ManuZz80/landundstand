import { Pressable, Text } from 'react-native';
import Svg, { Path } from 'react-native-svg';
import { colors, ui } from '../theme';
// Same outlined SVG vocabulary as the existing navigation and website.
export const menuIcons = {
  menu: 'M3 6h18M3 12h18M3 18h18',
  mail: 'M3 5h18v14H3zM3 5l9 7 9-7',
  settings: 'M4 3v4m0 4v10M12 3v10m0 4v4M20 3v4m0 4v10M1 7h6v4H1zM9 13h6v4H9zM17 7h6v4h-6z',
  info: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM12 11v6M12 7v1',
  document: 'M5 3h10l4 4v14H5zM15 3v5h4M8 12h8M8 16h8',
  news: 'M3 3h18v18H3zM6 7h12M6 11h5M6 15h5M15 11h3v6h-3z',
  profile: 'M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM4 21v-3c0-7 16-7 16 0v3z',
};
export function MenuRow({ title, icon = 'document', onPress }: { title: string; icon?: keyof typeof menuIcons; onPress: () => void }) {
  return <Pressable accessibilityRole="button" accessibilityLabel={title} onPress={onPress} style={({ pressed }) => [ui.menuRow, pressed && { backgroundColor: colors.pale }]}>
    <Svg width={20} height={20} viewBox="0 0 24 24" accessible={false}><Path d={menuIcons[icon]} fill="none" stroke={colors.primary} strokeWidth={1.8} strokeLinecap="round" strokeLinejoin="round"/></Svg>
    <Text style={[ui.body, { flex: 1 }]}>{title}</Text><Text style={ui.actionText} accessible={false}>→</Text>
  </Pressable>;
}
