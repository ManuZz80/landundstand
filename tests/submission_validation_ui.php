<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

function submission_ui_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL {$message}\n");
        exit(1);
    }
    echo "PASS {$message}\n";
}

$view = (string) file_get_contents(BASE_PATH . '/app/Views/submission-form.php');
$script = (string) file_get_contents(BASE_PATH . '/public/assets/js/submission.js');
$styles = (string) file_get_contents(BASE_PATH . '/public/assets/css/app.css');
$layout = (string) file_get_contents(BASE_PATH . '/app/Views/layout.php');
$viewSupport = (string) file_get_contents(BASE_PATH . '/app/Support/View.php');
$functions = (string) file_get_contents(BASE_PATH . '/app/Support/functions.php');

submission_ui_assert(
    str_contains($view, 'id="submission-validation-summary"')
        && str_contains($view, 'role="alert"')
        && str_contains($view, 'aria-live="assertive"'),
    'Formular enthält eine angekündigte gemeinsame Fehlerübersicht'
);
submission_ui_assert(
    !str_contains($view, 'section-priority')
        && !str_contains($view, 'form-section-requirements')
        && !str_contains($view, 'submission-priority-guide')
        && str_contains($view, '1. Anbieter und Standort')
        && str_contains($view, '6. Prüfen und absenden'),
    'Formular nutzt kurze Abschnittstitel ohne konkurrierende Prioritätsboxen'
);
submission_ui_assert(
    str_contains($view, 'Alle gefundenen Fehler sind im Formular rot markiert')
        && str_contains($styles, '.form-section-intro')
        && str_contains($styles, '.submission-shell #submission-form>.form-section{margin:.35rem 0 0;padding:0 0 .65rem')
        && str_contains($styles, 'font:700 clamp(1.1rem,1.5vw,1.3rem)/1.2 Georgia,serif')
        && str_contains($styles, 'margin:0 0 .35rem;padding:0 .45rem 0 0'),
    'Kurze Hilfetexte und kompakte Abschnittsüberschriften strukturieren das Formular ohne große Leerräume'
);
submission_ui_assert(
    str_contains($styles, 'body :is(input,select,textarea){margin-top:.2rem;border:1px solid #9eaaa3')
        && str_contains($styles, 'padding:.35rem .55rem;min-height:38px')
        && str_contains($styles, 'not([type=reset]),select){height:38px;min-height:38px}')
        && str_contains($styles, 'body textarea{min-height:88px')
        && str_contains($styles, '@media(max-width:700px),(pointer:coarse){body :is(input,select,textarea){min-height:44px'),
    'Formulareingaben verwenden websiteweit eine kompakte und weiterhin gut bedienbare Höhe'
);
submission_ui_assert(
    str_contains($script, 'const collectValidationErrors = () =>')
        && str_contains($script, 'const renderValidationErrors = (focusFirst = false) =>')
        && str_contains($script, 'form.querySelectorAll(\'input,select,textarea\')')
        && str_contains($script, 'errors.sort('),
    'Clientvalidierung sammelt und sortiert alle fehlerhaften Felder'
);
submission_ui_assert(
    str_contains($script, "title: 'Produkte am Stand'")
        && str_contains($script, "title: 'Standort auf der Karte'")
        && str_contains($script, "title: 'Kontakt zum Betreiber'"),
    'Gruppenfehler für Produkte, Standort und Betreiberkontakt werden gemeinsam geprüft'
);
submission_ui_assert(
    str_contains($script, "setAttribute('aria-invalid', 'true')")
        && str_contains($script, "setAttribute('aria-describedby'")
        && str_contains($script, 'scrollIntoView({behavior: scrollBehavior, block: \'center\'})')
        && str_contains($script, 'focus({preventScroll: true})'),
    'Fehlerzustände sind programmatisch benannt und der erste Fehler erhält Fokus'
);
submission_ui_assert(
    !str_contains($script, 'form.reportValidity()')
        && str_contains($script, 'if (!renderValidationErrors(true))'),
    'Native Einzelfehlerblase wurde durch die gemeinsame Prüfung ersetzt'
);
submission_ui_assert(
    str_contains($styles, '.form-validation-summary')
        && str_contains($styles, '[aria-invalid="true"]')
        && str_contains($styles, '.validation-message::before{content:"Fehler: ";'),
    'Fehlerübersicht, Felder und Texthinweise besitzen sichtbare Fehlerstile'
);
submission_ui_assert(
    str_contains($view, '/assets/js/submission.js?v=25')
        && str_contains($layout, '/assets/css/app.css?v=203'),
    'Geänderte Formularressourcen werden mit neuen Cache-Versionen ausgeliefert'
);
submission_ui_assert(
    !str_contains($view, 'microsoft-email-delivery-notice')
        && !str_contains($view, 'Wichtiger Hinweis zu Microsoft-E-Mail-Adressen')
        && !str_contains($styles, '.microsoft-email-delivery-notice'),
    'Temporärer Microsoft-Störungshinweis wurde vollständig entfernt'
);
submission_ui_assert(
    str_contains($view, 'Deine Telefonnummer <span class="required-marker" aria-hidden="true">*</span> <span class="muted">(nur intern)</span>')
        && !str_contains($view, 'Pflicht bei deinem eigenen Stand')
        && !str_contains($view, 'data-own-phone-marker'),
    'Telefonnummer zeigt nur Pflichtstern und internen Verwendungshinweis'
);
submission_ui_assert(
    str_contains($view, 'class="submission-final-actions"')
        && str_contains($view, "turnstile_widget('stand_submission', 'compact')")
        && str_contains($functions, "if (\$variant === 'compact')")
        && str_contains($functions, 'button secondary turnstile-start')
        && str_contains($functions, 'data-turnstile-brand')
        && str_contains($styles, '.turnstile-field--compact')
        && str_contains($styles, '.submission-final-actions{display:flex')
        && str_contains($styles, '.turnstile-field--compact .turnstile-start{width:auto'),
    'Cloudflare-Bestätigung und Absenden bilden eine kompakte gemeinsame Aktionszeile'
);
submission_ui_assert(
    !str_contains($script, 'syncEmailDeliveryValidity')
        && !str_contains($script, 'temporarilyBlockedEmailDomains')
        && !str_contains($script, 'temporarilyBlockedEmailMessage'),
    'Clientseitige Microsoft-Sperre wurde vollständig entfernt'
);
submission_ui_assert(
    str_contains($viewSupport, "header('Cache-Control: no-cache, must-revalidate')")
        && str_contains($viewSupport, '$hasCachePolicy'),
    'Dynamische Seiten werden ohne Überschreiben strengerer Cache-Regeln revalidiert'
);

