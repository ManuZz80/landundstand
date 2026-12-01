<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class MobileRouteService
{
    public const WEEKDAYS = [
        1 => 'Montag',
        2 => 'Dienstag',
        3 => 'Mittwoch',
        4 => 'Donnerstag',
        5 => 'Freitag',
        6 => 'Samstag',
        7 => 'Sonntag',
    ];

    public const RECURRENCES = [
        'weekly' => 'Jede Woche',
        'even_weeks' => 'Nur in geraden Kalenderwochen',
        'odd_weeks' => 'Nur in ungeraden Kalenderwochen',
    ];

    public function validate(mixed $input, bool $required, string $saleType = 'mobile'): array
    {
        $rows = is_array($input) ? array_slice(array_values($input), 0, 12) : [];
        $stops = [];
        $errors = [];
        foreach ($rows as $index => $row) {
            if (!is_array($row)) continue;
            $stop = [
                'stop_name' => trim((string) ($row['stop_name'] ?? '')),
                'weekday' => (int) ($row['weekday'] ?? 0),
                'recurrence' => array_key_exists((string) ($row['recurrence'] ?? ''), self::RECURRENCES) ? (string) $row['recurrence'] : 'weekly',
                'arrival_time' => trim((string) ($row['arrival_time'] ?? '')),
                'departure_time' => trim((string) ($row['departure_time'] ?? '')),
                'postal_code' => trim((string) ($row['postal_code'] ?? '')),
                'locality' => trim((string) ($row['locality'] ?? '')),
                'latitude' => filter_var($row['latitude'] ?? null, FILTER_VALIDATE_FLOAT),
                'longitude' => filter_var($row['longitude'] ?? null, FILTER_VALIDATE_FLOAT),
                'notes' => trim((string) ($row['notes'] ?? '')),
                'sort_order' => count($stops),
            ];
            $hasInput = $stop['stop_name'] !== '' || $stop['weekday'] !== 0 || $stop['arrival_time'] !== '' || $stop['departure_time'] !== '' || $stop['postal_code'] !== '' || $stop['locality'] !== '' || $stop['latitude'] !== false || $stop['longitude'] !== false || $stop['notes'] !== '';
            if (!$hasInput) continue;
            $label = ($saleType === 'market' ? 'Marktstandort ' : 'Halt ') . ($index + 1);
            if (mb_strlen($stop['stop_name']) < 2 || mb_strlen($stop['stop_name']) > 120) $errors[] = $label . ': Bitte einen eindeutigen Namen für den Haltepunkt eingeben.';
            if (!isset(self::WEEKDAYS[$stop['weekday']])) $errors[] = $label . ': Bitte einen Wochentag auswählen.';
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $stop['arrival_time']) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $stop['departure_time']) || $stop['departure_time'] <= $stop['arrival_time']) $errors[] = $label . ': Bitte ein gültiges Zeitfenster mit späterer Abfahrt angeben.';
            if (!preg_match('/^\d{5}$/', $stop['postal_code']) || $stop['locality'] === '' || mb_strlen($stop['locality']) > 160) $errors[] = $label . ': Bitte Postleitzahl und Ort vollständig angeben.';
            if ($stop['latitude'] === false || $stop['longitude'] === false || !LocationService::inBrandenburgBounds((float) $stop['latitude'], (float) $stop['longitude'])) $errors[] = $label . ': Bitte den Verkaufsort auf der Karte setzen.';
            if (mb_strlen($stop['notes']) > 300) $errors[] = $label . ': Der Hinweis ist zu lang.';
            $stop['latitude'] = (float) $stop['latitude'];
            $stop['longitude'] = (float) $stop['longitude'];
            $stops[] = $stop;
        }
        if ($required && $stops === []) {
            $errors[] = $saleType === 'market'
                ? 'Für einen Markthändler ist mindestens ein vollständiger Marktstandort erforderlich.'
                : 'Für einen Verkaufswagen ist mindestens ein vollständiger Halt erforderlich.';
        }
        return ['stops' => $stops, 'errors' => $errors];
    }

    public function insert(int $standId, array $stops): void
    {
        if ($stops === []) return;
        $stmt = Database::connection()->prepare('INSERT INTO mobile_route_stops (stand_id, stop_name, weekday, recurrence, arrival_time, departure_time, postal_code, locality, latitude, longitude, notes, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($stops as $stop) {
            $stmt->execute([$standId, $stop['stop_name'], $stop['weekday'], $stop['recurrence'], $stop['arrival_time'], $stop['departure_time'], $stop['postal_code'], $stop['locality'], $stop['latitude'], $stop['longitude'], $stop['notes'] ?: null, $stop['sort_order']]);
        }
    }

    public function forStand(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT route_stop.id, route_stop.stop_name, route_stop.weekday, route_stop.recurrence, route_stop.arrival_time, route_stop.departure_time, route_stop.postal_code, route_stop.locality, route_stop.latitude, route_stop.longitude, route_stop.notes, route_stop.sort_order, EXISTS (SELECT 1 FROM mobile_route_exceptions exception_entry WHERE exception_entry.route_stop_id = route_stop.id AND exception_entry.exception_date = CURRENT_DATE AND exception_entry.status = 'cancelled') AS cancelled_today FROM mobile_route_stops route_stop WHERE route_stop.stand_id = ? AND route_stop.is_active = 1 ORDER BY route_stop.sort_order, route_stop.weekday, route_stop.arrival_time, route_stop.id");
        $stmt->execute([$standId]);
        return array_map(static function (array $stop): array {
            $stop['weekday_label'] = self::WEEKDAYS[(int) $stop['weekday']] ?? '';
            $stop['recurrence_label'] = self::RECURRENCES[(string) $stop['recurrence']] ?? self::RECURRENCES['weekly'];
            $stop['cancelled_today'] = (bool) $stop['cancelled_today'];
            $stop['latitude'] = (float) $stop['latitude'];
            $stop['longitude'] = (float) $stop['longitude'];
            $stop['arrival_time'] = substr((string) $stop['arrival_time'], 0, 5);
            $stop['departure_time'] = substr((string) $stop['departure_time'], 0, 5);
            return $stop;
        }, $stmt->fetchAll());
    }

    public function upcomingExceptions(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT exception_entry.id, exception_entry.route_stop_id, exception_entry.exception_date, exception_entry.note, route_stop.stop_name FROM mobile_route_exceptions exception_entry JOIN mobile_route_stops route_stop ON route_stop.id = exception_entry.route_stop_id WHERE route_stop.stand_id = ? AND exception_entry.status = 'cancelled' AND exception_entry.exception_date >= CURRENT_DATE ORDER BY exception_entry.exception_date, route_stop.sort_order LIMIT 50");
        $stmt->execute([$standId]);
        return $stmt->fetchAll();
    }

    public function cancelDate(int $standId, int $routeStopId, string $date, string $note): void
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $today = new \DateTimeImmutable('today');
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $parsed < $today || $parsed > $today->modify('+18 months')) {
            throw new \DomainException('Bitte ein gültiges zukünftiges Datum innerhalb der nächsten 18 Monate auswählen.');
        }
        if (mb_strlen($note) > 300) throw new \DomainException('Der Hinweis darf höchstens 300 Zeichen lang sein.');
        $pdo = Database::connection();
        $find = $pdo->prepare('SELECT weekday, recurrence FROM mobile_route_stops WHERE id = ? AND stand_id = ? AND is_active = 1 LIMIT 1');
        $find->execute([$routeStopId, $standId]);
        $routeStop = $find->fetch();
        if (!$routeStop) throw new \DomainException('Der ausgewählte Verkaufsort wurde nicht gefunden.');
        $calendarWeek = (int) $parsed->format('W');
        if ((int) $parsed->format('N') !== (int) $routeStop['weekday']
            || ($routeStop['recurrence'] === 'even_weeks' && $calendarWeek % 2 !== 0)
            || ($routeStop['recurrence'] === 'odd_weeks' && $calendarWeek % 2 !== 1)) {
            throw new \DomainException('Das Datum passt nicht zum regelmäßigen Wochentag und Kalenderwochenrhythmus dieses Verkaufsorts.');
        }
        $stmt = $pdo->prepare("INSERT INTO mobile_route_exceptions (route_stop_id, exception_date, status, note) VALUES (?, ?, 'cancelled', ?) ON DUPLICATE KEY UPDATE status = 'cancelled', note = VALUES(note)");
        $stmt->execute([$routeStopId, $date, $note !== '' ? $note : null]);
    }

    public function removeException(int $standId, int $exceptionId): void
    {
        $stmt = Database::connection()->prepare('DELETE exception_entry FROM mobile_route_exceptions exception_entry JOIN mobile_route_stops route_stop ON route_stop.id = exception_entry.route_stop_id WHERE exception_entry.id = ? AND route_stop.stand_id = ?');
        $stmt->execute([$exceptionId, $standId]);
    }
}
