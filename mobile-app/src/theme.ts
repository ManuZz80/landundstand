import { StyleSheet } from 'react-native';
export const colors = { primary: '#285743', dark: '#17382c', meadow: '#7CB342', cream: '#f7f3e8', surface: '#ffffff', background: '#fbfcfa', border: '#d4ddd7', ink: '#1f2b25', muted: '#5d6a63', rust: '#a94e2a', pale: '#e6f0e9' };
export const ui = StyleSheet.create({
  compactPanel: { padding: 12, gap: 8, borderWidth: 1, borderColor: colors.border, borderRadius: 12, backgroundColor: colors.surface },
  actionRow: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', gap: 8 },
  actionText: { fontSize: 14, lineHeight: 20, fontWeight: '700', color: colors.primary },
  textAction: { minHeight: 48, paddingVertical: 8, paddingHorizontal: 8, justifyContent: 'center' },
  menuRow: { flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 48, paddingVertical: 10, paddingHorizontal: 8, borderBottomWidth: StyleSheet.hairlineWidth, borderColor: colors.border },
  moreAccess: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, minHeight: 48, minWidth: 76, paddingHorizontal: 8, borderRadius: 8 },
  screen: { flex: 1, backgroundColor: colors.background },
  content: { padding: 16, gap: 16, paddingBottom: 32, width: '100%', maxWidth: 760, alignSelf: 'center' },
  panel: { padding: 16, gap: 12, borderWidth: 1, borderColor: colors.border, borderRadius: 12, backgroundColor: colors.surface },
  title: { fontSize: 27, fontWeight: '700', color: colors.dark, fontFamily: 'serif' },
  heading: { fontSize: 20, fontWeight: '700', color: colors.dark },
  body: { fontSize: 16, lineHeight: 24, color: colors.ink },
  muted: { fontSize: 14, lineHeight: 21, color: colors.muted },
  row: { flexDirection: 'row', alignItems: 'center', flexWrap: 'wrap', gap: 12 },
  input: { minHeight: 48, borderWidth: 1, borderColor: colors.border, borderRadius: 8, paddingHorizontal: 12, paddingVertical: 10, fontSize: 16, color: colors.ink, backgroundColor: colors.surface },
  chip: { minHeight: 48, justifyContent: 'center', paddingHorizontal: 16, paddingVertical: 10, borderWidth: 1, borderColor: colors.border, borderRadius: 24, backgroundColor: colors.surface },
  selected: { backgroundColor: colors.pale, borderColor: colors.primary },
});
