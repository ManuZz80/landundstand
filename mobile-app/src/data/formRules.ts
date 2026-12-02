import type { FormValues, NativeNode } from './native';
import { flatten } from './native';
export function visible(node: NativeNode, values: FormValues, nodes: NativeNode[], stopCount: number): boolean {
  return createVisibility(values, flatten(nodes), stopCount)(node);
}
export function createVisibility(values: FormValues, fields: NativeNode[], stopCount: number) {
  const provider = fields.find(field => field.name === 'provider_type_id')?.options?.find(option => option.value === values.provider_type_id)?.provider;
  const mobile = ['mobile', 'market'].includes(String(values.sale_type));
  const eggId = fields.find(field => field.categorySlug === 'eier')?.value;
  const rules: Record<string, boolean> = { deletion: values.report_type === 'deletion', mobile, fixed: !mobile, own: values.ownership === 'own', found: ['found', 'visitor'].includes(String(values.ownership || values.requester_role)), customName: !!values.has_custom_name, eggs: !!eggId && (values['categories[]'] as string[] || []).includes(eggId), commercial: !!provider && provider !== 'private', agricultural: provider === 'agricultural', organic: !!values.organic_declared };
  return (node: NativeNode) => (node.routeIndex === undefined || node.routeIndex < stopCount) && (node.when || []).every(rule => rule.startsWith('update:') ? (values['change_fields[]'] as string[] || []).includes(rule.slice(7)) : rules[rule] !== false);
}
export function formFields(nodes: NativeNode[], values: FormValues, stopCount: number, all = nodes, isVisible = createVisibility(values, flatten(all), stopCount)): NativeNode[] {
  return nodes.flatMap(node => !isVisible(node) ? [] : node.kind === 'field' ? [node] : formFields(node.nodes || [], values, stopCount, all, isVisible));
}
export function selectedOptions(node: NativeNode, values: FormValues, all: NativeNode[]) {
  const provider = flatten(all).find(field => field.name === 'provider_type_id')?.options?.find(option => option.value === values.provider_type_id)?.provider;
  return (node.options || []).filter(option => !(provider === 'private' && option.privateUnavailable) && (!option.allowedProviders || option.allowedProviders.split(' ').includes(provider || '')));
}
