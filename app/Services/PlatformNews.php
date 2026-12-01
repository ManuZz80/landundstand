<?php
declare(strict_types=1);
namespace App\Services;

final class PlatformNews
{
    public static function append(array $history, array $releases): array
    {
        $used = array_fill_keys(array_column($history, 'id'), true);
        foreach ($releases as $version => $features) {
            // Accept both documented internal markers so an incremental content update
            // remains compatible with installations that skipped an earlier wording change.
            if (is_string($features) && in_array(mb_strtolower(trim($features)), ['intern', 'internal'], true)) continue;
            if (!is_array($features)) throw new \UnexpectedValueException("Ungültiger Funktionslisten-Eintrag für $version.");
            if ($features === []) {
                $last = $history ? $history[array_key_last($history)] : null;
                if (($last['title'] ?? '') === 'Bugfixes') continue;
                $features = ['bugfixes-nach-' . ($last['id'] ?? 'start') => ['Bugfixes', 'Kleinere Fehler in bestehenden Funktionen wurden korrigiert.']];
                $type = 'bugfix';
            } else {
                $type = 'feature';
            }
            foreach ($features as $id => $copy) {
                $itemType = $type;
                if (is_array($copy) && count($copy) === 3 && is_string($copy[2] ?? null)) {
                    $itemType = trim($copy[2]);
                }
                if (!is_string($id) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $id) || isset($used[$id])
                    || !is_array($copy) || !array_is_list($copy) || !in_array(count($copy), [2, 3], true)
                    || !is_string($copy[0]) || trim($copy[0]) === '' || !is_string($copy[1]) || trim($copy[1]) === ''
                    || !in_array($itemType, ['feature', 'bugfix', 'usability'], true)
                    || ($itemType === 'feature' && trim($copy[0]) === 'Bugfixes')) {
                    throw new \UnexpectedValueException("Titel, Text oder Anker der öffentlichen Funktionsliste für $version prüfen.");
                }
                $used[$id] = true;
                $history[] = ['id'=>$id, 'type'=>$itemType, 'title'=>$copy[0], 'body'=>$copy[1]];
            }
        }
        return $history;
    }
}
