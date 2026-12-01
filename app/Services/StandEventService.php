<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class StandEventService
{
    public const MAX_UPCOMING = 5;

    public function upcomingForStand(int $standId): array
    {
        $stmt = Database::connection()->prepare("SELECT id, title, event_date, start_time, end_time, description FROM stand_events WHERE stand_id = ? AND status = 'active' AND event_date >= CURDATE() ORDER BY event_date, COALESCE(start_time, '23:59:59'), id LIMIT " . self::MAX_UPCOMING);
        $stmt->execute([$standId]);
        return $stmt->fetchAll();
    }

    public function create(int $standId, string $saleType, array $input): void
    {
        if ($saleType !== 'farm_shop') throw new \DomainException('Veranstaltungen können nur für einen Hofladen eingetragen werden.');
        $title = trim((string) ($input['title'] ?? ''));
        $eventDate = trim((string) ($input['event_date'] ?? ''));
        $startTime = $this->time((string) ($input['start_time'] ?? ''));
        $endTime = $this->time((string) ($input['end_time'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        if (mb_strlen($title) < 3 || mb_strlen($title) > 160) throw new \DomainException('Der Veranstaltungstitel muss 3 bis 160 Zeichen lang sein.');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $eventDate);
        if (!$date || $date->format('Y-m-d') !== $eventDate || $eventDate < date('Y-m-d')) throw new \DomainException('Bitte ein heutiges oder zukünftiges Veranstaltungsdatum wählen.');
        if ($startTime === null && $endTime !== null) throw new \DomainException('Bitte zur Endzeit auch eine Startzeit angeben.');
        if ($startTime !== null && $endTime !== null && $endTime <= $startTime) throw new \DomainException('Die Endzeit muss nach der Startzeit liegen.');
        if (mb_strlen($description) > 500) throw new \DomainException('Die Veranstaltungsbeschreibung ist zu lang.');

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM stands WHERE id = ? FOR UPDATE');
            $lock->execute([$standId]);
            if (!$lock->fetchColumn()) throw new \DomainException('Der Hofladen wurde nicht gefunden.');
            $count = $pdo->prepare("SELECT COUNT(*) FROM stand_events WHERE stand_id = ? AND status = 'active' AND event_date >= CURDATE()");
            $count->execute([$standId]);
            if ((int) $count->fetchColumn() >= self::MAX_UPCOMING) throw new \DomainException('Für einen Hofladen können höchstens fünf kommende Veranstaltungen gespeichert werden.');
            $pdo->prepare("INSERT INTO stand_events (stand_id, title, event_date, start_time, end_time, description) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$standId, $title, $eventDate, $startTime, $endTime, $description !== '' ? $description : null]);
            $eventId = (int) $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO audit_log (event_type, actor_type, subject_type, subject_id, metadata_json) VALUES ('stand_event_created', 'operator', 'stand_event', ?, JSON_OBJECT('stand_id', ?))")
                ->execute([$eventId, $standId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function remove(int $standId, string $saleType, int $eventId): void
    {
        if ($saleType !== 'farm_shop') throw new \DomainException('Veranstaltungen können nur für einen Hofladen verwaltet werden.');
        $stmt = Database::connection()->prepare("UPDATE stand_events SET status = 'removed' WHERE id = ? AND stand_id = ? AND status = 'active'");
        $stmt->execute([$eventId, $standId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('Die Veranstaltung wurde nicht gefunden.');
    }

    private function time(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') return null;
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value)) throw new \DomainException('Bitte gültige Uhrzeiten eingeben.');
        return $value . ':00';
    }
}
