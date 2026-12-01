<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Service;
use App\Models\Report;
use App\Validators\ReportValidator;
use Exception;
use PDO;
use PDOException;

class ReportService extends Service
{
    public function createReport(
        PDO $pdo,
        int $reporterId,
        mixed $targetTypeInput,
        mixed $targetIdInput,
        mixed $reasonInput,
        mixed $descriptionInput
    ): Report {
        [$data, $errors] = ReportValidator::validate([
            'target_type' => $targetTypeInput,
            'target_id' => $targetIdInput,
            'reason' => $reasonInput,
            'description' => $descriptionInput,
        ]);

        if ($errors !== []) {
            throw new Exception(implode(' ', $errors), 422);
        }

        $this->assertTargetIsReportable($pdo, $reporterId, $data['target_type'], $data['target_id']);

        if (Report::findOpen($pdo, $reporterId, $data['target_type'], $data['target_id']) !== null) {
            throw new Exception('You already have an open report for this item', 409);
        }

        $report = new Report([
            'reporter_id' => $reporterId,
            'target_type' => $data['target_type'],
            'target_id' => $data['target_id'],
            'reason' => $data['reason'],
            'description' => $data['description'],
            'status' => 'Open',
        ]);

        try {
            $report->save($pdo);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new Exception('You already have an open report for this item', 409);
            }
            throw $exception;
        }

        return $report;
    }

    private function assertTargetIsReportable(PDO $pdo, int $reporterId, string $targetType, int $targetId): void
    {
        if ($targetType === Report::TYPE_PRODUCT) {
            $stmt = $pdo->prepare('SELECT id, user_id, moderation_status FROM products WHERE id = ? LIMIT 1');
            $stmt->execute([$targetId]);
            $product = $stmt->fetch();

            if (!$product) {
                throw new Exception('That listing does not exist', 404);
            }
            if ((string) $product['moderation_status'] !== 'active') {
                throw new Exception('That listing is not publicly reportable', 409);
            }
            if ((int) $product['user_id'] === $reporterId) {
                throw new Exception('You cannot report your own listing', 403);
            }

            return;
        }

        if ($targetType === Report::TYPE_USER) {
            $stmt = $pdo->prepare('SELECT id, status FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$targetId]);
            $user = $stmt->fetch();

            if (!$user) {
                throw new Exception('That user does not exist', 404);
            }
            if ((int) $user['id'] === $reporterId) {
                throw new Exception('You cannot report yourself', 403);
            }

            return;
        }

        $stmt = $pdo->prepare('SELECT id, reviewer_id, status FROM reviews WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $review = $stmt->fetch();

        if (!$review) {
            throw new Exception('That review does not exist', 404);
        }
        if ((string) $review['status'] !== 'visible') {
            throw new Exception('That review is not reportable', 409);
        }
        if ((int) $review['reviewer_id'] === $reporterId) {
            throw new Exception('You cannot report your own review', 403);
        }
    }
}
