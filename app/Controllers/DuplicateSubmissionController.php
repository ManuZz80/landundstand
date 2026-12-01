<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\DuplicateSubmissionService;
use App\Support\Csrf;
use App\Support\RateLimiter;
use App\Support\View;

final class DuplicateSubmissionController
{
    public function form(string $token): void
    {
        $case = (new DuplicateSubmissionService())->inspect($token);
        if ($case === null) http_response_code(410);
        View::render('duplicate-submission', ['case' => $case, 'token' => $token, 'completed' => false], 'Doppelmeldung klären');
    }

    public function resolve(string $token): void
    {
        if (!Csrf::check($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            View::render('errors/message', ['message' => 'Das Formular ist abgelaufen. Bitte öffne den Link aus der E-Mail erneut.'], 'Formular abgelaufen');
            return;
        }
        if (!RateLimiter::allow('duplicate_submission_resolution', 10, 3600)) {
            http_response_code(429);
            View::render('errors/message', ['message' => 'Zu viele Versuche. Bitte später erneut versuchen.'], 'Bitte warten');
            return;
        }
        $service = new DuplicateSubmissionService();
        $case = $service->inspect($token);
        if ($case === null) {
            http_response_code(410);
            View::render('duplicate-submission', ['case' => null, 'token' => $token, 'completed' => false], 'Doppelmeldung klären');
            return;
        }
        $decision = (string) ($_POST['decision'] ?? '');
        $explanation = trim((string) ($_POST['explanation'] ?? ''));
        try {
            $result = $service->resolve($token, $decision, $explanation);
            $message = match ($result['decision']) {
                'correct_existing' => 'Die neuen Angaben werden jetzt als Korrektur des bestehenden Stands administrativ geprüft.',
                'keep_both' => 'Der zweite Stand wurde als eigener Standort vorgemerkt und wird administrativ geprüft.',
                default => 'Die versehentlich angelegte zweite Meldung wurde vollständig gelöscht.',
            };
            View::render('duplicate-submission', ['case' => null, 'token' => $token, 'completed' => true, 'completedMessage' => $message], 'Doppelmeldung geklärt');
        } catch (\InvalidArgumentException $exception) {
            http_response_code(422);
            View::render('duplicate-submission', ['case' => $case, 'token' => $token, 'completed' => false, 'error' => $exception->getMessage(), 'oldDecision' => $decision, 'oldExplanation' => $explanation], 'Doppelmeldung klären');
        } catch (\DomainException $exception) {
            http_response_code(410);
            View::render('duplicate-submission', ['case' => null, 'token' => $token, 'completed' => false], 'Doppelmeldung klären');
        }
    }
}
