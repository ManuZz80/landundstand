import { Pressable, StyleSheet, Text, View } from 'react-native';
import type { Waypoint } from '../data/tour';
import { colors, ui } from '../theme';
export function RemoveStopButton({ name, disabled, onPress }: { name: string; disabled?: boolean; onPress: () => void }) {
  return <Pressable accessibilityRole="button" accessibilityLabel={'Zwischenstopp entfernen: ' + name} accessibilityState={{ disabled: !!disabled }} disabled={disabled} onPress={onPress} style={({ pressed }) => [styles.action, (pressed || disabled) && styles.dim]}><View accessible={false} importantForAccessibility="no-hide-descendants" style={styles.removeCircle}><View style={styles.minus}/></View></Pressable>;
}
export function TourStop({ stop, index, count, disabled, onRemove, onMove }: { stop: Waypoint; index: number; count: number; disabled: boolean; onRemove: () => void; onMove: (direction: -1 | 1) => void }) {
  return <View style={ui.compactPanel}><View style={styles.row}><View style={styles.name}><Text style={ui.muted}>Zwischenstopp {index + 1}</Text><Text style={ui.body}>{stop.name}</Text></View><RemoveStopButton name={stop.name} disabled={disabled} onPress={onRemove}/></View>{count > 1 && <View style={styles.order}><Text style={[ui.muted, styles.name]}>Reihenfolge ändern</Text>{([-1, 1] as const).map(direction => { const blocked = disabled || (direction === -1 ? index === 0 : index === count - 1); return <Pressable key={direction} accessibilityRole="button" accessibilityLabel={stop.name + (direction === -1 ? ' nach oben verschieben' : ' nach unten verschieben')} accessibilityState={{ disabled: blocked }} disabled={blocked} onPress={() => onMove(direction)} style={({ pressed }) => [styles.action, styles.arrow, (blocked || pressed) && styles.dim]}><Text accessible={false} style={styles.arrowText}>{direction === -1 ? '↑' : '↓'}</Text></Pressable>; })}</View>}</View>;
}
const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  name: { flex: 1, minWidth: 0, gap: 4 },
  action: { width: 48, height: 48, flexShrink: 0, alignItems: 'center', justifyContent: 'center', borderRadius: 8 },
  removeCircle: { width: 24, height: 24, borderRadius: 12, backgroundColor: '#a13232', alignItems: 'center', justifyContent: 'center' },
  minus: { width: 12, height: 2, backgroundColor: colors.surface },
  order: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  arrow: { backgroundColor: colors.pale },
  arrowText: { fontSize: 24, color: colors.primary },
  dim: { opacity: 0.45 },
});
