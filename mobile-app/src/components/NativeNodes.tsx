import { useState } from 'react';
import { Pressable, Text, View } from 'react-native';
import type { ReactNode } from 'react';
import type { NativeNode, NativeResponse } from '../data/native';
import { followLink } from '../data/links';
import { NativeImage } from './NativeImage';
import { Button } from './common';
import { NativeForm } from './NativeForm';
import { colors, ui } from '../theme';

export type NativeContext = { onDark?: boolean; editorial?: boolean; field?: (node: NativeNode) => ReactNode; visible?: (node: NativeNode) => boolean; complete: (result: NativeResponse) => void };
export function NativeNodes({ nodes, context }: { nodes: NativeNode[]; context: NativeContext }) {
  return <>{nodes.map((node, index) => context.visible && !context.visible(node) ? null : <Node key={index} node={node} context={context}/>)}</>;
}
function Node({ node, context }: { node: NativeNode; context: NativeContext }) {
  const [expanded, setExpanded] = useState(false);
  const content = node.nodes || [];
  const classes = (node.classes || '').split(/\s+/);
  if (node.kind === 'text' && (node.text === '\\n' || node.text === '\n')) return null;
  if (node.kind === 'text') return node.text?.trim() ? <Text style={ui.body}>{node.text}</Text> : null;
  if (node.kind === 'heading') return <Text accessibilityRole="header" style={[context.editorial ? node.tag === 'h1' ? ui.title : ui.editorialHeading : ui.heading, context.onDark && ui.lightBody]}>{node.text}</Text>;
  if (node.kind === 'image') return node.url ? <NativeImage url={node.url} label={node.text || 'Bild'}/> : null;
  if (node.kind === 'link') return <Button title={node.text || 'Öffnen'} secondary onPress={() => void followLink(node.url || '', node.download)}/>;
  if (node.kind === 'form') return <NativeForm node={node} complete={context.complete}/>;
  if (node.kind === 'section' && /^[iⓘ]$/i.test(node.text?.trim() || '')) {
    const label = node.label || 'Hinweis zum Druck anderer Materialien';
    return <View style={ui.compactPanel}><Pressable accessibilityRole="button" accessibilityLabel={label}
      accessibilityState={{ expanded }} onPress={() => setExpanded(!expanded)} style={[ui.actionRow, ui.textAction]}>
      <Text accessible={false} style={ui.infoIcon}>i</Text><Text style={[ui.actionText, { flex: 1 }]}>{label}</Text>
    </Pressable>{expanded && <NativeNodes nodes={content} context={context}/>}</View>;
  }
  if (node.kind === 'section' && /^(?:[iⓘ]\s*)?So funktioniert (PayPal|Wero)$/i.test(node.text || '')) {
    return <View style={ui.compactPanel}><Pressable accessibilityRole="button" accessibilityState={{ expanded }} style={ui.textAction} onPress={() => setExpanded(current => !current)}><Text style={ui.actionText}>{node.text?.replace(/^[iⓘ]\s*/i, '')}</Text></Pressable>{expanded && <NativeNodes nodes={node.nodes || []} context={context}/>}</View>;
  }
  if (node.kind === 'section') return <View style={[ui.compactPanel, context.editorial && ui.editorialTopic]}>
    <Pressable accessibilityRole="button" accessibilityLabel={node.text} accessibilityState={{ expanded }}
      onPress={() => setExpanded(value => !value)} style={{ minHeight: 44, flexDirection: 'row', alignItems: 'center', gap: 8 }}>
      <Text style={[ui.actionText, { flex: 1 }]}>{node.text}</Text><Text accessible={false} style={ui.actionText}>{expanded ? '⌃' : '⌄'}</Text>
    </Pressable>
    {expanded && <NativeNodes nodes={node.nodes || []} context={context}/>}
  </View>;
  if (node.tag === 'dl') return <View style={{ gap: 4 }}><NativeNodes nodes={node.nodes || []} context={context}/></View>;
  if (node.tag === 'dt') return <Text style={[ui.actionText, { marginTop: 8 }]}><Inline nodes={node.nodes || []}/></Text>;
  if (['field', 'submit', 'challenge', 'position', 'addStop', 'removeStop'].includes(node.kind)) return context.field?.(node) || null;
  if (node.id === 'category-selection' && context.field) return <View style={[ui.compactPanel, { backgroundColor: '#e5efe9' }]}><Text style={ui.actionText}>Produkte · Pflichtfeld</Text><Text style={ui.body}>Mindestens ein Produkt auswählen</Text><NativeNodes nodes={content} context={context}/></View>;
  const inline = ['p', 'span', 'strong', 'small', 'li', 'time', 'dt', 'dd'].includes(node.tag || '') && !content.some(item => ['form', 'field', 'submit', 'image', 'section'].includes(item.kind));
  if (context.editorial && node.tag === 'p' && content.length === 1 && content[0]?.kind === 'link') {
    return <Node node={content[0]} context={context}/>;
  }
  const badge = classes.includes('feature-category') || (node.tag === 'p' && content.length === 1 && ['Bugfixing', 'Usability-Fix', 'Feature'].includes(content[0]?.text || ''));
  if (inline) return <Text style={[context.editorial && (badge || classes.includes('eyebrow')) ? ui.editorialLabel : ui.body, context.onDark && (classes.includes('eyebrow') ? ui.darkEyebrow : ui.lightBody)]}><Inline nodes={content}/></Text>;
  const darkCard = classes.includes('about-start-card') || classes.includes('about-cta');
  const isBugfix = classes.includes('Bugfixing');
  const isUsability = classes.includes('Usability-Fix');
  const card = context.editorial && (node.tag === 'aside' || node.tag === 'section' || node.tag === 'article' || classes.includes('notice') || classes.includes('panel'));
  const featured = card && (node.tag === 'aside' || classes.some(c => ['notice', 'callout-card', 'about-fact-card'].includes(c)));
  return <View style={[{ gap: 16 }, card && ui.panel, featured && ui.editorialHighlight, isBugfix && ui.bugfixCard, isUsability && ui.usabilityCard, darkCard && ui.darkCard]}><NativeNodes nodes={content} context={darkCard ? { ...context, onDark: true } : context}/></View>;
}
function Inline({ nodes }: { nodes: NativeNode[] }) {
  return <>{nodes.map((node, index) => {
    const br = (n?: NativeNode) => n?.kind === 'text' && (n.text === '\\n' || n.text === '\n');
    if (br(node)) return <Text key={index}>{'\n'}</Text>;
    const next = nodes[index + 1];
    const space = next && !br(next) && !/^[.,;:!?)]/.test(next.text || '') ? ' ' : '';
    if (node.kind === 'link') return <Text key={index} accessibilityRole="link" style={{ color: colors.primary, textDecorationLine: 'underline' }}
      onPress={() => void followLink(node.url || '', node.download)}>{node.text}{space}</Text>;
    return <Text key={index} style={node.tag === 'strong' ? { fontWeight: '700' } : undefined}>{node.nodes ? <Inline nodes={node.nodes}/> : node.text}{space}</Text>;
  })}</>;
}
