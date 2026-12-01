import { nativeRequest } from './native';
import type { Envelope, News } from './types';
export async function loadNews(page: number): Promise<Envelope<News[]>> {
  const result = await nativeRequest<{ items: News[]; page: number; has_more: boolean }>('/neuigkeiten?format=data&seite=' + page);
  if (result.meta.status >= 400 || !Array.isArray(result.data.items)) throw new Error('Die Neuigkeiten konnten nicht geladen werden.');
  return { data: result.data.items, meta: { page: result.data.page, has_more: result.data.has_more }, error: null };
}
