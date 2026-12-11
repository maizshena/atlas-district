import { StyleSheet } from 'react-native';

export const colors = {
  background: '#090909',
  surface: '#141414',
  raised: '#1d1d1d',
  border: '#303030',
  text: '#f5f5f5',
  muted: '#a3a3a3',
  white: '#ffffff',
  green: '#86efac',
  red: '#fda4af',
};

export const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.background, padding: 20 },
  scroll: { flexGrow: 1, backgroundColor: colors.background, padding: 20, paddingBottom: 36 },
  title: { color: colors.text, fontSize: 28, fontWeight: '800', marginBottom: 8 },
  subtitle: { color: colors.muted, fontSize: 14, lineHeight: 20, marginBottom: 20 },
  card: { backgroundColor: colors.surface, borderColor: colors.border, borderWidth: 1, borderRadius: 20, padding: 18, marginBottom: 12 },
  label: { color: colors.muted, fontSize: 12, fontWeight: '700', marginBottom: 6, textTransform: 'uppercase' },
  input: { color: colors.text, backgroundColor: colors.raised, borderColor: colors.border, borderWidth: 1, borderRadius: 12, paddingHorizontal: 14, paddingVertical: 12, fontSize: 16, marginBottom: 14 },
  button: { backgroundColor: colors.white, borderRadius: 12, paddingVertical: 14, alignItems: 'center', marginTop: 6, marginBottom: 10 },
  buttonText: { color: '#090909', fontWeight: '800', fontSize: 15 },
  secondaryButton: { borderColor: colors.border, borderWidth: 1, backgroundColor: colors.surface, borderRadius: 12, paddingVertical: 13, alignItems: 'center', marginBottom: 10 },
  secondaryText: { color: colors.text, fontWeight: '700' },
  row: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12 },
  error: { color: colors.red, marginBottom: 12, lineHeight: 19 },
  muted: { color: colors.muted, fontSize: 13 },
});
