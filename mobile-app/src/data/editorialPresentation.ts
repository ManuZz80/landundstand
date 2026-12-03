import type { NativeNode } from './native';

const morePaths = new Set(['/fragen-und-antworten', '/fuer-anbieter', '/ueber-uns', '/funktionen', '/kontakt',
  '/fehler-melden', '/newsletter', '/markenmaterial', '/rechtliches/impressum', '/rechtliches/datenschutz', '/rechtliches/nutzungsbedingungen']);

function textOf(node: NativeNode): string {
  return node.text ?? (node.nodes || []).map(textOf).join(' ');
}

function disclosure(heading: NativeNode, body: NativeNode[]): NativeNode {
  return { kind: 'section', text: heading.text, id: heading.id, nodes: body };
}

function topics(nodes: NativeNode[], faq: boolean): NativeNode[] {
  const result: NativeNode[] = [];
  for (let index = 0; index < nodes.length; index++) {
    const item = nodes[index]!;
    const isTopic = item.kind === 'heading' && (faq ? item.tag === 'h3' || item.text?.endsWith('?') || item.text?.endsWith('“') : item.tag !== 'h1');
    if (!isTopic || !faq && !result.some(n => n.kind === 'heading')) {
      result.push(item);
      continue;
    }
    let end = index + 1;
    while (end < nodes.length) {
      const next = nodes[end]!;
      const isContactCallout = faq && next.tag === 'p' && (next.classes?.split(/\s+/).includes('callout-card') || next.nodes?.[0]?.tag === 'span' && textOf(next.nodes[0]) === 'Noch eine Frage?');
      if (next.kind === 'heading' || next.tag === 'section' || next.kind === 'section' || isContactCallout) break;
      end++;
    }
    const body = nodes.slice(index + 1, end);
    result.push(body.length ? disclosure(item, body) : item);
    index = end - 1;
  }
  return result;
}

export function editorialNodes(path: string, nodes: NativeNode[]): NativeNode[] {
  const page = path.split(/[?#]/)[0] || '';
  if (!morePaths.has(page)) return nodes;
  let foundTitle = false;
  function visit(node: NativeNode): NativeNode {
    if (node.kind === 'form' && page !== '/fehler-melden') return node;
    if (page === '/fehler-melden' && node.classes?.split(' ').includes('bug-screenshot-upload')) {
      const field = node.nodes?.find(n => n.kind === 'field' && n.type === 'file');
      if (field) return { ...node, nodes: [{ ...field, label: 'Screenshot (optional)' },
        ...(node.nodes || []).filter(n => n.id === 'bug-screenshot-help')] };
    }
    if (node.text) {
      // Older web releases still deliver these editorial compounds.
      node = { ...node, text: node.text.replace(/Land-(?:&|und)-Stand-(Werbematerials?|Vorlagen|Anbieter|Material|Suchseite|Newsletter|Hinweis|Adresse|Affiliate-Link|Karte|Aufklebers)\b/g, '$1 von Land & Stand') };
    }
    if (node.kind === 'heading' && !foundTitle) {
      foundTitle = true;
      return { ...node, tag: node.tag || 'h1' };
    }
    if (!node.nodes) return node;
    let children = node.nodes.map(visit);
    if (node.classes?.split(' ').includes('intro') && (page === '/newsletter' || page === '/fehler-melden')) {
      children.push({ kind: 'text', text: page === '/newsletter'
        ? 'Für die Anmeldung benötigen wir deine E-Mail-Adresse und deine Zustimmung zum Newsletter-Versand.'
        : 'Betreff, Beschreibung und Zustimmung zum Datenschutz sind Pflichtfelder. Screenshot und E-Mail-Adresse sind freiwillig.' });
    }
    if (page === '/markenmaterial') {
      const title = children.find(n => n.kind === 'heading' && n.tag === 'h2');
      if (title && (node.tag === 'article' || node.tag === 'section') && !children.some(n => n.tag === 'h1')) {
        return disclosure({ ...title, id: node.id || title.id }, children.filter(n => n !== title));
      }
      if (children.some(n => n.tag === 'h1')) {
        // Keep the individual PDF headings accessible at the same level as the other topics.
        children = topics(children.flatMap(n => n.classes?.split(' ').includes('material-grid') ? n.nodes || [] : [n]), false);
      }
    }
    if (node.tag === 'article' && page === '/funktionen') {
      const label = textOf(children[0] || node);
      if (['Usability-Fix', 'Bugfixing', 'Feature'].includes(label)) node = { ...node, classes: 'platform-news-item ' + label };
    }
    const pageHeading = children.findIndex(n => n.kind === 'heading');
    if (pageHeading > 0 && children[pageHeading - 1]?.tag === 'p' && children[pageHeading - 1]!.nodes?.length === 1) {
      children[pageHeading - 1] = { ...children[pageHeading - 1]!, classes: 'eyebrow' };
    }
    if (node.tag === 'aside' && page === '/ueber-uns') node = { ...node, classes: 'about-start-card' };
    if (page === '/kontakt' && node.tag === 'article') {
      const grouped: NativeNode[] = [];
      let body: NativeNode[] = grouped;
      for (const child of children) {
        if (child.kind === 'heading' && (child.tag === 'h2' || ['So erreichst du uns', 'Fehlerhafte oder unzulässige Einträge melden', 'Wir verkaufen selbst keine Waren'].includes(child.text || ''))) {
          body = [];
          grouped.push({ kind: 'group', tag: 'section', nodes: body });
        }
        body.push(child);
      }
      children = grouped;
    }
    const heading = children.find(n => n.kind === 'heading');
    if (page === '/ueber-uns' && node.tag === 'article' && heading && ['Projektstart', 'Wer dahintersteht', 'Die Grundidee'].includes(heading.text || '')) {
      children = children.filter(n => !(n.tag === 'span' && /^0[123]$/.test(textOf(n))));
    }
    if (page === '/fuer-anbieter' && node.tag === 'section') {
      const inner = children.find(n => n.nodes?.[0]?.kind === 'heading');
      const title = heading ?? inner?.nodes?.[0];
      if (title) return disclosure({ ...title, id: node.id || title.id }, children.filter(n => n !== title).map(n =>
        n === inner ? { ...n, nodes: n.nodes!.filter(c => c !== title) } : n));
    }
    if (['/fragen-und-antworten', '/fuer-anbieter'].includes(page) && node.tag === 'article' && children.some(n => n.kind === 'heading' && (n.tag === 'h1' || n.text === 'Mach deinen Verkaufsstand sichtbar' || n.text === 'Häufige Fragen und Antworten'))) {
      children = topics(children, page === '/fragen-und-antworten');
    }
    if (page === '/funktionen' && node.id?.startsWith('feature-editorial-') && heading) return disclosure(heading, children.filter(n => n !== heading));
    return { ...node, nodes: children };
  }
  return nodes.map(visit);
}

export function isEditorialPage(path?: string) {
  return morePaths.has((path || '').split(/[?#]/)[0]!);
}
