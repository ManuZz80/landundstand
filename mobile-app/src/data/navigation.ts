import { Platform } from 'react-native';
import type { Point } from './tour';

export function standNavigationUrl([longitude, latitude]: Point) {
  const coordinates = latitude + ',' + longitude;
  return Platform.OS === 'android'
    ? 'geo:' + coordinates + '?q=' + coordinates
    : 'https://maps.apple.com/?daddr=' + coordinates;
}

export function bicycleNavigationUrl([longitude, latitude]: Point) {
  const coordinates = latitude + ',' + longitude;
  return Platform.OS === 'android'
    ? 'google.navigation:q=' + coordinates + '&mode=b'
    : 'https://www.google.com/maps/dir/?api=1&destination=' + coordinates + '&travelmode=bicycling&dir_action=navigate';
}
