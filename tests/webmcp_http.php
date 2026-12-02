<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function webmcp_request(string $path, string $accept = 'text/html', bool $head = false): array
{
    $handle = curl_init('http://127.0.0.1' . $path);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_NOBODY => $head,
        CURLOPT_HTTPHEADER => ['Accept: ' . $accept],
    ]);
    $body = curl_exec($handle);
    if (!is_string($body)) {
        throw new RuntimeException('HTTP request failed for ' . $path);
    }

    return [
        'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
        'type' => (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE),
        'body' => $body,
    ];
}

$homepage = webmcp_request('/');
assert_true($homepage['status'] === 200, 'Homepage request failed.');
assert_true(substr_count($homepage['body'], '/assets/js/webmcp.js?v=1') === 1, 'Homepage must load WebMCP exactly once.');

$markdown = webmcp_request('/', 'text/markdown');
assert_true($markdown['status'] === 200, 'Markdown homepage request failed.');
assert_true(!str_contains($markdown['body'], 'webmcp.js'), 'Markdown responses must not contain browser scripts.');

$script = webmcp_request('/assets/js/webmcp.js?v=1', 'application/javascript');
assert_true($script['status'] === 200, 'WebMCP script GET failed.');
assert_true(str_contains(strtolower($script['type']), 'javascript'), 'WebMCP script media type is invalid.');
assert_true(str_contains($script['body'], 'navigator.modelContext'), 'Navigator WebMCP API detection is missing.');
assert_true(str_contains($script['body'], 'document.modelContext'), 'Current document WebMCP API fallback is missing.');
assert_true(substr_count($script['body'], 'registerTool(') === 1, 'WebMCP registration must use the central registration loop.');
assert_true(str_contains($script['body'], 'new AbortController()'), 'WebMCP registration cleanup is missing.');

$scriptHead = webmcp_request('/assets/js/webmcp.js?v=1', 'application/javascript', true);
assert_true($scriptHead['status'] === 200 && $scriptHead['body'] === '', 'WebMCP script HEAD failed.');

echo "WebMCP HTTP checks passed\n";
