<?php
declare(strict_types=1);

// Run only inside a disposable Docker container via tests/osrm-access.sh.
use App\Services\RoadRouter;

require_once __DIR__ . '/../app/Support/Env.php';
require_once __DIR__ . '/../app/Services/RoadRouter.php';

const ID_KEY = 'ROUTING_CF_ACCESS_CLIENT_ID';
const SECRET_KEY = 'ROUTING_CF_ACCESS_CLIENT_SECRET';
const TEST_ID = 'fixture-id';
const TEST_SECRET = 'fixture-value';

if (($argv[1] ?? '') === 'serve') {
    $tls = $argv[2] === 'tls';
    $context = stream_context_create(['ssl' => ['local_cert' => $argv[3] . '/cert', 'local_pk' => $argv[3] . '/key']]);
    $listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $error, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $context);
    file_put_contents($argv[3] . '/' . $argv[2] . '.port', explode(':', stream_socket_get_name($listener, false))[1]);
    while ($client = stream_socket_accept($listener, -1)) {
        stream_set_timeout($client, 4);
        if ($tls && !@stream_socket_enable_crypto($client, true, STREAM_CRYPTO_METHOD_TLS_SERVER)) { fclose($client); continue; }
        $path = explode(' ', trim((string) fgets($client)))[1] ?? '';
        $headers = [];
        while (($line = fgets($client)) !== false && trim($line) !== '') {
            [$k, $v] = explode(':', $line, 2);
            $headers[strtolower($k)] = trim($v);
        }
        file_put_contents($argv[3] . '/' . $argv[2] . '.requests', '.', FILE_APPEND);
        [, $mode, $service] = array_pad(explode('/', $path), 3, '');
        $id = $headers['cf-access-client-id'] ?? null;
        $secret = $headers['cf-access-client-secret'] ?? null;
        $valid = $tls ? ($id === TEST_ID && $secret === TEST_SECRET) : ($id === null && $secret === null);
        if (!$valid || $mode === 'forbidden') {
            $status = 403; $data = ['code' => 'NoRoute', 'message' => TEST_SECRET];
        } elseif ($mode === 'redirect') {
            $status = 302; $data = ['code' => 'Ok'];
        } elseif ($mode === 'no-route') {
            $status = 400; $data = ['code' => 'NoRoute'];
        } else {
            if ($mode === 'slow') sleep(12);
            $status = 200;
            $data = $service === 'route'
                ? ['code' => 'Ok', 'routes' => [['distance' => 120, 'duration' => 30, 'geometry' => ['type' => 'LineString', 'coordinates' => [[13,52],[14,52]]]]]]
                : ['code' => 'Ok', 'distances' => [[0,120],[120,0]], 'durations' => [[0,30],[30,0]], 'sources' => [['distance' => 0],['distance' => 0]]];
        }
        $location = $status === 302 ? "Location: /ok/route/v1/driving/13,52;14,52\r\n" : '';
        @fwrite($client, "HTTP/1.1 $status Fixture\r\n" . $location . "Content-Type: application/json\r\nConnection: close\r\n\r\n" . json_encode($data));
        fclose($client);
    }
    exit;
}

function verify(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException('Failed: ' . $label);
}
function unavailable(callable $request): void {
    try { $request(); } catch (RuntimeException $e) {
        verify($e->getMessage() === 'Routing nicht verfügbar', 'generic service error');
        return;
    }
    throw new LogicException('Expected service error');
}
$router = new RoadRouter();
$points = [[13,52],[14,52]];
$route = fn() => $router->route($points);
$table = fn() => $router->matrix($points);
[$http, $https, $state] = array_slice($argv, 1, 3);
$base = static fn(string $url) => putenv('ROUTING_OSRM_URL=' . $url);
putenv(ID_KEY); putenv(SECRET_KEY);
$base($http . '/ok');
verify($route()['distance'] === 120 && $table()['durations'][0][1] === 30, 'local route and table without credentials');
$localRequests = fn() => strlen(file_get_contents($state . '/http.requests'));
verify($localRequests() === 2, 'both anonymous OSRM requests received');
putenv(SECRET_KEY . '=' . TEST_SECRET);
unavailable($table);
putenv(SECRET_KEY);
putenv(ID_KEY . '=' . TEST_ID);
unavailable($route);
putenv(SECRET_KEY . '=' . TEST_SECRET);
unavailable($table);
verify($localRequests() === 2, 'invalid configuration must not contact the upstream');
$base($https . '/ok');
verify($route()['distance'] === 120 && $table()['distances'][0][1] === 120, 'authenticated route and table');
$bicycle=new RoadRouter(true);
putenv('ROUTING_BICYCLE_OSRM_URL='.$https.'/ok');
unavailable(fn()=>$bicycle->route($points)); // Car token is not forwarded.
putenv('ROUTING_BICYCLE_CF_ACCESS_CLIENT_ID='.TEST_ID);
putenv('ROUTING_BICYCLE_CF_ACCESS_CLIENT_SECRET='.TEST_SECRET);
verify($bicycle->route($points)['distance']===120 && $bicycle->matrix($points)['durations'][0][1]===30,'Both bike services authenticate independently.');
$base(str_replace('localhost', '127.0.0.1', $https) . '/ok');
unavailable($table);
foreach (['redirect', 'forbidden'] as $mode) {
    $base($https . '/' . $mode); unavailable($route); unavailable($table);
}
$base($https . '/no-route');
try { $route(); throw new LogicException('Expected no route'); } catch (DomainException $e) {
    verify(str_contains($e->getMessage(), 'Straßenverbindung'), 'preserve OSRM coverage error');
}
$base('https://127.0.0.1:1/ok'); unavailable($route);
$base($https . '/slow'); unavailable($table);
echo "PASS OSRM access\n";
