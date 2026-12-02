import { useCallback, useContext, useEffect, useMemo, useRef, useState, type ComponentRef, type ReactNode } from 'react';
import { Alert, Keyboard, Platform, Text, View } from 'react-native';
import { flatten, initialValues, nativeRequest, type FormValues, type NativeNode, type NativeResponse } from '../data/native';
import { createVisibility, formFields } from '../data/formRules';
import { NativeNodes } from './NativeNodes';
import { NativeField } from './NativeField.ios';
import { Challenge } from './Challenge';
import { PositionInput } from './PositionInput';
import { Button, ScrollToControl } from './common';
import { canUseNativeProof, protectedRequest } from '../security/nativeIntegrity';
import { submissionErrorTarget, submissionIssue } from '../data/submissionPresentation';
import { useSearch } from '../data/SearchProvider';
import { ui } from '../theme';

export function NativeForm({ node, complete }: { node: NativeNode; complete: (response: NativeResponse) => void }) {
  const submission = Platform.OS === 'ios' && node.id === 'submission-form';
  const { config } = useSearch();
  const nodes = node.nodes || [];
  const fields = useMemo(() => flatten(node.nodes || []), [node.nodes]);
  const [values, setValues] = useState<FormValues>(() => initialValues(nodes));
  const [count, setCount] = useState(() => Math.max(1, ...fields.filter(field => /^route_stops\[\d+\]\[stop_name\]$/.test(field.name || '') && field.value).map(field => Number(field.name!.match(/\d+/)![0]) + 1)));
  const [busy, setBusy] = useState(false);
  const [progress, setProgress] = useState(0);
  const [error, setError] = useState('');
  const [issue, setIssue] = useState<{ key: string; message: string }>();
  const challenge = fields.find(field => field.kind === 'challenge');
  const nativeProof = !!challenge && canUseNativeProof(challenge.integrityPlatforms || []);
  const [geoMessage, setGeoMessage] = useState('');
  const [geoAttempt, setGeoAttempt] = useState(0);
  const controls = useRef(new Map<string, ComponentRef<typeof View>>());
  const reveal = useContext(ScrollToControl);
  useEffect(() => {
    if (!issue) return;
    Keyboard.dismiss();
    const frame = requestAnimationFrame(() => { const control = controls.current.get(issue.key); if (control) reveal(control); });
    return () => cancelAnimationFrame(frame);
  }, [issue, reveal]);
  const change = useCallback((patch: Partial<FormValues>) => {
    if (['street', 'house_number', 'postal_code', 'locality', 'sale_type', 'no_official_address', 'coordinates_source'].some(key => key in patch)) setGeoMessage('');
    setIssue(current => current && (current.key in patch || (current.key === 'position' && 'location_confirmed' in patch) || (current.key === 'challenge' && 'cf-turnstile-response' in patch)) ? undefined : current);
    setValues(current => {
      const next = { ...current, ...patch };
      if (submission && ['street', 'house_number', 'postal_code', 'locality', 'no_official_address', 'sale_type'].some(key => key in patch && current[key] !== patch[key])) {
        Object.assign(next, { latitude: '', longitude: '', coordinates_source: '', geocode_precision: '', location_adjusted: '0', location_confirmed: '0' });
      }
      for (const key of Object.keys(next)) if (next[key] === undefined) delete next[key];
      if (patch.provider_type_id !== undefined) next.sale_type = 'stand';
      return next as FormValues;
    });
  }, [submission, setValues]);
  const street = String(values.street || '').trim(), house = String(values.house_number || '').trim();
  const postal = String(values.postal_code || '').trim(), town = String(values.locality || '').trim();
  const lookup = submission && !['mobile', 'market'].includes(String(values.sale_type)) && !values.no_official_address && !values.coordinates_source;
  useEffect(() => {
    if (!lookup || !street || !house || !/^\d{5}$/.test(postal) || !town) return;
    let active = true;
    const timer = setTimeout(async () => {
      setGeoMessage('Adresse wird gesucht …');
      try {
        type Result = { longitude: number; latitude: number; precision: string; requires_manual_position: boolean };
        const { data, meta } = await nativeRequest<{ results?: Result[]; error?: string }>('/api/geocode', { street, house_number: house, postal_code: postal, locality: town });
        const hit = data.results?.[0];
        if (!hit || meta.status >= 400 || !Number.isFinite(hit.latitude) || !Number.isFinite(hit.longitude)) throw new Error(data.error || 'Kein Kartenpunkt für diese Adresse gefunden.');
        if (active) change({ latitude: String(hit.latitude), longitude: String(hit.longitude), coordinates_source: 'geocoding',
          geocode_precision: hit.requires_manual_position ? 'locality' : hit.precision, location_adjusted: '0', location_confirmed: '0' });
      } catch (e) { if (active) setGeoMessage((e as Error).message); }
    }, 750);
    return () => { active = false; clearTimeout(timer); };
  }, [lookup, street, house, postal, town, change, geoAttempt]);

  const invalidAt = (key: string, message: string) => {
    if (submission) { setIssue({ key, message }); setError(''); }
    else setError(message);
  };
  const isVisible = createVisibility(values, fields, count);
  const active = formFields(nodes, values, count, nodes, isVisible);
  const firstControls = new Map<string, NativeNode>();
  for (const item of active) if (item.name && !firstControls.has(item.name)) firstControls.set(item.name, item);
  const anchor = (key: string, content: ReactNode, field?: NativeNode) => {
    if (!submission || (field && firstControls.get(key) !== field)) return content;
    const invalid = issue?.key === key;
    return <View collapsable={false} ref={ref => { if (ref) controls.current.set(key, ref); else controls.current.delete(key); }}
      style={invalid ? { borderWidth: 2, borderColor: '#a13232', borderRadius: 8, padding: 8, gap: 6 } : undefined}>
      {content}{invalid && <Text accessibilityRole="alert" style={{ color: '#972d2d', fontWeight: '600' }}>{issue.message}</Text>}
    </View>;
  };
  const submit = async (button?: NativeNode) => {
    if (busy) return;
    if (submission) {
      for (const field of active) {
        if (field.type === 'hidden') {
          if (field.name === 'location_confirmed' && !['mobile', 'market'].includes(String(values.sale_type)) && values.location_confirmed !== '1') {
            invalidAt('position', 'Bitte prüfe und bestätige den Standort auf der Karte.'); return;
          }
          continue;
        }
        const message = submissionIssue(field, values);
        if (message) { invalidAt(field.name!, message); return; }
      }
    } else {
      const invalid = active.find(field => field.required && field.type !== 'hidden' && !values[field.name!]?.length && !(field.name === 'phone' && values.ownership !== 'own') && !(['street', 'house_number'].includes(field.name!) && values.no_official_address));
      if (invalid) { setError('Bitte ergänze: ' + invalid.label); return; }
    }
    for (const field of active) {
      const value = values[field.name!];
      if (typeof value !== 'string' || !value || field.type === 'hidden') continue;
      if (field.minLength && value.length < field.minLength) { invalidAt(field.name!, field.label + ': Bitte mindestens ' + field.minLength + ' Zeichen eingeben.'); return; }
      if (field.type === 'date' && (!/^\d{4}-\d{2}-\d{2}$/.test(value) || (field.min && value < field.min) || (field.max && value > field.max))) { invalidAt(field.name!, field.label + ': Bitte ein gültiges Datum im erlaubten Zeitraum eingeben.'); return; }
      if (field.type === 'time' && !/^([01]\d|2[0-3]):[0-5]\d$/.test(value)) { invalidAt(field.name!, field.label + ': Bitte die Uhrzeit als HH:MM eingeben.'); return; }
      if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) { invalidAt(field.name!, field.label + ': Bitte eine vollständige E-Mail-Adresse eingeben.'); return; }
    }
    if (challenge && !nativeProof && !values['cf-turnstile-response']) { invalidAt('challenge', 'Bitte schließe die kurze Prüfung ab.'); return; }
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
        const first = Object.entries(result.data.fieldErrors || {})[0];
        if (submission && first && controls.current.has(submissionErrorTarget(first[0]))) { invalidAt(submissionErrorTarget(first[0]), first[1]); return; }
        if (submission) { invalidAt('submit', result.data.errors?.join('\n') || result.data.message || result.data.error || 'Bitte überprüfe deine Angaben.'); return; }
        setError(result.data.message || result.data.error || result.data.errors?.join('\n') || 'Bitte überprüfe deine Angaben. Die Änderung wurde nicht bestätigt.');
      } else complete(result);
    } catch (e) { setError((e as Error).message); }
    finally { setBusy(false); }
  };
  const confirm = (button?: NativeNode) => {
    if (/löschen|entfernen|beenden/i.test(button?.text || '')) Alert.alert('Aktion bestätigen', button?.text, [{ text: 'Abbrechen', style: 'cancel' }, { text: 'Bestätigen', style: 'destructive', onPress: () => void submit(button) }]);
    else void submit(button);
  };
  return <View style={ui.panel}>{error && <Text accessibilityRole="alert" style={ui.body}>{error}</Text>}<NativeNodes nodes={nodes} context={{ complete, visible: isVisible, field: item => {
    if (item.kind === 'field' && item.type === 'hidden') return null;
    if (item.kind === 'field') return anchor(item.name!, <NativeField submission={submission} icon={submission && item.categorySlug ? config.data?.data.categories.find(category => category.slug === item.categorySlug)?.icon : undefined} node={item} values={values} all={nodes} change={change}/>, item);
    if (item.kind === 'submit') return anchor('submit', <Button title={busy ? 'Wird gesendet …' : item.text || 'Speichern'} disabled={busy} onPress={() => confirm(item)}/>);
    if (item.kind === 'challenge') return nativeProof ? null : anchor('challenge', <Challenge action={item.action!} value={String(values['cf-turnstile-response'] || '')} onChange={value => change({ 'cf-turnstile-response': value })}/>);
    if (item.kind === 'position') return anchor(item.prefix || 'position', <View style={{ gap: 12 }}><PositionInput values={values} prefix={item.prefix} change={change}/>{!item.prefix && !!geoMessage && <><Text accessibilityLiveRegion="polite" style={ui.body}>{geoMessage}</Text>{geoMessage !== 'Adresse wird gesucht …' && <Button title="Adresse erneut suchen" secondary onPress={() => setGeoAttempt(n => n + 1)}/>}</>}</View>);
    if (item.kind === 'addStop') return <Button title="Weiteren Verkaufsort hinzufügen" secondary disabled={count >= Math.max(...fields.map(field => field.routeIndex ?? -1)) + 1} onPress={() => setCount(value => value + 1)}/>;
    if (item.kind === 'removeStop') return <Button title="Verkaufsort entfernen" secondary onPress={() => { const index = item.routeIndex!; setValues(current => { const next = { ...current }; for (const key of Object.keys(next)) { const match = key.match(/^route_stops\[(\d+)\](.*)$/); if (match && Number(match[1]) >= index) { const replacement = current['route_stops[' + (Number(match[1]) + 1) + ']' + match[2]]; next[key] = replacement || ''; } } return next; }); setCount(value => Math.max(1, value - 1)); }}/ >;
    return null;
  } }}/>{!fields.some(field => field.kind === 'submit') && <Button title="Speichern" disabled={busy} onPress={() => confirm()}/ >}{busy && <Text accessibilityLiveRegion="polite" style={ui.muted}>{progress < 100 ? 'Übertragung: ' + progress + ' %' : 'Wird verarbeitet …'}</Text>}</View>;
}
