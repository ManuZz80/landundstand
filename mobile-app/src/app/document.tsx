import { useLocalSearchParams } from 'expo-router';
import { Page } from '../components/common';
import { DocumentActions } from '../components/DocumentActions';
export default function DocumentScreen() { const { url } = useLocalSearchParams<{ url: string }>(); return <Page title="Speichern, teilen & drucken"><DocumentActions source={{ url }}/></Page>; }
