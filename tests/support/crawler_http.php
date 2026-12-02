<?php
declare(strict_types=1);

function crawler_http(string $path, bool $head = false, string $userAgent = 'SEO regression browser'): array
{
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) throw new RuntimeException('Expected a local route');
    $handle = curl_init('http://127.0.0.1' . $path);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_NOBODY => $head,
        CURLOPT_USERAGENT => $userAgent,
        CURLOPT_HTTPHEADER => ['Host: www.landundstand.de', 'X-Forwarded-Proto: https'],
    ]);
    $response = curl_exec($handle);
    if (!is_string($response)) throw new RuntimeException('Local HTTP request failed');
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    unset($handle);
    $headers = [];
    foreach (explode("\r\n", substr($response, 0, $headerSize)) as $line) {
        if (!str_contains($line, ':')) continue;
        [$name, $value] = explode(':', $line, 2);
        $headers[strtolower(trim($name))] = trim($value);
    }
    return [$status, $headers, substr($response, $headerSize)];
}

function crawler_xml(string $body): SimpleXMLElement
{
    $xml = simplexml_load_string($body);
    assert_true($xml !== false, 'Response must be well-formed XML');
    $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    return $xml;
}
