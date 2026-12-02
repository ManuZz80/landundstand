import { canUseNativeProof, protectedRequest } from '../security/nativeIntegrity';
import { useState } from 'react';
import { Alert, Text, View } from 'react-native';
import { flatten, initialValues, nativeRequest, type FormValues, type NativeNode, type NativeResponse } from '../data/native';
import { formFields, visible } from '../data/formRules';
import { NativeNodes } from './NativeNodes';
import { NativeField } from './NativeField';
import { Challenge } from './Challenge';
import { PositionInput } from './PositionInput';
import { Button } from './common';
import { ui } from '../theme';

export function NativeForm({ node, complete }: { node: NativeNode; complete: (response: NativeResponse) => void }) {
  const nodes = node.nodes || [];
  const fields = flatten(nodes);
  const [values, setValues] = useState<FormValues>(() => initialValues(nodes));
  const [count, setCount] = useState(() => Math.max(1, ...fields.filter(field => /^route_stops\[\d+\]\[stop_name\]$/.test(field.name || '') && field.value).map(field => Number(field.name!.match(/\d+/)![0]) + 1)));
  const [busy, setBusy] = useState(false);
  const [progress, setProgress] = useState(0);
  const [error, setError] = useState('');
  const change = (patch: Partial<FormValues>) => setValues(current => { const next = { ...current, ...patch }; for (const key of Object.keys(next)) if (next[key] === undefined) delete next[key]; if (patch.provider_type_id !== undefined) next.sale_type = 'stand'; return next as FormValues; });
  const challenge = fields.find(field => field.kind === 'challenge');
  const nativeProof = !!challenge && canUseNativeProof(challenge.integrityPlatforms || []);
  const submit = async (button?: NativeNode) => {
    if (busy) return;
    const active = formFields(nodes, values, count);
    const invalid = active.find(field => field.required && field.type !== 'hidden' && !values[field.name!]?.length && !(field.name === 'phone' && values.ownership !== 'own') && !(['street', 'house_number'].includes(field.name!) && values.no_official_address));
    if (invalid) { setError('Bitte ergänze: ' + invalid.label); return; }
    for (const field of active) {
      const value = values[field.name!];
      if (typeof value !== 'string' || !value || field.type === 'hidden') continue;
      if (field.minLength && value.length < field.minLength) { setError(field.label + ': Bitte mindestens ' + field.minLength + ' Zeichen eingeben.'); return; }
      if (field.type === 'date' && (!/^\d{4}-\d{2}-\d{2}$/.test(value) || (field.min && value < field.min) || (field.max && value > field.max))) { setError(field.label + ': Bitte ein gültiges Datum im erlaubten Zeitraum eingeben.'); return; }
      if (field.type === 'time' && !/^([01]\d|2[0-3]):[0-5]\d$/.test(value)) { setError(field.label + ': Bitte die Uhrzeit als HH:MM eingeben.'); return; }
      if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) { setError(field.label + ': Bitte eine vollständige E-Mail-Adresse eingeben.'); return; }
    }
    if (challenge && !nativeProof && !values['cf-turnstile-response']) { setError('Bitte schließe die kurze Prüfung ab.'); return; }
    const data: FormValues = {};
    for (const field of active) { const name = field.name!; if (!name.startsWith('_native_') && values[name] !== undefined) data[name] = values[name]; }
    if (values['cf-turnstile-response']) data['cf-turnstile-response'] = values['cf-turnstile-response'];
    if (button?.name) data[button.name] = button.value || '';
    const path = button?.action || node.action!;
    setError(''); setBusy(true); setProgress(0);
    try {
      let result: NativeResponse;
      if (node.method === 'GET') {
        const query = new URLSearchParams(); Object.entries(data).forEach(([key, value]) => { if (typeof value === 'string') query.append(key, value); });
        result = await nativeRequest(path.split('?')[0] + '?' + query.toString());
      } else result = nativeProof && challenge?.action ? await protectedRequest(path, challenge.action, data, setProgress) : await nativeRequest(path, data, setProgress);
      change({ 'cf-turnstile-response': undefined });
      if (result.meta.status >= 400 || result.data.ok === false || result.data.error) {
        setError(result.data.message || result.data.error || result.data.errors?.join('\n') || 'Bitte überprüfe deine Angaben. Die Änderung wurde nicht bestätigt.');
      } else complete(result);
    } catch (e) { setError((e as Error).message); }
    finally { setBusy(false); }
  };
  const confirm = (button?: NativeNode) => {
    if (/löschen|entfernen|beenden/i.test(button?.text || '')) Alert.alert('Aktion bestätigen', button?.text, [{ text: 'Abbrechen', style: 'cancel' }, { text: 'Bestätigen', style: 'destructive', onPress: () => void submit(button) }]);
    else void submit(button);
  };
  return <View style={ui.panel}>{error && <Text accessibilityRole="alert" style={ui.body}>{error}</Text>}<NativeNodes nodes={nodes} context={{ complete, visible: item => visible(item, values, nodes, count), field: item => {
    if (item.kind === 'field') return <NativeField node={item} values={values} all={nodes} change={change}/>;
    if (item.kind === 'submit') return <Button title={busy ? 'Wird gesendet …' : item.text || 'Speichern'} disabled={busy} onPress={() => confirm(item)}/>;
    if (item.kind === 'challenge') return nativeProof ? null : <Challenge action={item.action!} value={String(values['cf-turnstile-response'] || '')} onChange={value => change({ 'cf-turnstile-response': value })}/>;
    if (item.kind === 'position') return <PositionInput values={values} prefix={item.prefix} change={change}/>;
    if (item.kind === 'addStop') return <Button title="Weiteren Verkaufsort hinzufügen" secondary disabled={count >= Math.max(...fields.map(field => field.routeIndex ?? -1)) + 1} onPress={() => setCount(value => value + 1)}/>;
    if (item.kind === 'removeStop') return <Button title="Verkaufsort entfernen" secondary onPress={() => { const index = item.routeIndex!; setValues(current => { const next = { ...current }; for (const key of Object.keys(next)) { const match = key.match(/^route_stops\[(\d+)\](.*)$/); if (match && Number(match[1]) >= index) { const replacement = current['route_stops[' + (Number(match[1]) + 1) + ']' + match[2]]; next[key] = replacement || ''; } } return next; }); setCount(value => Math.max(1, value - 1)); }}/ >;
    return null;
  } }}/>{!fields.some(field => field.kind === 'submit') && <Button title="Speichern" disabled={busy} onPress={() => confirm()}/ >}{busy && <Text accessibilityLiveRegion="polite" style={ui.muted}>{progress < 100 ? 'Übertragung: ' + progress + ' %' : 'Wird verarbeitet …'}</Text>}</View>;
}
