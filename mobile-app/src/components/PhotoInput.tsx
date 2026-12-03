import { useState } from 'react';
import { Alert, Image, Text, View } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import * as ImageManipulator from 'expo-image-manipulator';
import { Button } from './common';
import type { Upload } from '../data/native';
import { ui } from '../theme';
export function PhotoInput({ value, multiple, onChange, screenshot }: { screenshot?: boolean; value: Upload[]; multiple?: boolean; onChange: (files: Upload[]) => void }) {
  const [busy, setBusy] = useState(false);
  const pick = async (camera: boolean) => {
    setBusy(true);
    try {
      if (camera && !(await ImagePicker.requestCameraPermissionsAsync()).granted) { Alert.alert('Kamera nicht freigegeben', 'Du kannst stattdessen ein Bild aus der Galerie auswählen.'); return; }
      const result = camera ? await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 0.9 }) : await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsMultipleSelection: multiple, selectionLimit: multiple ? Math.max(1, 20 - value.length) : 1, quality: 0.9 });
      if (result.canceled) return;
      const files: Upload[] = [];
      for (const asset of result.assets) {
        const context = ImageManipulator.ImageManipulator.manipulate(asset.uri);
        if (Math.max(asset.width, asset.height) > 1920) context.resize(asset.width >= asset.height ? { width: 1920 } : { height: 1920 });
        const rendered = await context.renderAsync();
        const photo = await rendered.saveAsync({ compress: 0.82, format: ImageManipulator.SaveFormat.JPEG });
        files.push({ uri: photo.uri, name: 'standfoto-' + Date.now() + '-' + files.length + '.jpg', type: 'image/jpeg' });
      }
      onChange(multiple ? [...value, ...files].slice(0, 20) : files.slice(0, 1));
    } catch { Alert.alert('Foto nicht verfügbar', 'Das Bild konnte nicht vorbereitet werden. Bitte wähle ein anderes Bild.'); }
    finally { setBusy(false); }
  };
  return <View style={{ gap: 16 }}><View style={ui.row}>{!screenshot && <Button title="Kamera" disabled={busy || (!!multiple && value.length >= 20)} onPress={() => void pick(true)}/>}<Button title={screenshot ? 'Bild auswählen' : 'Galerie'} secondary disabled={busy} onPress={() => void pick(false)}/></View>{busy && <Text style={ui.muted}>Bilder werden vorbereitet …</Text>}{value.map((file, index) => <View key={file.uri} style={{ gap: 12 }}><Image source={{ uri: file.uri }} style={{ width: '100%', height: 160 }} resizeMode="contain" accessibilityLabel={'Ausgewähltes Foto ' + (index + 1)}/><Button title={'Foto ' + (index + 1) + ' entfernen'} secondary onPress={() => onChange(value.filter((_, i) => i !== index))}/></View>)}</View>;
}
