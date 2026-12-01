<?php
declare(strict_types=1);
namespace App\Services;

final class StandOperation
{
    public const LABELS = ['regular'=>'Regulärer Betrieb', 'holiday'=>'Urlaub', 'season'=>'Saisonpause', 'closed'=>'Vorübergehend geschlossen'];

    public static function fields(array $input): array
    {
        $kind = $input['closure_kind'] ?? '';
        if (!is_string($kind) || !isset(self::LABELS[$kind])) throw new \DomainException('Bitte wähle einen gültigen Standstatus.');
        if ($kind === 'regular') return [$kind, null, null, 0, null];
        $dates = [];
        foreach (['closure_start','closure_end'] as $key) {
            $value = $input[$key] ?? '';
            if ($value === '') { $dates[] = null; continue; }
            if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || (int)$m[1]<1000) throw new \DomainException('Bitte überprüfe die Datumsangaben.');
            $dates[] = $value;
        }
        [$start,$end] = $dates;
        $binding = ($input['closure_binding'] ?? '') === '1';
        if (($binding && !$end) || ($start && $end && $end < $start)) throw new \DomainException('Für ein verbindliches Ende ist ein gültiges Datum ab Beginn nötig.');
        $note = $input['closure_note'] ?? '';
        if (!is_string($note) || mb_strlen($note)>180) throw new \DomainException('Der Besucherhinweis darf höchstens 180 Zeichen enthalten.');
        return [$kind,$start,$end,(int)$binding,trim($note) ?: null];
    }

    public static function describe(array $row, string $today): array
    {
        $kind = $row['closure_kind'] ?? 'regular';
        $active = $kind !== 'regular' && (empty($row['closure_start']) || $row['closure_start'] <= $today);
        if ($active && !empty($row['closure_binding']) && $row['closure_end'] < $today) $active = false;
        $label = self::LABELS[$active ? $kind : 'regular'];
        if ($active && !empty($row['closure_end'])) $label .= (!empty($row['closure_binding']) ? ' bis einschließlich ' : ' · voraussichtlich zurück am ') . date('d.m.Y', strtotime($row['closure_end']));
        if ($active && !empty($row['closure_note'])) $label .= ' · ' . $row['closure_note'];
        return ['closed'=>$active, 'operation_label'=>$label];
    }
}
