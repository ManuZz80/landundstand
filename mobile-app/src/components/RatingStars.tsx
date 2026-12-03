import { Text, View } from 'react-native';
import Svg, { Path } from 'react-native-svg';
import { ui } from '../theme';

const outline = 'M12 2.5 14.9 8.8 21.8 9.6 16.7 14.4 18 21.2 12 17.8 6 21.2 7.3 14.4 2.2 9.6 9.1 8.8Z';
const leftHalf = 'M12 2.5V17.8L6 21.2 7.3 14.4 2.2 9.6 9.1 8.8Z';
const gold = '#946500';

export function RatingStars({ value, count }: { value: number; count?: number }) {
  const stars = Math.ceil(Math.max(0, Math.min(5, value)) * 2) / 2;
  const total = count === undefined ? '' : count + (count === 1 ? ' Bewertung' : ' Bewertungen');
  return <View accessible accessibilityLabel={stars.toLocaleString('de-DE') + ' von 5 Sternen' + (total ? ', ' + total : '')}
    style={{ flexDirection: 'row', alignItems: 'center', flexWrap: 'wrap', gap: 4 }}>
    {total ? <Text style={ui.actionText}>Bewertung</Text> : null}
    <View style={{ flexDirection: 'row' }}>{[0, 1, 2, 3, 4].map(i =>
      <Svg key={i} width={18} height={18} viewBox="0 0 24 24" accessible={false}>
        <Path d={outline} stroke={gold} strokeWidth={1.5} strokeLinejoin="round" fill={stars >= i + 1 ? gold : 'none'}/>
        {stars === i + 0.5 && <Path d={leftHalf} fill={gold}/>}
      </Svg>)}</View>
    {total ? <Text style={ui.muted}>({total})</Text> : null}
  </View>;
}
