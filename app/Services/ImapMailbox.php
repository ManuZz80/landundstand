<?php

declare(strict_types=1);

namespace App\Services;

final class ImapMailbox
{
    private $socket = null;
    private int $counter = 0;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $encryption,
        private readonly string $username,
        private readonly string $password,
    ) {
    }

    public function connect(): void
    {
        if (!preg_match('/^[a-z0-9.-]+$/i', $this->host) || !in_array($this->encryption, ['ssl', 'tls', 'none'], true)) throw new \InvalidArgumentException('Ungültige IMAP-Konfiguration.');
        $target = $this->encryption === 'ssl' ? 'ssl://' . $this->host : $this->host;
        $this->socket = @stream_socket_client($target . ':' . $this->port, $errorNumber, $errorMessage, 15, STREAM_CLIENT_CONNECT);
        if (!is_resource($this->socket)) throw new \RuntimeException('IMAP-Verbindung fehlgeschlagen.');
        stream_set_timeout($this->socket, 15);
        $greeting = $this->readLine();
        if (!str_starts_with($greeting, '* OK')) throw new \RuntimeException('IMAP-Server hat die Verbindung abgelehnt.');
        if ($this->encryption === 'tls') {
            $this->command('STARTTLS');
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new \RuntimeException('IMAP-TLS konnte nicht aktiviert werden.');
        }
        $this->command('LOGIN ' . $this->quote($this->username) . ' ' . $this->quote($this->password));
        $this->command('SELECT INBOX');
    }

    public function unreadUids(): array
    {
        $lines = $this->command('UID SEARCH UNSEEN');
        foreach ($lines as $line) {
            if (!str_starts_with($line, '* SEARCH')) continue;
            $ids = preg_split('/\s+/', trim(substr($line, 8))) ?: [];
            return array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        }
        return [];
    }

    public function fetch(int $uid): string
    {
        $tag = $this->nextTag();
        $this->write($tag . ' UID FETCH ' . $uid . ' (BODY.PEEK[])');
        $raw = '';
        $found = false;
        while (true) {
            $line = $this->readLine();
            if (preg_match('/\{(\d+)\}$/', rtrim($line), $matches)) {
                $raw .= $this->readBytes((int) $matches[1]);
                $found = true;
                continue;
            }
            if (str_starts_with($line, $tag . ' ')) {
                if (!str_contains($line, ' OK')) throw new \RuntimeException('IMAP-Nachricht konnte nicht gelesen werden.');
                break;
            }
        }
        if (!$found) throw new \RuntimeException('IMAP-Nachricht enthält keinen lesbaren Inhalt.');
        return $raw;
    }

    public function markSeen(int $uid): void
    {
        $this->command('UID STORE ' . $uid . ' +FLAGS.SILENT (\\Seen)');
    }

    public function close(): void
    {
        if (!is_resource($this->socket)) return;
        try {
            $this->command('LOGOUT');
        } catch (\Throwable) {
        }
        fclose($this->socket);
        $this->socket = null;
    }

    private function command(string $command): array
    {
        $tag = $this->nextTag();
        $this->write($tag . ' ' . $command);
        $lines = [];
        while (true) {
            $line = $this->readLine();
            if (str_starts_with($line, $tag . ' ')) {
                if (!str_contains($line, ' OK')) throw new \RuntimeException('IMAP-Befehl wurde abgelehnt.');
                return $lines;
            }
            $lines[] = $line;
        }
    }

    private function nextTag(): string
    {
        return 'A' . str_pad((string) ++$this->counter, 4, '0', STR_PAD_LEFT);
    }

    private function quote(string $value): string
    {
        if (str_contains($value, "\r") || str_contains($value, "\n")) throw new \InvalidArgumentException('Ungültige IMAP-Anmeldung.');
        return '"' . addcslashes($value, "\\\"") . '"';
    }

    private function write(string $line): void
    {
        if (!is_resource($this->socket) || fwrite($this->socket, $line . "\r\n") === false) throw new \RuntimeException('IMAP-Verbindung wurde unterbrochen.');
    }

    private function readLine(): string
    {
        if (!is_resource($this->socket)) throw new \RuntimeException('IMAP-Verbindung ist nicht geöffnet.');
        $line = fgets($this->socket, 8192);
        if ($line === false) throw new \RuntimeException('IMAP-Antwort fehlt.');
        return rtrim($line, "\r\n");
    }

    private function readBytes(int $length): string
    {
        $result = '';
        while (strlen($result) < $length) {
            $chunk = fread($this->socket, $length - strlen($result));
            if ($chunk === false || $chunk === '') throw new \RuntimeException('IMAP-Nachricht wurde unvollständig übertragen.');
            $result .= $chunk;
        }
        return $result;
    }
}
