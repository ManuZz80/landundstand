<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;

final class EmailTemplate
{
    public static function render(string $subject, string $heading, array $paragraphs, ?string $actionLabel = null, ?string $actionUrl = null, ?string $logoUrl = null, array $options = []): array
    {
        $brand = Config::branding();
        $baseUrl = rtrim(Config::publicUrl(), '/');
        $configuredLogo = (string) ($brand['email_logo'] ?? 'https://www.landundstand.de/assets/brand/favicon-192.png');
        $logoUrl = self::isHttpsUrl((string) $logoUrl) ? (string) $logoUrl : $configuredLogo;
        $isAdmin = ($options['variant'] ?? '') === 'admin';
        $accent = $isAdmin ? '#2563EB' : '#FBC02D';
        $buttonColor = $isAdmin ? '#1D4ED8' : '#2E7D32';
        $eyebrow = $isAdmin ? 'ADMIN-BENACHRICHTIGUNG' : 'Gutes vom Wegesrand';
        $safeSubject = self::escape($subject);
        $safeHeading = self::escape($heading);
        $rating = filter_var($options['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $ratingHtml = '';
        $plainParts = [];
        if ($rating !== false) {
            $filledStars = str_repeat('★', (int) $rating);
            $emptyStars = str_repeat('☆', 5 - (int) $rating);
            $ratingHtml = '<p role="img" aria-label="' . (int) $rating . ' von 5 Sternen" style="margin:-10px 0 24px;color:#D69A00;font-family:Arial,Helvetica,sans-serif;font-size:30px;line-height:36px;letter-spacing:3px">' . $filledStars . '<span style="color:#AAB2BD">' . $emptyStars . '</span></p>';
            $plainParts[] = 'Bewertung: ' . $filledStars . $emptyStars . ' (' . (int) $rating . ' von 5 Sternen)';
        }
        $paragraphHtml = '';
        foreach ($paragraphs as $paragraph) {
            $text = trim((string) $paragraph);
            if ($text === '') continue;
            $plainParts[] = $text;
            if (str_starts_with($text, 'Dies ist ausschließlich eine Layout-Vorschau')) {
                $paragraphHtml .= '<div style="margin:24px 0 0;padding:12px 14px;background:#F8F5EB;border-left:4px solid #D96F4A;color:#526159;font-size:13px;line-height:1.6">' . nl2br(self::escape($text)) . '</div>';
                continue;
            }
            $paragraphHtml .= '<p style="margin:0 0 18px;color:#25352d;font-family:Arial,Helvetica,sans-serif;font-size:17px;line-height:1.7">' . nl2br(self::escape($text)) . '</p>';
        }
        $reviewComment = trim((string) ($options['review_comment'] ?? ''));
        $reviewLabel = trim((string) ($options['review_label'] ?? 'Das hat der Besucher geschrieben:'));
        $reviewHtml = '';
        if ($reviewComment !== '') {
            $reviewLabel = $reviewLabel !== '' ? $reviewLabel : 'Das hat der Besucher geschrieben:';
            $reviewHtml = '<h2 style="margin:26px 0 18px;color:#173B2D;font-family:Georgia,Times New Roman,serif;font-size:21px;line-height:28px">' . self::escape($reviewLabel) . '</h2>'
                . '<table role="presentation" width="520" align="center" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:520px;margin:0 auto 18px;border-collapse:collapse"><tr><td align="center" bgcolor="#F8F5EB" style="padding:14px 16px;background:#F8F5EB;color:#25352d;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.7;text-align:center">' . nl2br(self::escape($reviewComment)) . '</td></tr></table>';
            $plainParts[] = $reviewLabel . "\n" . $reviewComment;
        }
        $cleanActionLabel = trim((string) $actionLabel);
        $cleanActionUrl = trim((string) $actionUrl);
        $hasAction = $cleanActionLabel !== '' && self::isWebUrl($cleanActionUrl);
        $buttonHtml = $hasAction ? self::button($cleanActionLabel, $cleanActionUrl, $buttonColor) : '';
        $fallbackHtml = '';
        if ($hasAction) {
            $safeActionUrl = self::escape($cleanActionUrl);
            $fallbackHtml = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td style="padding:0 0 8px;color:#526159;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px">Falls der Button nicht funktioniert, kopiere diesen Link in deinen Browser:</td></tr><tr><td style="padding:11px 13px;background:#F8F5EB;border:1px solid #d7e0d8;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:20px;word-break:break-all;overflow-wrap:anywhere"><a href="' . $safeActionUrl . '" style="color:' . $buttonColor . ';text-decoration:underline;word-break:break-all;overflow-wrap:anywhere">' . $safeActionUrl . '</a></td></tr></table>';
            $plainParts[] = $cleanActionLabel . ': ' . $cleanActionUrl;
        }
        $shareHtml = '';
        $shareUrl = trim((string) ($options['share_url'] ?? ''));
        if (self::isWebUrl($shareUrl)) {
            $shareText = trim((string) ($options['share_text'] ?? 'Entdecke diesen Verkaufsstand auf Land & Stand.'));
            $whatsAppUrl = 'https://wa.me/?text=' . rawurlencode($shareText . ' ' . $shareUrl);
            $facebookUrl = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($shareUrl);
            $emailUrl = 'mailto:?subject=' . rawurlencode('Mein Verkaufsstand auf Land & Stand') . '&body=' . rawurlencode($shareText . "\n\n" . $shareUrl);
            $shareHtml = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;margin-top:30px"><tr><td style="padding:24px 0 0;border-top:1px solid #d7e0d8"><h2 style="margin:0 0 12px;color:#173B2D;font-family:Georgia,Times New Roman,serif;font-size:24px;line-height:31px">Erzähl anderen von deinem Verkaufsstand!</h2><p style="margin:0 0 18px;color:#25352d;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:26px">Teile deinen Eintrag ganz einfach mit Freunden, Nachbarn und Kunden.</p>'
                . self::button('💬 WhatsApp', $whatsAppUrl, '#2E7D32', 520, 46, 14)
                . self::button('f  Facebook', $facebookUrl, '#2E7D32', 520, 46, 14)
                . self::button('✉  E-Mail', $emailUrl, '#2E7D32', 520, 46, 14)
                . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td style="padding:15px 16px;background:#F8F5EB;border-left:4px solid #7CB342;color:#25352d;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px"><strong>Instagram:</strong> Kopiere den Standlink und füge ihn in deine Story oder dein Profil ein:<br><span style="color:#2E7D32;word-break:break-all;overflow-wrap:anywhere">' . self::escape($shareUrl) . '</span></td></tr></table></td></tr></table>';
            $plainParts[] = "Erzähl anderen von deinem Verkaufsstand!\nWhatsApp: {$whatsAppUrl}\nFacebook: {$facebookUrl}\nE-Mail: {$emailUrl}\nInstagram: Kopiere den Standlink für deine Story oder dein Profil: {$shareUrl}";
        }
        $safeBaseUrl = self::escape($baseUrl);
        $safeEmail = self::escape($brand['contact_email']);
        $html = '<!doctype html><html lang="de" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $safeSubject . '</title><!--[if mso]><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml><![endif]--><style>@media only screen and (max-width:660px){.email-shell{width:100%!important}.email-pad{padding-left:20px!important;padding-right:20px!important}.email-heading{font-size:28px!important;line-height:34px!important}}</style></head><body style="margin:0;padding:0;background:#F8F5EB;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%"><div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">' . $safeSubject . '</div><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#F8F5EB" style="width:100%;background:#F8F5EB;border-collapse:collapse"><tr><td align="center" style="padding:30px 12px"><table role="presentation" width="640" cellspacing="0" cellpadding="0" border="0" class="email-shell" style="width:640px;max-width:640px;background:#ffffff;border:1px solid #d7e0d8;border-collapse:separate"><tr><td height="6" bgcolor="' . $accent . '" style="height:6px;font-size:0;line-height:0;background:' . $accent . '">&nbsp;</td></tr><tr><td class="email-pad" style="padding:22px 30px;border-bottom:1px solid #e1e8e2"><table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr><td width="58" valign="middle" style="width:58px;padding-right:12px"><a href="' . $safeBaseUrl . '"><img src="' . self::escape($logoUrl) . '" width="48" height="48" alt="Land &amp; Stand" style="display:block;width:48px;height:48px;border:0;color:#173B2D;font-family:Arial,Helvetica,sans-serif;font-size:10px;line-height:12px"></a></td><td valign="middle"><a href="' . $safeBaseUrl . '" style="color:#173B2D;text-decoration:none"><span style="color:#173B2D;font-family:Georgia,Times New Roman,serif;font-size:26px;line-height:29px;font-weight:bold">Land &amp; Stand</span><br><span style="color:#2E7D32;font-family:Arial,Helvetica,sans-serif;font-size:10px;line-height:16px;font-weight:bold;letter-spacing:1.7px;text-transform:uppercase">Gutes vom Wegesrand</span></a></td></tr></table></td></tr><tr><td class="email-pad" style="padding:36px 30px 32px"><p style="margin:0 0 9px;color:' . ($isAdmin ? '#1D4ED8' : '#2E7D32') . ';font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:18px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase">' . $eyebrow . '</p><h1 class="email-heading" style="margin:0 0 26px;color:#173B2D;font-family:Georgia,Times New Roman,serif;font-size:32px;line-height:39px;font-weight:bold">' . $safeHeading . '</h1>' . $ratingHtml . $paragraphHtml . $reviewHtml . $buttonHtml . $fallbackHtml . $shareHtml . '</td></tr><tr><td class="email-pad" bgcolor="#173B2D" style="padding:27px 30px 29px;background:#173B2D;color:#dfe9e3;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:25px"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td style="padding:0 0 7px;color:#ffffff;font-family:Georgia,Times New Roman,serif;font-size:18px;line-height:24px;font-weight:bold">Land &amp; Stand</td></tr><tr><td style="padding:0 0 12px;color:#c8d8cf;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:22px">Gutes vom Wegesrand</td></tr><tr><td style="padding:0 0 7px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:22px"><a href="' . $safeBaseUrl . '" style="color:#ffffff;text-decoration:underline">www.landundstand.de</a></td></tr><tr><td style="padding:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:22px"><a href="mailto:' . $safeEmail . '" style="color:#ffffff;text-decoration:underline">' . $safeEmail . '</a></td></tr><tr><td style="color:#afc2b7;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:22px">© ' . date('Y') . ' ' . self::escape($brand['copyright']) . '</td></tr></table></td></tr></table></td></tr></table></body></html>';
        $text = $heading . "\n\n" . implode("\n\n", $plainParts) . "\n\nLand & Stand – Gutes vom Wegesrand\nlandundstand.de\n" . $brand['contact_email'];
        return ['html' => $html, 'text' => $text];
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function button(string $label, string $url, string $color, int $width = 520, int $height = 54, int $fontSize = 17): string
    {
        $safeLabel = self::escape($label);
        $safeUrl = self::escape($url);
        $radius = max(6, (int) round($height * 0.17));
        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;margin:22px 0"><tr><td align="center">'
            . '<!--[if mso]><v:roundrect href="' . $safeUrl . '" style="height:' . $height . 'px;v-text-anchor:middle;width:' . $width . 'px" arcsize="16%" stroke="f" fillcolor="' . $color . '"><w:anchorlock xmlns:w="urn:schemas-microsoft-com:office:word"/><center style="color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:' . $fontSize . 'px;font-weight:bold">' . $safeLabel . '</center></v:roundrect><![endif]-->'
            . '<!--[if !mso]><!--><a href="' . $safeUrl . '" style="display:block;width:100%;max-width:' . $width . 'px;height:' . $height . 'px;line-height:' . $height . 'px;background:' . $color . ';border-radius:' . $radius . 'px;color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:' . $fontSize . 'px;font-weight:bold;text-align:center;text-decoration:none;box-sizing:border-box">' . $safeLabel . '</a><!--<![endif]-->'
            . '</td></tr></table>';
    }

    private static function isWebUrl(string $value): bool
    {
        if (!filter_var($value, FILTER_VALIDATE_URL)) return false;
        return in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    private static function isHttpsUrl(string $value): bool
    {
        return self::isWebUrl($value) && strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https';
    }
}
