<?php
declare(strict_types=1);
namespace App\Services;

final class SocialCampaignTemplates
{
    public const CAMPAIGN = 'stand-entdecken-2026';
    public const CHANNELS = [
        'facebook_personal' => 'Facebook',
        'whatsapp_status' => 'WhatsApp-Direktnachricht',
        'instagram' => 'Instagram',
        'facebook_groups' => 'Facebook-Gruppen und öffentliche Seiten',
    ];

    public static function all(): array
    {
        static $templates;
        return $templates ??= json_decode(file_get_contents(BASE_PATH . '/app/Content/social-campaign.json'), true, 512, JSON_THROW_ON_ERROR)['templates'];
    }

    public static function personalize(array $template, array $stand, string $url): ?string
    {
        if (!$template['active']) return null;
        $text = $template['body'];
        $town = trim((string) ($stand['locality'] ?? ''));
        if (str_contains($text, '[ORT]') && $town === '') return null;
        $custom = ($stand['name_source'] ?? '') === 'custom' ? trim((string) ($stand['custom_name'] ?? '')) : '';
        if ($custom !== '') {
            $text = str_replace('[STAND_REFERENZ]', $custom, $text);
        } else {
            $noun = in_array('eier', $stand['approved_category_slugs'] ?? [], true) ? 'Eierstand' : 'Verkaufsstand';
            $text = preg_replace_callback('/\b([Uu]nser(?:em|en)?) Stand \[STAND_REFERENZ\]/u', static fn (array $m): string => $m[1] . ' ' . $noun, $text);
            $text = str_replace('unseres Standes [STAND_REFERENZ]', 'unseres ' . $noun . 'es', $text);
            $text = preg_replace_callback('/\b(von|bei|nach|mit|für) \[STAND_REFERENZ\]/u', static fn (array $m): string => $m[1] . ($m[1] === 'für' ? ' unseren ' : ' unserem ') . $noun, $text);
            $text = preg_replace('/(kennst du|merk dir|könnt ihr|möchtest du|kann sich|musste man|Wenn du) \[STAND_REFERENZ\]/u', '$1 unseren ' . $noun, $text);
            $text = str_replace('[STAND_REFERENZ] zu finden', 'unseren ' . $noun . ' zu finden', $text);
            $text = str_replace('[STAND_REFERENZ]', 'unser ' . $noun, $text);
            $text = preg_replace_callback('/(^|[.!?]\s+|\n)(unser)\b/u', static fn (array $m): string => $m[1] . 'Unser', $text);
        }
        $text = strtr($text, ['[ORT]' => $town, '[STANDLINK]' => $url]);
        if (preg_match('/\[[A-Z_]+\]/', $text)) return null;
        return $text;
    }

    public static function forStand(array $stand, string $url): array
    {
        $result = array_fill_keys(array_keys(self::CHANNELS), []);
        foreach (self::all() as $template) {
            $body = self::personalize($template, $stand, $url);
            if ($body !== null) $result[$template['channel']][] = ['id' => $template['id'], 'body' => $body];
        }
        return $result;
    }
}
