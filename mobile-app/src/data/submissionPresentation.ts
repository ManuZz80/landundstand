import type { FormValues, NativeNode } from './native';

export function submissionNodes(nodes: NativeNode[], title: string): NativeNode[] {
  return nodes.flatMap<NativeNode>(node => {
    if (node.tag === 'p' && node.nodes?.length === 1 && node.nodes[0]?.text === 'Wähle die Anbieterart und die Art der Verkaufsstelle. Danach gibst du den Standort an.') return [];
    if (node.kind === 'heading' && node.text === title) return [];
    if (node.kind === 'field') {
      return [{ ...node, label: node.label?.replace(/\*/g, '').replace(/\s+/g, ' ').trim() }];
    }
    if (node.id === 'required-fields-note') {
      return [{ ...node, nodes: [{ kind: 'text', text: 'Erforderliche Angaben sind mit „Pflichtfeld“ gekennzeichnet.' }, ...(node.nodes || []).filter(child => child.kind === 'link')] }];
    }
    if (node.kind === 'text' && /^\s*\*+\s*$/.test(node.text || '')) return [];
    // The API also supplies the associated label on the provider select itself.
    if (node.tag === 'label' && node.nodes?.some(child => child.text === 'Anbieterart')) return [];
    if (!node.nodes) return [node];
    const children = submissionNodes(node.nodes, title);
    if (!children.length) return [];
    // HTML layout wrappers around individual controls must not reserve space when the field is hidden.
    if (node.kind === 'group' && !node.id && !node.tag && !node.when?.length && node.routeIndex === undefined && children.length === 1) return children;
    return [{ ...node, nodes: children }];
  });
}

export function submissionRequired(field: NativeNode, values: FormValues): boolean {
  const mobile = ['mobile', 'market'].includes(String(values.sale_type));
  switch (field.name) {
    case 'street':
    case 'house_number': return mobile || !values.no_official_address;
    case 'location_description': return !mobile && !!values.no_official_address;
    case 'phone': return values.ownership === 'own';
    case 'operator_name':
    case 'operator_email':
    case 'operator_email_confirmation':
    case 'operator_phone':
    case 'operator_address': return values.ownership === 'found';
    case 'country': return mobile;
    default: return !!field.required;
  }
}

export function pastedAddress(text: string): Record<string, string> | undefined {
  // Apple Contacts and the clipboard can deliver a full postal address in one edit.
  const address = text.trim().replace(/(?:[,;]\s*|\s+)(?:Deutschland|Germany|DE)$/i, '').trim();
  const match = address.match(/^([^,;\r\n]+?\S)\s+(\d+[a-z]?(?:\s*[-/]\s*\d+[a-z]?|\s+[a-z]\b)?)\s*(?:[,;]\s*|\s+)(?:D-)?(\d{5})\s+([^\d,;\r\n]+)$/i);
  if (!match) return undefined;
  return { street: match[1]!.trim(), house_number: match[2]!.trim(), postal_code: match[3]!, locality: match[4]!.trim() };
}

export function numericPostalCode(name: string, values: FormValues): boolean {
  if (/^route_stops\[\d+\]\[postal_code\]$/.test(name)) return true;
  if (name !== 'postal_code') return false;
  return !['mobile', 'market'].includes(String(values.sale_type)) || /^(Deutschland|Germany|DE)$/i.test(String(values.country || 'Deutschland').trim());
}

export function submissionErrorTarget(key: string) {
  const aliases: Record<string, string> = {
    categories: 'categories[]', official_address: 'street', business_address: 'street',
    business_postal_code: 'postal_code', operator_contact: 'operator_email',
    location_confirmation: 'position', location_precision: 'position', location: 'position',
    photos: 'photos[]', turnstile: 'challenge', route_stops: 'route_stops[0][stop_name]',
  };
  return aliases[key] || key;
}

export function submissionIssue(field: NativeNode, values: FormValues): string | undefined {
  const name = field.name!;
  const raw = values[name];
  const value = typeof raw === 'string' ? raw.trim() : raw;
  if (name === 'categories[]' && !value?.length) return 'Wähle mindestens ein Produkt.';
  if (submissionRequired(field, values) && !value?.length) return 'Bitte ergänze diese Angabe.';
  if (typeof value !== 'string' || !value) return;
  if (name === 'operator_phone' && (value.length > 40 || !/^[0-9+()/.\s-]+$/.test(value) || value.replace(/\D/g, '').length < 6)) return 'Gib eine gültige Telefonnummer ein.';
  if (name === 'operator_name' && Array.from(value).length > 190) return 'Der Betreibername darf höchstens 190 Zeichen lang sein.';
  if (name === 'operator_address' && Array.from(value).length > 1000) return 'Die Postanschrift darf höchstens 1000 Zeichen lang sein.';
  if (numericPostalCode(name, values) && !/^\d{5}$/.test(value)) return 'Gib eine fünfstellige Postleitzahl ein.';
  if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return 'Gib eine vollständige E-Mail-Adresse ein.';
  if (name.endsWith('email_confirmation') && value !== values[name.replace(/_confirmation$/, '')]) return 'Die beiden E-Mail-Adressen müssen übereinstimmen.';
  if (field.minLength && value.length < field.minLength) return 'Gib mindestens ' + field.minLength + ' Zeichen ein.';
}
