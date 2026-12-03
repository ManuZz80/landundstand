import { StyleSheet, Text, View } from 'react-native';
import type { Stand } from '../data/types';
import { markers } from '../data/markers';
import { colors, ui } from '../theme';

// Colors and labels mirror the website's chips and map legend.
export function StandBadges({ stand, detail = false, award = stand.award_label }: { stand: Stand; detail?: boolean; award?: string }) {
  const operation = stand.closed ? markers.presentation.closed : markers.presentation.regular;
  const operationLabel = stand.operation_label || operation.label;
  return <View style={styles.stack}>
    {(!detail || stand.closed) && <View accessible accessibilityLabel={operationLabel} style={[styles.operation, stand.closed ? styles.closedChip : styles.regularChip]}>
      <View accessible={false} style={[styles.statusIcon, { backgroundColor: operation.color }]}><View style={styles.statusDot}/></View>
      <Text style={[ui.muted, styles.operationText, stand.closed && styles.closed]}>{operationLabel}</Text>
    </View>}
    {(award || stand.verified || stand.freshly_restocked || stand.organic_declared) && <View style={styles.badges}>
      {Boolean(award) && <View style={[styles.badge, styles.award]}><Text style={styles.label}>★ Stand des Monats · {award}</Text></View>}
      {stand.verified && <View accessible accessibilityLabel="Land & Stand – verifiziert" style={[styles.badge, styles.verified]}><Text accessible={false} style={styles.check}>✓</Text><Text style={styles.label}>Land &amp; Stand – verifiziert</Text></View>}
      {stand.freshly_restocked && <View style={[styles.badge, styles.restock]}><Text style={[styles.label, styles.restockText]}>Frisch aufgefüllt</Text></View>}
      {stand.organic_declared && <View style={[styles.badge, styles.organic]}><Text style={styles.label}>Bio-Zertifizierung angegeben</Text></View>}
    </View>}
  </View>;
}
const styles = StyleSheet.create({
  stack: { gap: 6 },
  award: { backgroundColor: '#f3d36b', borderColor: '#c99a22', borderWidth: 1 },
  regularChip: { backgroundColor: '#e5efe9' },
  closedChip: { backgroundColor: '#fae6e3' },
  operation: { alignSelf: 'flex-start', borderRadius: 16, paddingHorizontal: 8, paddingVertical: 4, flexDirection: 'row', alignItems: 'center', gap: 6 },
  operationText: { flexShrink: 1 },
  statusIcon: { width: 18, height: 18, borderRadius: 9, borderWidth: 2, borderColor: colors.surface, alignItems: 'center', justifyContent: 'center' },
  statusDot: { width: 4, height: 4, borderRadius: 2, backgroundColor: colors.surface },
  closed: { color: '#8c2929', fontWeight: '700' },
  badges: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  badge: { maxWidth: '100%', flexDirection: 'row', alignItems: 'center', gap: 5, paddingVertical: 4, paddingHorizontal: 10, borderRadius: 99 },
  label: { fontSize: 13, lineHeight: 19, fontWeight: '700', color: colors.dark, flexShrink: 1 },
  check: { fontSize: 15, lineHeight: 20, fontWeight: '800', color: colors.dark },
  verified: { backgroundColor: '#dff0d2' },
  restock: { backgroundColor: '#e7f5dc', borderWidth: 1, borderColor: '#9acb75' },
  restockText: { color: '#234d20' },
  organic: { backgroundColor: colors.pale, borderWidth: 1, borderColor: '#356b52' },
});
