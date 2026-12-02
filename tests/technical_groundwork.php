<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function groundwork_request(string $path, string $accept = 'text/html', bool $head = false): array
{
    $handle = curl_init('http://127.0.0.1' . $path);
    $headers = [];
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_NOBODY => $head,
        CURLOPT_HTTPHEADER => ['Accept: ' . $accept],
        CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
            $length = strlen($line);
            $line = trim($line);
            if ($line !== '' && str_contains($line, ':')) {
                [$name, $value] = array_map('trim', explode(':', $line, 2));
                $headers[strtolower($name)][] = $value;
            }
            return $length;
        },
    ]);
    $body = curl_exec($handle);
    if (!is_string($body)) throw new RuntimeException('HTTP request failed for ' . $path);

    return [
        'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
        'type' => (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE),
        'headers' => $headers,
        'body' => $body,
    ];
}

function groundwork_links(array $response): string
{
    return implode(', ', $response['headers']['link'] ?? []);
}

foreach ([
    groundwork_request('/'),
    groundwork_request('/', 'text/markdown'),
    groundwork_request('/', 'text/html', true),
    groundwork_request('/', 'text/markdown', true),
] as $response) {
    assert_true($response['status'] === 200, 'Homepage GET or HEAD failed.');
    $links = groundwork_links($response);
    foreach (['api-catalog', 'service-desc', 'service-doc'] as $relation) {
        assert_true(substr_count($links, 'rel="' . $relation . '"') === 1, 'Missing or duplicate homepage Link relation: ' . $relation);
    }
    assert_true(str_contains($links, '/.well-known/api-catalog'), 'Configured API catalog URL is missing.');
    assert_true(str_contains($links, '/openapi.json'), 'Configured OpenAPI URL is missing.');
    assert_true(str_contains($links, '/api-dokumentation'), 'Configured API documentation URL is missing.');
}

$catalog = groundwork_request('/.well-known/api-catalog', 'application/linkset+json');
assert_true($catalog['status'] === 200 && str_starts_with(strtolower($catalog['type']), 'application/linkset+json'), 'API catalog GET is unavailable or has the wrong media type.');
assert_true(str_contains(strtolower($catalog['type']), 'profile='), 'API catalog media type lacks the RFC 9727 profile.');
$catalogData = json_decode($catalog['body'], true, 512, JSON_THROW_ON_ERROR);
$serviceDoc = $catalogData['linkset'][0]['service-doc'][0]['href'] ?? '';
assert_true($serviceDoc === 'https://www.landundstand.de/api-dokumentation', 'API catalog service-doc is not the API documentation.');
assert_true(!str_contains($catalog['body'], '/fuer-anbieter'), 'API catalog still points at the provider page.');

$catalogHead = groundwork_request('/.well-known/api-catalog', 'application/linkset+json', true);
assert_true($catalogHead['status'] === 200 && $catalogHead['body'] === '', 'API catalog HEAD response is invalid.');
assert_true(substr_count(groundwork_links($catalogHead), 'rel="api-catalog"') === 1, 'API catalog HEAD lacks its api-catalog Link relation.');

$openApi = groundwork_request('/openapi.json', 'application/vnd.oai.openapi+json');
$openApiData = json_decode($openApi['body'], true, 512, JSON_THROW_ON_ERROR);
assert_true($openApi['status'] === 200 && ($openApiData['openapi'] ?? null) === '3.1.0', 'OpenAPI description is invalid.');

$documentation = groundwork_request('/api-dokumentation');
assert_true($documentation['status'] === 200 && str_contains($documentation['body'], '<h1>API-Dokumentation</h1>'), 'Human-readable API documentation is unavailable.');
$documentationMarkdown = groundwork_request('/api-dokumentation', 'text/markdown');
assert_true($documentationMarkdown['status'] === 200 && str_starts_with(strtolower($documentationMarkdown['type']), 'text/markdown'), 'API documentation is unavailable as Markdown.');

$authMd = groundwork_request('/auth.md', 'text/markdown');
assert_true($authMd['status'] === 404, 'auth.md must stay unpublished without a supported agent-registration flow.');

echo "Technical groundwork checks passed\n";
