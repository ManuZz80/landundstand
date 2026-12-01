import { useCallback, useState } from 'react';
import { Text, View } from 'react-native';
import { NewsCard } from '../../components/NewsCard';
import { Button, Page, Status } from '../../components/common';
import { loadNews } from '../../data/news';
import { useFocusEffect } from 'expo-router';
import { useResource } from '../../data/useResource';
import { ui } from '../../theme';
import { MenuRow } from '../../components/MenuRow';
import { screenLink } from '../../data/links';
export default function NewsScreen() {
  const [page, setPage] = useState(1);
  const loader = useCallback(() => loadNews(page), [page]);
  const resource = useResource('news:' + page, loader);
  const retry = resource.retry;
  useFocusEffect(useCallback(() => { retry(); }, [retry]));
  return <Page title="Neues vom Wegesrand"><View style={ui.compactPanel}><Text style={ui.actionText}>Keine Neuigkeiten verpassen</Text><MenuRow title="Newsletter abonnieren" icon="mail" onPress={() => screenLink('/newsletter')}/></View><Button title="Neuigkeiten aktualisieren" compact secondary disabled={resource.loading} onPress={resource.retry}/><Status {...resource}/>{resource.data?.data.map(item => <NewsCard key={item.id} item={item} onChanged={resource.retry}/>)}{resource.data?.data.length === 0 && <Text style={ui.body}>Derzeit gibt es keine veröffentlichten Neuigkeiten.</Text>}<View style={ui.row}>{page > 1 && <Button title="Vorherige Seite" secondary onPress={() => setPage(value => value - 1)}/ >}{resource.data?.meta.has_more && <Button title="Weitere Neuigkeiten" onPress={() => setPage(value => value + 1)}/>}</View></Page>;
}
