<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Database;

function markdown_http_request(string $path, ?string $accept = null, bool $head = false): array
{
    $handle = curl_init('http://127.0.0.1' . $path);
    $headers = [];
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_NOBODY => $head,
        CURLOPT_HTTPHEADER => $accept === null ? [] : ['Accept: ' . $accept],
        CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
            $length = strlen($line);
            $line = trim($line);
            if ($line === '' || !str_contains($line, ':')) return $length;
            [$name, $value] = array_map('trim', explode(':', $line, 2));
            $headers[strtolower($name)][] = $value;
            return $length;
        },
    ]);
    $body = curl_exec($handle);
    if (!is_string($body)) throw new RuntimeException('HTTP request failed.');
    return [
        'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
        'type' => (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE),
        'headers' => $headers,
        'body' => $body,
    ];
}

function markdown_header_contains(array $response, string $name, string $expected): bool
{
    foreach ($response['headers'][strtolower($name)] ?? [] as $value) {
        if (stripos($value, $expected) !== false) return true;
    }
    return false;
}

$html = markdown_http_request('/');
assert_true($html['status'] === 200 && str_starts_with(strtolower($html['type']), 'text/html'), 'Default home response is not HTML.');
assert_true(markdown_header_contains($html, 'vary', 'Accept'), 'HTML home response does not vary on Accept.');
assert_true(markdown_header_contains($html, 'cache-control', 'no-store'), 'Negotiated home response can be cached unsafely.');

$explicitHtml = markdown_http_request('/', 'text/html');
assert_true($explicitHtml['status'] === 200 && str_starts_with(strtolower($explicitHtml['type']), 'text/html'), 'Explicit HTML request changed representation.');

$markdown = markdown_http_request('/', 'text/markdown');
assert_true($markdown['status'] === 200 && str_starts_with(strtolower($markdown['type']), 'text/markdown'), 'Explicit Markdown request did not return Markdown.');
assert_true(str_starts_with($markdown['body'], "---\n") && str_contains($markdown['body'], '# '), 'Home Markdown structure is invalid.');
assert_true(!str_contains(strtolower($markdown['body']), '<!doctype html>') && !str_contains($markdown['body'], 'Cookies und optionale Dienste'), 'HTML chrome leaked into home Markdown.');
assert_true(!str_contains($markdown['body'], 'Land &amp; Stand'), 'HTML entities remain encoded in the actual Markdown response.');
assert_true(!str_contains($markdown['body'], 'Wird geladen'), 'Dynamic loading placeholder leaked into the actual Markdown response.');
assert_true(!str_contains($markdown['body'], 'Frisch aufgefülltPrivater Stand') && !str_contains($markdown['body'], 'Privater StandSelbstbedienung') && !str_contains($markdown['body'], 'SelbstbedienungVertrauenskasse'), 'Status labels run together in the actual Markdown response.');
assert_true(markdown_header_contains($markdown, 'vary', 'Accept'), 'Markdown response does not vary on Accept.');

$preferredMarkdown = markdown_http_request('/', 'text/html;q=0.4, text/markdown;q=0.9');
assert_true(str_starts_with(strtolower($preferredMarkdown['type']), 'text/markdown'), 'Quality preference for Markdown was ignored.');
$preferredHtml = markdown_http_request('/', 'text/html;q=0.9, text/markdown;q=0.4');
assert_true(str_starts_with(strtolower($preferredHtml['type']), 'text/html'), 'Quality preference for HTML was ignored.');
$rejectedMarkdown = markdown_http_request('/', 'text/markdown;q=0, text/html;q=0.8');
assert_true(str_starts_with(strtolower($rejectedMarkdown['type']), 'text/html'), 'q=0 Markdown rejection was ignored.');

$head = markdown_http_request('/', 'text/markdown', true);
assert_true($head['status'] === 200 && str_starts_with(strtolower($head['type']), 'text/markdown'), 'Markdown HEAD headers differ from GET.');
assert_true($head['body'] === '', 'HEAD response contains a body.');

foreach (['text/html', 'text/markdown', 'text/html', 'text/markdown'] as $accept) {
    $response = markdown_http_request('/', $accept);
    $expected = $accept === 'text/markdown' ? 'text/markdown' : 'text/html';
    assert_true(str_starts_with(strtolower($response['type']), $expected), 'Alternating representation returned the wrong content type.');
    assert_true(($accept === 'text/markdown') === str_starts_with($response['body'], "---\n"), 'Alternating representation returned a mismatched body.');
}

foreach (['/fuer-anbieter', '/fragen-und-antworten', '/ueber-uns', '/rechtliches', '/api-dokumentation'] as $path) {
    $response = markdown_http_request($path, 'text/markdown');
    assert_true($response['status'] === 200 && str_starts_with(strtolower($response['type']), 'text/markdown'), $path . ' does not support Markdown.');
    assert_true(!str_contains(strtolower($response['body']), '<form'), $path . ' leaked a form into Markdown.');
}

$redirect = markdown_http_request('/ueber-uns/', 'text/markdown');
assert_true($redirect['status'] === 301 && markdown_header_contains($redirect, 'location', '/ueber-uns'), 'Trailing-slash redirect changed.');

$apiJson = markdown_http_request('/api/stands', 'application/json');
assert_true($apiJson['status'] === 200 && str_starts_with(strtolower($apiJson['type']), 'application/json'), 'Public stand search no longer defaults to JSON.');
$apiMarkdown = markdown_http_request('/api/stands', 'text/markdown');
assert_true($apiMarkdown['status'] === 200 && str_starts_with(strtolower($apiMarkdown['type']), 'text/markdown'), 'Public stand search does not return Markdown.');
assert_true(str_contains($apiMarkdown['body'], '# Verkaufsstände in Brandenburg'), 'Public search Markdown heading is missing.');

$publishedSlug = Database::connection()->query("SELECT slug FROM stands WHERE status = 'published' ORDER BY id LIMIT 1")->fetchColumn();
assert_true(is_string($publishedSlug) && $publishedSlug !== '', 'No published stand is available for the Markdown HTTP regression.');
$published = markdown_http_request('/stand/' . rawurlencode($publishedSlug), 'text/markdown');
assert_true($published['status'] === 200 && str_starts_with(strtolower($published['type']), 'text/markdown'), 'Published stand detail does not return Markdown.');
assert_true(!str_contains(strtolower($published['body']), '<form') && !str_contains($published['body'], 'E-Mail-Adresse wiederholen'), 'Stand Markdown leaked interactive or private form content.');

$unpublishedSlug = Database::connection()->query("SELECT slug FROM stands WHERE status <> 'published' AND slug IS NOT NULL AND slug <> '' ORDER BY id LIMIT 1")->fetchColumn();
assert_true(is_string($unpublishedSlug) && $unpublishedSlug !== '', 'No unpublished stand is available for the access-control regression.');
$unpublished = markdown_http_request('/stand/' . rawurlencode($unpublishedSlug), 'text/markdown');
assert_true($unpublished['status'] === 404 && !str_starts_with(strtolower($unpublished['type']), 'text/markdown'), 'Unpublished stand became available through Markdown negotiation.');

$protected = markdown_http_request('/admin/login', 'text/markdown');
assert_true($protected['status'] === 200 && str_starts_with(strtolower($protected['type']), 'text/html'), 'Protected login route negotiated Markdown.');

echo "Markdown HTTP checks passed\n";
