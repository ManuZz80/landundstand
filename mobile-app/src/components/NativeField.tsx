import { useState } from 'react';
import { Image, Modal, Platform, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import type { FormValues, NativeNode, Upload } from '../data/native';
import { selectedOptions } from '../data/formRules';
import { Button } from './common';
import { PhotoInput } from './PhotoInput';
import { productImages } from '../data/productImages';
import { numericPostalCode, pastedAddress, submissionRequired } from '../data/submissionPresentation';
import { colors, ui } from '../theme';
export function NativeField({ node, values, all, change, submission, icon, formAction }: { formAction?: string; submission: boolean; icon?: string; node: NativeNode; values: FormValues; all: NativeNode[]; change: (values: Partial<FormValues>) => void }) {
  const [open, setOpen] = useState(false);
  const name = node.name!;
  const value = values[name];
  if (node.type === 'hidden') return null;
  const bug = formAction === '/fehler-melden';
  const newsletter = formAction === '/newsletter';
  const plainLabel = (node.label || name).replace(/\s*\*+\s*$/, '');
  const label = bug && name === 'email' ? 'E-Mail-Adresse (optional)' : plainLabel;
  const required = submission ? submissionRequired(node, values) : bug && node.required;
  const labelStyle = [ui.body, required && { color: colors.primary, fontWeight: '700' as const }];
  const title = required ? label + ' · Pflichtfeld' : !newsletter && !submission && !bug && node.required ? label + ' *' : label;
  const spokenLabel = title;
  if (node.type === 'checkbox' || node.type === 'radio') {
    const productImage = node.categorySlug ? productImages[node.categorySlug] : undefined;
    const multiple = name.endsWith('[]');
    const selected = multiple ? (value as string[] || []).includes(node.value!) : value === node.value;
    return <Pressable accessibilityRole={node.type} accessibilityLabel={spokenLabel} accessibilityState={{ checked: selected }} onPress={() => change({ [name]: multiple ? selected ? (value as string[]).filter(item => item !== node.value) : [...(value as string[] || []), node.value!] : selected && node.type === 'checkbox' ? undefined : node.value })} style={[productImage ? ui.compactPanel : ui.panel, required && { backgroundColor: colors.pale, borderColor: colors.primary }, { minHeight: 44, flexDirection: 'row', alignItems: 'center' }]}><Text style={ui.body}>{selected ? '☑' : '☐'}</Text>{productImage && <Image source={productImage} accessible={false} style={{ width: 24, height: 24 }} resizeMode="contain"/>}<Text style={[...labelStyle, { flex: 1 }]}>{!productImage && icon ? icon + ' ' : ''}{title}</Text></Pressable>;
  }
  if (node.type === 'select') {
    const options = selectedOptions(node, values, all);
    return <View style={{ gap: 8 }}><Text style={labelStyle}>{title}</Text><Button accessibilityLabel={submission ? spokenLabel + ', ' + (options.find(option => option.value === value)?.label || 'Bitte auswählen') : undefined} title={options.find(option => option.value === value)?.label || 'Bitte auswählen'} secondary onPress={() => setOpen(true)}/><Modal visible={open} onRequestClose={() => setOpen(false)} animationType="slide"><SafeAreaView style={ui.screen}><ScrollView contentContainerStyle={ui.content}><Text style={ui.heading}>{node.label}</Text><Button title="Schließen" cancel secondary onPress={() => setOpen(false)}/>{options.map((option, index) => <Button key={option.value + index} title={(option.value === value ? '✓ ' : '') + option.label} secondary onPress={() => { change({ [name]: option.value }); setOpen(false); }}/>)}</ScrollView></SafeAreaView></Modal></View>;
  }
  if (node.type === 'file') return <View style={{ gap: 12 }}><Text style={labelStyle}>{title}</Text><PhotoInput screenshot={bug && name === 'screenshot'} value={value as Upload[] || []} multiple={node.multiple} onChange={files => change({ [name]: files })}/></View>;
  const numericPostcode = submission && numericPostalCode(name, values);
  const email = node.type === 'email';
  const textContentType = email ? 'emailAddress' : submission ? ({
    street: 'streetAddressLine1', house_number: 'none', postal_code: 'postalCode',
    locality: 'addressCity', country: 'countryName',
  } as const)[name as 'street' | 'house_number' | 'postal_code' | 'locality' | 'country'] : undefined;
  const androidAutofill = email && Platform.OS === 'android' ? 'email' : submission && Platform.OS === 'android' ? ({
    street: 'address-line1', house_number: 'off', postal_code: 'postal-code',
    locality: 'postal-address-locality', country: 'postal-address-country',
  } as const)[name as 'street' | 'house_number' | 'postal_code' | 'locality' | 'country'] : undefined;
  const onTextChange = (text: string) => {
    if (submission && name === 'street' && text.length > 1 && (!text.startsWith(String(value || '')) || text.length - String(value || '').length > 1)) {
      const address = pastedAddress(text);
      if (address) { change(address); return; }
    }
    change({ [name]: text });
  };
  const keyboardType = numericPostcode ? 'number-pad' : node.type === 'email' ? 'email-address' : node.type === 'tel' ? 'phone-pad' : node.type === 'number' ? 'decimal-pad' : node.type === 'url' ? 'url' : 'default';
  return <View style={{ gap: 8 }}><Text style={labelStyle}>{title}</Text>{['date', 'time', 'datetime-local'].includes(node.type || '') && <Text style={ui.muted}>{node.type === 'date' ? 'Format: JJJJ-MM-TT' : node.type === 'time' ? 'Format: HH:MM' : 'Format: JJJJ-MM-TTTHH:MM'}</Text>}<TextInput accessibilityLabel={spokenLabel} style={[ui.input, required && { backgroundColor: colors.pale, borderColor: colors.primary }, node.type === 'textarea' && { minHeight: 120, textAlignVertical: 'top' }]} value={typeof value === 'string' ? value : ''} onChangeText={onTextChange} textContentType={Platform.OS === 'ios' ? textContentType : undefined} autoComplete={androidAutofill} importantForAutofill={email ? 'yes' : 'auto'} keyboardType={keyboardType} autoCapitalize={['email', 'url', 'password'].includes(node.type || '') ? 'none' : 'sentences'} autoCorrect={!['email', 'url', 'password'].includes(node.type || '')} secureTextEntry={node.type === 'password'} multiline={node.type === 'textarea'} maxLength={numericPostcode ? 5 : submission && name === 'postal_code' ? 20 : node.maxLength || undefined} placeholder={node.placeholder}/></View>;
}
