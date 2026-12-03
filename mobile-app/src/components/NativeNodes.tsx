import { useState } from 'react';
import { Pressable, Text, View } from 'react-native';
import type { ReactNode } from 'react';
import type { NativeNode, NativeResponse } from '../data/native';
import { followLink } from '../data/links';
import { NativeImage } from './NativeImage';
import { Button } from './common';
import { NativeForm } from './NativeForm';
import { ui } from '../theme';

export type NativeContext = { field?: (node: NativeNode) => ReactNode; visible?: (node: NativeNode) => boolean; complete: (result: NativeResponse) => void };
export function NativeNodes({ nodes, context }: { nodes: NativeNode[]; context: NativeContext }) {
  return <>{nodes.map((node, index) => context.visible && !context.visible(node) ? null : <Node key={index} node={node} context={context}/>)}</>;
}
function Node({ node, context }: { node: NativeNode; context: NativeContext }) {
  const [expanded, setExpanded] = useState(false);
  if (node.kind === 'text') return node.text?.trim() ? <Text style={ui.body}>{node.text}</Text> : null;
  if (node.kind === 'heading') return <Text accessibilityRole="header" style={ui.heading}>{node.text}</Text>;
  if (node.kind === 'image') return node.url ? <NativeImage url={node.url} label={node.text || 'Bild'}/> : null;
  if (node.kind === 'link') return <Button title={node.text || 'Öffnen'} secondary onPress={() => void followLink(node.url || '', node.download)}/>;
  if (node.kind === 'form') return <NativeForm node={node} complete={context.complete}/>;
  if (node.kind === 'section' && /^(?:[iⓘ]\s*)?So funktioniert (PayPal|Wero)$/i.test(node.text || '')) {
    return <View style={ui.compactPanel}><Pressable accessibilityRole="button" accessibilityState={{ expanded }} style={ui.textAction} onPress={() => setExpanded(current => !current)}><Text style={ui.actionText}>{node.text?.replace(/^[iⓘ]\s*/i, '')}</Text></Pressable>{expanded && <NativeNodes nodes={node.nodes || []} context={context}/>}</View>;
  }
  if (node.kind === 'section') return <View style={ui.compactPanel}>
    <Pressable accessibilityRole="button" accessibilityLabel={node.text} accessibilityState={{ expanded }}
      onPress={() => setExpanded(value => !value)} style={{ minHeight: 44, flexDirection: 'row', alignItems: 'center', gap: 8 }}>
      <Text style={[ui.actionText, { flex: 1 }]}>{node.text}</Text><Text accessible={false} style={ui.actionText}>{expanded ? '⌃' : '⌄'}</Text>
    </Pressable>
    {expanded && <NativeNodes nodes={node.nodes || []} context={context}/>}
  </View>;
  if (node.tag === 'dl') return <View style={{ gap: 4 }}><NativeNodes nodes={node.nodes || []} context={context}/></View>;
  if (node.tag === 'dt') return <Text style={[ui.actionText, { marginTop: 8 }]}><Inline nodes={node.nodes || []}/></Text>;
  if (['field', 'submit', 'challenge', 'position', 'addStop', 'removeStop'].includes(node.kind)) return context.field?.(node) || null;
  const content = node.nodes || [];
  if (node.id === 'category-selection' && context.field) return <View style={[ui.compactPanel, { backgroundColor: '#e5efe9' }]}><Text style={ui.actionText}>Produkte · Pflichtfeld</Text><Text style={ui.body}>Mindestens ein Produkt auswählen</Text><NativeNodes nodes={content} context={context}/></View>;
  const inline = ['p', 'span', 'strong', 'small', 'li', 'time', 'dt', 'dd'].includes(node.tag || '') && !content.some(item => ['form', 'field', 'submit', 'image', 'section'].includes(item.kind));
  if (inline) return <Text style={ui.body}><Inline nodes={content}/></Text>;
  return <View style={{ gap: 16 }}><NativeNodes nodes={content} context={context}/></View>;
}
function Inline({ nodes }: { nodes: NativeNode[] }) {
  return <>{nodes.map((node, index) => node.kind === 'link' ? <Text key={index} accessibilityRole="link" style={{ textDecorationLine: 'underline' }} onPress={() => void followLink(node.url || '', node.download)}>{node.text} </Text> : node.nodes ? <Inline key={index} nodes={node.nodes}/> : <Text key={index}>{node.text} </Text>)}</>;
}
