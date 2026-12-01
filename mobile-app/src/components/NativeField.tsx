import { useState } from 'react';
import { Modal, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import type { FormValues, NativeNode, Upload } from '../data/native';
import { selectedOptions } from '../data/formRules';
import { Button } from './common';
import { PhotoInput } from './PhotoInput';
import { ui } from '../theme';
export function NativeField({ node, values, all, change }: { node: NativeNode; values: FormValues; all: NativeNode[]; change: (values: Partial<FormValues>) => void }) {
  const [open, setOpen] = useState(false);
  const name = node.name!;
  const value = values[name];
  if (node.type === 'hidden') return null;
  const title = node.label + (node.required ? ' *' : '');
  if (node.type === 'checkbox' || node.type === 'radio') {
    const multiple = name.endsWith('[]');
    const selected = multiple ? (value as string[] || []).includes(node.value!) : value === node.value;
    return <Pressable accessibilityRole={node.type} accessibilityLabel={title} accessibilityState={{ checked: selected }} onPress={() => change({ [name]: multiple ? selected ? (value as string[]).filter(item => item !== node.value) : [...(value as string[] || []), node.value!] : selected && node.type === 'checkbox' ? undefined : node.value })} style={[ui.panel, { flexDirection: 'row', alignItems: 'flex-start' }]}><Text style={ui.body}>{selected ? '☑' : '☐'}</Text><Text style={[ui.body, { flex: 1 }]}>{title}</Text></Pressable>;
  }
  if (node.type === 'select') {
    const options = selectedOptions(node, values, all);
    return <View style={{ gap: 8 }}><Text style={ui.body}>{title}</Text><Button title={options.find(option => option.value === value)?.label || 'Bitte auswählen'} secondary onPress={() => setOpen(true)}/><Modal visible={open} onRequestClose={() => setOpen(false)} animationType="slide"><SafeAreaView style={ui.screen}><ScrollView contentContainerStyle={ui.content}><Text style={ui.heading}>{node.label}</Text><Button title="Schließen" secondary onPress={() => setOpen(false)}/>{options.map((option, index) => <Button key={option.value + index} title={(option.value === value ? '✓ ' : '') + option.label} secondary onPress={() => { change({ [name]: option.value }); setOpen(false); }}/>)}</ScrollView></SafeAreaView></Modal></View>;
  }
  if (node.type === 'file') return <View style={{ gap: 12 }}><Text style={ui.body}>{title}</Text><PhotoInput value={value as Upload[] || []} multiple={node.multiple} onChange={files => change({ [name]: files })}/></View>;
  const keyboardType = node.type === 'email' ? 'email-address' : node.type === 'tel' ? 'phone-pad' : node.type === 'number' ? 'decimal-pad' : node.type === 'url' ? 'url' : 'default';
  return <View style={{ gap: 8 }}><Text style={ui.body}>{title}</Text>{['date', 'time', 'datetime-local'].includes(node.type || '') && <Text style={ui.muted}>{node.type === 'date' ? 'Format: JJJJ-MM-TT' : node.type === 'time' ? 'Format: HH:MM' : 'Format: JJJJ-MM-TTTHH:MM'}</Text>}<TextInput accessibilityLabel={title} style={[ui.input, node.type === 'textarea' && { minHeight: 120, textAlignVertical: 'top' }]} value={typeof value === 'string' ? value : ''} onChangeText={text => change({ [name]: text })} keyboardType={keyboardType} autoCapitalize={['email', 'url', 'password'].includes(node.type || '') ? 'none' : 'sentences'} autoCorrect={!['email', 'url', 'password'].includes(node.type || '')} secureTextEntry={node.type === 'password'} multiline={node.type === 'textarea'} maxLength={node.maxLength || undefined} placeholder={node.placeholder}/></View>;
}
