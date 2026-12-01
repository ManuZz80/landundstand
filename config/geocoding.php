<?php

declare(strict_types=1);

use App\Support\Env;

$apiKey = trim(Env::get('GEOAPIFY_API_KEY', '') ?? '');
if ($apiKey === '') {
    $apiKey = trim(Env::get('GEOCODING_API_KEY', '') ?? '');
}

return [
    'provider' => 'geoapify',
    'fallback_provider' => 'local',
    'endpoint' => 'https://api-eu.geoapify.com/v1/geocode/search?text={query}&filter=countrycode:de&limit=5&format=geojson&apiKey={key}',
    'reverse_endpoint' => 'https://api-eu.geoapify.com/v1/geocode/reverse?lat={latitude}&lon={longitude}&format=geojson&apiKey={key}',
    'api_key' => $apiKey,
    'timeout_seconds' => 6,
    'user_agent' => 'LandUndStand/1.0 (kontakt@landundstand.de)',
];
