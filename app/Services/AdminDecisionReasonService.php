<?php

declare(strict_types=1);

namespace App\Services;

final class AdminDecisionReasonService
{
    public const CUSTOM = 'custom';

    private const EGG_REASONS = [
        'egg_review_complete' => 'Prüfung vollständig – Eierangebot kann freigegeben werden.',
        'egg_confirmation_missing' => 'Betreiberbestätigung fehlt.',
        'egg_details_incomplete' => 'Angaben zum Eierangebot sind unvollständig.',
        'egg_content_unclear' => 'Freitext oder Fotos enthalten ungeklärte Eierwerbung.',
        'egg_confirmation_revoked' => 'Bestätigung wurde widerrufen.',
    ];

    private const STATUS_REASONS = [
        'review_complete' => 'Angaben vollständig geprüft.',
        'operator_consent_confirmed' => 'Betreiberbestätigung beziehungsweise Zustimmung liegt vor.',
        'further_review_required' => 'Rückfrage oder weitere Prüfung erforderlich.',
        'details_incomplete' => 'Angaben sind unvollständig oder nicht plausibel.',
        'publication_requirements_failed' => 'Veröffentlichungskriterien sind nicht erfüllt.',
        'stand_temporarily_unavailable' => 'Stand ist vorübergehend nicht verfügbar.',
        'stand_permanently_unavailable' => 'Stand ist dauerhaft nicht mehr vorhanden.',
    ];

    private const REVIEW_REASONS = [
        'review_publishable' => 'Inhalt geprüft – Bewertung kann veröffentlicht werden.',
        'review_critical_but_fair' => 'Sachliche Kritik – kein Ablehnungsgrund.',
        'review_unlawful_or_offensive' => 'Rechtswidriger, beleidigender oder unangemessener Inhalt.',
        'review_personal_data' => 'Personenbezogene Daten oder Datenschutzproblem.',
        'review_unrelated' => 'Kein erkennbarer Bezug zum bewerteten Stand.',
        'review_insufficient' => 'Erfahrungsbericht ist nicht ausreichend prüfbar.',
    ];

    private const REVIEW_REPORT_REASONS = [
        'report_no_violation' => 'Meldung geprüft – keine Regelverletzung festgestellt.',
        'report_fair_criticism' => 'Sachliche Kritik ist zulässig und bleibt veröffentlicht.',
        'report_violation_confirmed' => 'Regelverletzung bestätigt und weitere Maßnahme dokumentiert.',
        'report_privacy_reviewed' => 'Datenschutzhinweis geprüft und abschließend bearbeitet.',
        'report_not_verifiable' => 'Beanstandung anhand der Angaben nicht nachvollziehbar.',
    ];

    public static function eggReasons(): array
    {
        return self::EGG_REASONS;
    }

    public static function statusReasons(): array
    {
        return self::STATUS_REASONS;
    }

    public static function reviewReasons(): array
    {
        return self::REVIEW_REASONS;
    }

    public static function reviewReportReasons(): array
    {
        return self::REVIEW_REPORT_REASONS;
    }

    public static function resolve(array $input, string $context): string
    {
        $presets = match ($context) {
            'egg' => self::EGG_REASONS,
            'status' => self::STATUS_REASONS,
            'review' => self::REVIEW_REASONS,
            'review_report' => self::REVIEW_REPORT_REASONS,
            default => throw new \InvalidArgumentException('Unbekannter Begründungskontext.'),
        };

        $choice = trim((string) ($input['reason_choice'] ?? ''));
        if ($choice === '') {
            return self::validate((string) ($input['reason'] ?? ''));
        }
        if ($choice === self::CUSTOM) {
            return self::validate((string) ($input['reason_custom'] ?? ''));
        }
        if (!array_key_exists($choice, $presets)) {
            throw new \InvalidArgumentException('Bitte wähle eine gültige Begründung aus.');
        }

        return $presets[$choice];
    }

    private static function validate(string $reason): string
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Bitte wähle eine Begründung aus oder gib einen Freitext ein.');
        }
        if (mb_strlen($reason) > 500) {
            throw new \InvalidArgumentException('Die Begründung darf höchstens 500 Zeichen lang sein.');
        }

        return $reason;
    }
}
