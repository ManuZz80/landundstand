<?php

declare(strict_types=1);

use App\Support\Config;
use App\Support\Csrf;
use App\Services\TurnstileService;

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
}

function turnstile_widget(string $action, string $variant = 'default'): string
{
    if (!preg_match('/^[a-z0-9_-]{1,32}$/', $action)) return '';
    if (\App\Support\NativeRequest::$active) {
        return '<div data-turnstile-lazy data-action="' . e($action) . '"></div>';
    }
    if (!TurnstileService::enabled()) return '';
    if ($variant === 'follow') {
        return '<div class="turnstile-field turnstile-field--follow" data-turnstile-lazy data-sitekey="' . e(TurnstileService::siteKey()) . '" data-action="' . e($action) . '"><div class="turnstile-follow-row"><button class="button primary turnstile-start" type="button" data-turnstile-start>Kurz bestätigen</button><div class="turnstile-widget" data-turnstile-container hidden></div><span class="turnstile-cloudflare-logo" data-turnstile-brand aria-hidden="true"><img src="/assets/brand/cloudflare-logo.png" alt="" width="82" height="25"></span></div><p class="turnstile-status muted" data-turnstile-status aria-live="polite">Schutz vor automatisierten Eingaben mit Cloudflare</p><noscript>Bitte aktiviere JavaScript, um die Sicherheitsprüfung abzuschließen.</noscript></div>';
    }
    if ($variant === 'compact') {
        return '<div class="turnstile-field turnstile-field--compact" data-turnstile-lazy data-sitekey="' . e(TurnstileService::siteKey()) . '" data-action="' . e($action) . '"><div class="turnstile-compact-row"><button class="button secondary turnstile-start" type="button" data-turnstile-start>Kurz bestätigen</button><span class="turnstile-cloudflare-logo" data-turnstile-brand aria-hidden="true"><img src="/assets/brand/cloudflare-logo.png" alt="" width="82" height="25"></span><div class="turnstile-widget" data-turnstile-container hidden></div></div><p class="turnstile-status muted" data-turnstile-status aria-live="polite">Schutz vor automatisierten Eingaben mit Cloudflare</p><noscript>Bitte aktiviere JavaScript, um die Sicherheitsprüfung abzuschließen.</noscript></div>';
    }
    return '<div class="turnstile-field" data-turnstile-lazy data-sitekey="' . e(TurnstileService::siteKey()) . '" data-action="' . e($action) . '"><div class="turnstile-challenge-slot"><button class="button primary turnstile-start" type="button" data-turnstile-start><span>Kurz bestätigen</span><span class="turnstile-cloudflare-logo" aria-hidden="true"><img src="/assets/brand/cloudflare-logo.png" alt="" width="82" height="25"></span></button><div class="turnstile-widget" data-turnstile-container hidden></div></div><p class="turnstile-status muted" data-turnstile-status aria-live="polite">Schutz vor automatisierten Eingaben mit Cloudflare</p><noscript>Bitte aktiviere JavaScript, um die Sicherheitsprüfung abzuschließen.</noscript></div>';
}

function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function canonical(string $path = ''): string
{
    return Config::publicUrl() . '/' . ltrim($path, '/');
}

function platform_free_statement(): string
{
    return (string) Config::branding()['platform_free_statement'];
}

function platform_cost_statement(): string
{
    return (string) Config::branding()['platform_cost_statement'];
}

function sale_type_options(): array
{
    return [
        'stand' => 'Verkaufsstand',
        'box' => 'Verkaufsbox',
        'table' => 'Tisch/Auslage',
        'machine' => 'Automat',
        'farm_shop' => 'Hofladen',
        'mobile' => 'Verkaufswagen',
        'market' => 'Markthändler',
        'other' => 'Sonstiges',
    ];
}

function sale_type_label(?string $value): string
{
    return sale_type_options()[$value ?? ''] ?? ($value ?: '—');
}

function admin_label(?string $value): string
{
    $labels = [
        'draft' => 'Entwurf', 'submitted' => 'Eingereicht',
        'operator_confirmation_pending' => 'E-Mail-Bestätigung ausstehend',
        'third_party_contact_required' => 'Betreiberkontakt erforderlich',
        'operator_contacted' => 'Betreiber kontaktiert',
        'operator_consent_pending' => 'Betreiberzustimmung ausstehend',
        'operator_consent_received' => 'Betreiberzustimmung erhalten',
        'admin_review' => 'Administrative Prüfung', 'published' => 'Veröffentlicht',
        'rejected' => 'Abgelehnt', 'temporarily_inactive' => 'Vorübergehend inaktiv',
        'removed' => 'Entfernt', 'approved' => 'Freigegeben',
        'pending_review' => 'Prüfung ausstehend',
        'blocked_confirmation' => 'Bis zur Bestätigung gesperrt',
        'confirmed' => 'Bestätigt', 'not_verified' => 'Nicht verifiziert',
        'verified' => 'Verifiziert', 'revoked' => 'Verifizierung aufgehoben',
        'resubmission_requested' => 'Neue Verifizierung erforderlich',
        'operator' => 'Betreiber', 'authorized_person' => 'Berechtigte Person',
        'operator_documented' => 'Betreiberbestätigung dokumentiert',
        'map' => 'Kartenauswahl', 'geocoding' => 'Adresssuche',
        'legacy' => 'Bestehender Eintrag', 'locality_only' => 'Nur Postleitzahl und Ort',
        'street' => 'Straße ohne Hausnummer', 'full' => 'Vollständige Adresse',
        'exact' => 'Genaue Position', 'approximate' => 'Ungefährer Bereich',
        'automatic' => 'Automatisch erzeugt', 'custom' => 'Eigener Name',
        'pending_review' => 'Manuelle Prüfung ausstehend',
        'awaiting_final_deletion' => 'Zur endgültigen Löschung vorgemerkt',
        'restored' => 'Wiederhergestellt', 'purged' => 'Endgültig gelöscht',
        'awaiting_email' => 'E-Mail-Bestätigung ausstehend',
        'organic_info' => 'Möglicherweise falsche Bio-Angaben',
        'operator_saved' => 'Bio-Angaben gespeichert', 'operator_disabled' => 'Bio-Kennzeichnung deaktiviert',
        'admin_blocked' => 'Bio-Kennzeichnung gesperrt', 'admin_unblocked' => 'Bio-Sperre aufgehoben',
    ];
    return $labels[$value ?? ''] ?? ($value ?: '—');
}

function ad_slot(array $ads, string $placement): string
{
    $isDesktop = str_starts_with($placement, 'desktop');
    $show = $isDesktop ? ($ads['showDesktop'] ?? false) : ($ads['showMobile'] ?? false);
    if (!$show) return '';
    $class = $isDesktop ? 'ad-slot ad-slot--desktop' : 'ad-slot ad-slot--mobile';
    $mobilePosition = $isDesktop ? '' : substr($placement, 7);
    $mobileLabel = $mobilePosition === 'bottom' ? 'unten' : 'oben';
    if ($ads['testMode']) return '<div class="' . $class . ' ad-slot--test" aria-label="Werbung im Testmodus"><span class="ad-label">Werbung</span><div class="ad-test-box">Testanzeige ' . ($isDesktop ? e(substr($placement, -1)) : e($mobileLabel)) . ' – keine externe Anfrage</div></div>';
    $slot = $isDesktop ? (($ads['desktopSlots'] ?? [])[(int) substr($placement, -1) - 1] ?? '') : (($ads['mobileSlots'] ?? [])[$mobilePosition] ?? '');
    if (!$slot) return '';
    $format = $isDesktop ? 'rectangle' : 'horizontal';
    return '<div class="' . $class . '" aria-label="Werbung"><span class="ad-label">Werbung</span><ins class="adsbygoogle" style="display:block" data-ad-client="' . e($ads['publisherId']) . '" data-ad-slot="' . e($slot) . '" data-ad-format="' . $format . '" data-full-width-responsive="true"></ins></div>';
}

function desktop_ads(array $ads, bool $deferForResults = false): string
{
    if (!($ads['showDesktop'] ?? false)) return '';
    $slots = $ads['desktopSlots'] ?? [];
    $count = $ads['testMode'] ? count($slots) : count(array_filter($slots));
    if ($count === 0) return '';
    $html = '';
    for ($i = 1; $i <= $count; $i++) $html .= ad_slot($ads, 'desktop-' . $i);
    return '<aside class="ad-column" data-ad-column' . ($deferForResults ? ' data-ads-defer="results"' : '') . ' aria-label="Werbung">' . $html . '</aside>';
}

function mobile_ad(array $ads, string $position): string
{
    if ($position !== 'bottom' || !($ads['showMobile'] ?? false)) return '';
    if (!array_key_exists($position, $ads['mobileSlots'] ?? [])) return '';
    $slot = ad_slot($ads, 'mobile-' . $position);
    if ($slot === '') return '';
    return '<aside class="mobile-ad-band mobile-ad-band--' . e($position) . '" data-ad-column aria-label="Werbung">' . $slot . '</aside>';
}

