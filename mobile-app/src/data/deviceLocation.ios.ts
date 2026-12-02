import * as Location from 'expo-location';
export class LocationPermissionError extends Error {
  constructor(public canAskAgain: boolean) { super('Standort nicht freigegeben.'); }
}
export async function deviceLocation(requestPermission = true): Promise<{ point: [number, number]; approximate: boolean; recent: boolean }> {
  const permission = await (requestPermission ? Location.requestForegroundPermissionsAsync() : Location.getForegroundPermissionsAsync());
  if (permission.status !== 'granted') throw new LocationPermissionError(permission.canAskAgain);
  if (!await Location.hasServicesEnabledAsync()) throw new Error('Bitte aktiviere den Gerätestandort und tippe anschließend erneut auf Mein Standort.');
  let timer: ReturnType<typeof setTimeout> | undefined;
  try {
    let recent = false;
    let position: Location.LocationObject;
    try {
      position = await Promise.race([Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.High, mayShowUserSettingsDialog: false }), new Promise<never>((_, reject) => { timer = setTimeout(() => reject(new Error('timeout')), 15000); })]);
    } catch {
      const last = await Location.getLastKnownPositionAsync({ maxAge: 120000, requiredAccuracy: 3000 });
      if (!last) throw new Error('Noch keine aktuelle Position verfügbar. Versuche es im Freien erneut oder suche nach einem Ort.');
      position = last; recent = true;
    }
    const { latitude, longitude, accuracy } = position.coords;
    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) throw new Error('Die Geräteposition konnte nicht gelesen werden.');
    return { point: [longitude, latitude], approximate: (accuracy || 0) > 500, recent };
  } finally { if (timer) clearTimeout(timer); }
}
