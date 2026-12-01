<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class OperatorDashboardSaveService
{
    public function save(int $standId, string $providerSlug, array $sections, array $files = [], bool $publishNews = false, ?string $operatorHash = null): array
    {
        $saved = [];
        $errors = [];

        foreach ($sections as $section => $input) {
            try {
                switch ($section) {
                    case 'stand_details':
                        (new OperatorStandProfileService())->update($standId, $providerSlug, is_array($input) ? $input : []);
                        $saved[] = $section;
                        break;
                    case 'season_products':
                        if (!is_array($input) || count($input) > count(SeasonCalendar::WINDOWS)) throw new \DomainException('Die Saisonprodukte sind ungültig.');
                        SeasonCalendar::save($standId, $input);
                        $saved[] = $section;
                        break;
                    case 'operation':
                        $values = StandOperation::fields(is_array($input) ? $input : []);
                        $values[] = $standId;
                        Database::connection()->prepare('UPDATE stands SET closure_kind=?, closure_start=?, closure_end=?, closure_binding=?, closure_note=? WHERE id=?')->execute($values);
                        $saved[] = $section;
                        break;
                    case 'organic':
                        if (!$operatorHash) throw new \DomainException('Der Betreiberzugang ist abgelaufen. Bitte melde dich erneut an.');
                        (new OrganicCertificationService())->save($standId, $providerSlug, is_array($input) ? $input : [], $operatorHash);
                        $saved[] = $section;
                        break;
                    case 'payments':
                        $this->savePayments($standId, is_array($input) ? $input : [], $files['payment_wero_qr'] ?? null);
                        $saved[] = $section;
                        break;
                    case 'news_draft':
                        $news = new OperatorNewsDraftService();
                        if ($publishNews) {
                            $news->publish($standId, is_array($input) ? $input : [], $files['news_image'] ?? null);
                            $saved[] = 'news_published';
                        } else {
                            $news->save($standId, is_array($input) ? $input : [], $files['news_image'] ?? null);
                            $saved[] = $section;
                        }
                        break;
                    default:
                        throw new \DomainException('Dieser Dashboard-Bereich kann nicht gemeinsam gespeichert werden.');
                }
            } catch (\DomainException | \InvalidArgumentException $exception) {
                $errors[$section] = $exception->getMessage();
            } catch (\Throwable $exception) {
                error_log('Unified operator dashboard save failed for ' . $section . ': ' . $exception->getCode());
                $errors[$section] = 'Dieser Bereich konnte nicht gespeichert werden. Bitte versuche es erneut.';
            }
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    private function savePayments(int $standId, array $input, ?array $weroUpload): void
    {
        $pdo = Database::connection();
        $current = $pdo->prepare('SELECT paypal_me_url, wero_qr_file_name FROM stands WHERE id = ?');
        $current->execute([$standId]);
        $payment = $current->fetch() ?: [];
        $oldWero = $payment['wero_qr_file_name'] ?? null;
        $paypalUrl = PaymentMethodService::updatedPayPalUrl($payment['paypal_me_url'] ?? null, (string) ($input['paypal_input'] ?? ''));
        $newWero = null;
        if ($weroUpload && ($weroUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) $newWero = (new UploadService())->process($weroUpload);
        $removeWero = isset($input['remove_wero_qr']) && !$newWero;
        $weroFile = $newWero['file_name'] ?? ($removeWero ? null : $oldWero);
        try {
            $pdo->prepare('UPDATE stands SET accepts_paypal = ?, paypal_me_url = ?, accepts_wero = ?, wero_qr_file_name = ?, last_confirmed_at = NOW() WHERE id = ?')
                ->execute([isset($input['accepts_paypal']) ? 1 : 0, $paypalUrl, isset($input['accepts_wero']) ? 1 : 0, $weroFile, $standId]);
        } catch (\Throwable $exception) {
            if ($newWero) UploadService::deletePublicFile($newWero['file_name']);
            throw $exception;
        }
        if (($newWero || $removeWero) && $oldWero && $oldWero !== $weroFile) UploadService::deletePublicFile((string) $oldWero);
    }
}
