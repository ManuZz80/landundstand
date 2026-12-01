<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function agent_skills_request(string $path, bool $head = false): array
{
    $handle = curl_init('http://127.0.0.1' . $path);
    $headers = [];
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_NOBODY => $head,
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
    if (!is_string($body)) {
        throw new RuntimeException('HTTP request failed for ' . $path);
    }

    return [
        'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
        'type' => (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE),
        'headers' => $headers,
        'body' => $body,
    ];
}

$indexPath = dirname(__DIR__) . '/public/.well-known/agent-skills/index.json';
$skillPath = dirname(__DIR__) . '/public/.well-known/agent-skills/find-roadside-stands/SKILL.md';
$index = json_decode((string) file_get_contents($indexPath), true, 512, JSON_THROW_ON_ERROR);
$skill = (string) file_get_contents($skillPath);

assert_true(($index['$schema'] ?? null) === 'https://schemas.agentskills.io/discovery/0.2.0/schema.json', 'Agent Skills schema is invalid.');
assert_true(count($index['skills'] ?? []) === 1, 'Agent Skills index must publish exactly the implemented skill.');

$entry = $index['skills'][0];
assert_true(($entry['name'] ?? null) === 'find-roadside-stands', 'Agent Skill name is invalid.');
assert_true(($entry['type'] ?? null) === 'skill-md', 'Agent Skill distribution type is invalid.');
assert_true(($entry['url'] ?? null) === '/.well-known/agent-skills/find-roadside-stands/SKILL.md', 'Agent Skill URL is invalid.');
assert_true(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $entry['name']) === 1, 'Agent Skill name violates the naming rules.');
assert_true(($entry['digest'] ?? null) === 'sha256:' . hash('sha256', $skill), 'Agent Skill digest does not match SKILL.md.');

preg_match('/\A---\Rname: ([^\r\n]+)\Rdescription: ([^\r\n]+)\R---\R/', $skill, $frontmatter);
assert_true(($frontmatter[1] ?? null) === $entry['name'], 'SKILL.md name does not match the index.');
assert_true(($frontmatter[2] ?? null) === $entry['description'], 'SKILL.md description does not match the index.');
assert_true(str_contains($skill, 'https://www.landundstand.de/api/stands'), 'The public stand-search endpoint is missing.');
assert_true(str_contains($skill, 'ausschließlich lesend'), 'The read-only boundary is missing.');
foreach (['/admin', '/operator', 'password', 'token'] as $forbidden) {
    assert_true(!str_contains(strtolower($skill), $forbidden), 'The skill exposes a protected or credential-related surface.');
}

$indexGet = agent_skills_request('/.well-known/agent-skills/index.json');
assert_true($indexGet['status'] === 200, 'Agent Skills index GET failed.');
assert_true(str_starts_with(strtolower($indexGet['type']), 'application/json'), 'Agent Skills index media type is invalid.');
assert_true(in_array('*', $indexGet['headers']['access-control-allow-origin'] ?? [], true), 'Agent Skills index CORS header is missing.');

$indexHead = agent_skills_request('/.well-known/agent-skills/index.json', true);
assert_true($indexHead['status'] === 200 && $indexHead['body'] === '', 'Agent Skills index HEAD failed.');

$skillGet = agent_skills_request('/.well-known/agent-skills/find-roadside-stands/SKILL.md');
assert_true($skillGet['status'] === 200, 'SKILL.md GET failed.');
assert_true(str_starts_with(strtolower($skillGet['type']), 'text/markdown'), 'SKILL.md media type is invalid.');
assert_true('sha256:' . hash('sha256', $skillGet['body']) === $entry['digest'], 'Served SKILL.md digest does not match the index.');

$skillHead = agent_skills_request('/.well-known/agent-skills/find-roadside-stands/SKILL.md', true);
assert_true($skillHead['status'] === 200 && $skillHead['body'] === '', 'SKILL.md HEAD failed.');

$missing = agent_skills_request('/.well-known/agent-skills/does-not-exist/SKILL.md');
assert_true($missing['status'] === 404, 'Unknown Agent Skills must return 404.');

echo "Agent Skills checks passed\n";
