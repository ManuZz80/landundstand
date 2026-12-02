const production = 'https://www.landundstand.de';
const url = new URL(process.env.EXPO_PUBLIC_API_URL || production);
if (url.protocol !== 'https:' || url.username || url.password || url.search || url.hash) {
  throw new Error('Die App benötigt eine HTTPS-Adresse.');
}
const api = url.href.replace(/\/$/, '');
const hosts = url.origin === production ? ['www.landundstand.de', 'landundstand.de'] : [url.hostname];
// Production uses its existing keys, including after updating from previous versions.
const storageSuffix = api === production ? '' : '.' + Array.from(api, c => c.charCodeAt(0).toString(16)).join('');
module.exports = { api, site: url.origin, hosts, storageSuffix };
