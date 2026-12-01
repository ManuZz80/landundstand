<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AdminDecisionReasonService;
use App\Services\StandReviewService;
use App\Services\ReviewModerationOverview;
use App\Support\Auth;
use App\Support\Csrf;
use App\Support\RateLimiter;
use App\Support\View;

final class AdminStandReviewController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $overview = (new StandReviewService())->adminOverview($_GET);
        View::render('admin/stand-reviews', $overview + [
            'message' => $_SESSION['flash_admin_success'] ?? null,
            'openStandId' => isset($_SESSION['flash_admin_open_stand_id']) ? (int) $_SESSION['flash_admin_open_stand_id'] : null,
            'openReviewId' => isset($_SESSION['flash_admin_open_review_id']) ? (int) $_SESSION['flash_admin_open_review_id'] : null,
        ], 'Bewertungen moderieren');
        unset($_SESSION['flash_admin_success'], $_SESSION['flash_admin_open_stand_id'], $_SESSION['flash_admin_open_review_id']);
    }

    public function moderate(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_review_moderation_' . Auth::id(), 60, 3600)) { http_response_code(419); return; }
        try {
            $reason = AdminDecisionReasonService::resolve($_POST, 'review');
            $standId = (new StandReviewService())->moderate($id, (string) ($_POST['decision'] ?? ''), $reason, (int) Auth::id());
            $_SESSION['flash_admin_success'] = 'Die Bewertung wurde moderiert.';
            if (($_POST['source']??'')!=='queue') {
                $_SESSION['flash_admin_open_stand_id'] = $standId;
                $_SESSION['flash_admin_open_review_id'] = $id;
            }
        } catch (\DomainException|\InvalidArgumentException $exception) {
            $_SESSION['flash_admin_success'] = $exception->getMessage();
        }
        $this->back(($_POST['source']??'')==='queue'?'review-queue-heading':'bewertung-'.$id);
    }

    public function moderateReport(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_review_report_' . Auth::id(), 60, 3600)) { http_response_code(419); return; }
        try {
            $reason = AdminDecisionReasonService::resolve($_POST, 'review_report');
            (new StandReviewService())->moderateReport($id, (string) ($_POST['decision'] ?? ''), $reason, (int) Auth::id());
            $_SESSION['flash_admin_success'] = 'Die Bewertungsmeldung wurde bearbeitet.';
        } catch (\DomainException|\InvalidArgumentException $exception) {
            $_SESSION['flash_admin_success'] = $exception->getMessage();
        }
        $this->back('review-reports-heading');
    }

    public function delete(int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf_token'] ?? null) || !RateLimiter::allow('admin_review_delete_' . Auth::id(), 30, 3600)) { http_response_code(419); return; }
        try {
            $standId = (new StandReviewService())->deleteRejected($id, (int) Auth::id());
            $_SESSION['flash_admin_success'] = 'Die abgelehnte Bewertung wurde gelöscht.';
            $_SESSION['flash_admin_open_stand_id'] = $standId;
        } catch (\DomainException $exception) {
            $_SESSION['flash_admin_success'] = $exception->getMessage();
        }
        $this->back(isset($standId)?'bewertungsstand-'.$standId:'reviews-list-heading');
    }

    private function back(string $anchor): void
    {
        $filters=is_array($_POST['back']??null)?$_POST['back']:[];
        header('Location: '.ReviewModerationOverview::url($filters,$anchor),true,303);
    }
}
