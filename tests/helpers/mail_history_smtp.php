<?php
declare(strict_types=1);
// Local, bounded SMTP fixture. Stores counts only, never message contents.
$server = stream_socket_server('tcp://127.0.0.1:1026', $number, $message);
if (!$server) exit(2);
$path = $argv[1];
$count = 0;
file_put_contents($path, '0');
$deadline = time() + 240;
while (time() < $deadline) {
    $client = @stream_socket_accept($server, 1);
    if (!$client) continue;
    stream_set_timeout($client, 5);
    fwrite($client, "220 local fixture\r\n");
    $data = false; $reject = false; $close = false; $sesHeader = false;
    while (($line = fgets($client)) !== false) {
        if ($data) {
            if (str_starts_with($line, 'X-SES-CONFIGURATION-SET: landundstand-production')) $sesHeader = true;
            if (str_starts_with($line, 'From: Land & Stand <noreply@landundstand.de>')) file_put_contents($path . '.from-default', '1');
            if (str_starts_with($line, 'From: Land & Stand <relay@example.invalid>')) file_put_contents($path . '.from-relay', '1');
            if (str_starts_with($line, 'Reply-To: <kontakt@landundstand.de>')) file_put_contents($path . '.reply-default', '1');
            if (str_starts_with($line, 'Reply-To: <visitor@example.invalid>')) file_put_contents($path . '.reply-custom', '1');
            if (rtrim($line, "\r\n") !== '.') continue;
            $data = false;
            if ($reject && !is_file($path . '.accept-rejected')) fwrite($client, "451 fixture rejection\r\n");
            else { file_put_contents($path, (string) ++$count); if ($sesHeader) file_put_contents($path . '.ses', '1'); fwrite($client, "250 accepted\r\n"); }
            if ($close) break;
        } elseif (str_starts_with($line, 'EHLO')) fwrite($client, "250 local\r\n");
        elseif (str_starts_with($line, 'RCPT')) { $reject = str_contains($line, 'reject@'); $close = str_contains($line, 'close@'); fwrite($client, "250 recipient\r\n"); }
        elseif (str_starts_with($line, 'DATA')) { $data = true; fwrite($client, "354 data\r\n"); }
        elseif (str_starts_with($line, 'QUIT')) { fwrite($client, "221 bye\r\n"); break; }
        else fwrite($client, "250 ok\r\n");
    }
    fclose($client);
}
fclose($server);
