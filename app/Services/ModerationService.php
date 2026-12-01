<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Service;
use App\Models\AdminActivityLog;
use App\Models\Report;
use Exception;
use PDO;
use Throwable;

class ModerationService extends Service
{
    public function warnUser(PDO $pdo, int $adminId, int $userId, ?string $reason): void
    {
        $reason = $this->cleanReason($reason);

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $userId, $reason): void {
            $user = $this->lockUser($pdo, $userId);

            if ((int) $user['id'] === $adminId) {
                throw new Exception('You cannot warn yourself', 403);
            }

            $pdo->prepare('UPDATE users SET warning_count = warning_count + 1, last_warned_at = NOW() WHERE id = ?')
                ->execute([$userId]);

            AdminActivityLog::record(
                $pdo,
                $adminId,
                'user.warn',
                'user',
                $userId,
                $reason,
                ['warning_count' => (int) $user['warning_count'] + 1]
            );
        });
    }

    public function blockUser(PDO $pdo, int $adminId, int $userId, ?string $reason): void
    {
        $reason = $this->cleanReason($reason);

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $userId, $reason): void {
            $user = $this->lockUser($pdo, $userId);

            if ((int) $user['id'] === $adminId) {
                throw new Exception('You cannot block yourself', 403);
            }
            if ((string) $user['role'] === 'admin') {
                throw new Exception('Admins cannot block other admins', 403);
            }
            if ((string) $user['status'] === 'blocked') {
                throw new Exception('That user is already blocked', 409);
            }

            $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?")->execute([$userId]);

            AdminActivityLog::record($pdo, $adminId, 'user.block', 'user', $userId, $reason, ['status' => 'blocked']);
        });
    }

    public function unblockUser(PDO $pdo, int $adminId, int $userId, ?string $reason): void
    {
        $reason = $this->cleanReason($reason);

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $userId, $reason): void {
            $user = $this->lockUser($pdo, $userId);

            if ((string) $user['status'] !== 'blocked') {
                throw new Exception('That user is not blocked', 409);
            }

            $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$userId]);

            AdminActivityLog::record($pdo, $adminId, 'user.unblock', 'user', $userId, $reason, ['status' => 'active']);
        });
    }

    public function hideProduct(PDO $pdo, int $adminId, int $productId, ?string $reason): void
    {
        $reason = $this->requireReason($reason, 'Hiding a product');

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $productId, $reason): void {
            $product = $this->lockProduct($pdo, $productId);

            if ((string) $product['moderation_status'] !== 'active') {
                throw new Exception('Only active products can be hidden', 409);
            }

            $this->setProductModeration($pdo, $productId, 'hidden', $adminId, $reason);
            AdminActivityLog::record($pdo, $adminId, 'product.hide', 'product', $productId, $reason, ['status' => 'hidden']);
        });
    }

    public function removeProduct(PDO $pdo, int $adminId, int $productId, ?string $reason): void
    {
        $reason = $this->requireReason($reason, 'Removing a product');

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $productId, $reason): void {
            $product = $this->lockProduct($pdo, $productId);

            if ((string) $product['moderation_status'] === 'removed') {
                throw new Exception('That product is already removed', 409);
            }

            $this->setProductModeration($pdo, $productId, 'removed', $adminId, $reason);
            AdminActivityLog::record($pdo, $adminId, 'product.remove', 'product', $productId, $reason, ['status' => 'removed']);
        });
    }

    public function restoreProduct(PDO $pdo, int $adminId, int $productId, ?string $reason): void
    {
        $reason = $this->cleanReason($reason);

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $productId, $reason): void {
            $product = $this->lockProduct($pdo, $productId);

            if ((string) $product['moderation_status'] === 'active') {
                throw new Exception('That product is already active', 409);
            }

            $this->setProductModeration($pdo, $productId, 'active', $adminId, $reason);
            AdminActivityLog::record($pdo, $adminId, 'product.restore', 'product', $productId, $reason, ['status' => 'active']);
        });
    }

    public function hideReview(PDO $pdo, int $adminId, int $reviewId, ?string $reason): void
    {
        $reason = $this->requireReason($reason, 'Hiding a review');

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $reviewId, $reason): void {
            $review = $this->lockReview($pdo, $reviewId);

            if ((string) $review['status'] !== 'visible') {
                throw new Exception('Only visible reviews can be hidden', 409);
            }

            $this->setReviewStatus($pdo, $reviewId, 'hidden', $adminId, $reason);
            $this->recalculateReviewTargets($pdo, $review);
            AdminActivityLog::record($pdo, $adminId, 'review.hide', 'review', $reviewId, $reason, ['status' => 'hidden']);
        });
    }

    public function removeReview(PDO $pdo, int $adminId, int $reviewId, ?string $reason): void
    {
        $reason = $this->requireReason($reason, 'Removing a review');

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $reviewId, $reason): void {
            $review = $this->lockReview($pdo, $reviewId);

            if ((string) $review['status'] === 'removed') {
                throw new Exception('That review is already removed', 409);
            }

            $this->setReviewStatus($pdo, $reviewId, 'removed', $adminId, $reason);
            $this->recalculateReviewTargets($pdo, $review);
            AdminActivityLog::record($pdo, $adminId, 'review.remove', 'review', $reviewId, $reason, ['status' => 'removed']);
        });
    }

    public function restoreReview(PDO $pdo, int $adminId, int $reviewId, ?string $reason): void
    {
        $reason = $this->cleanReason($reason);

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $reviewId, $reason): void {
            $review = $this->lockReview($pdo, $reviewId);

            if ((string) $review['status'] === 'visible') {
                throw new Exception('That review is already visible', 409);
            }

            $this->setReviewStatus($pdo, $reviewId, 'visible', $adminId, $reason);
            $this->recalculateReviewTargets($pdo, $review);
            AdminActivityLog::record($pdo, $adminId, 'review.restore', 'review', $reviewId, $reason, ['status' => 'visible']);
        });
    }

    public function resolveReport(PDO $pdo, int $adminId, int $reportId, string $action, ?string $note): void
    {
        $action = trim($action);

        if (!in_array($action, Report::RESOLUTION_ACTIONS, true)) {
            throw new Exception('Choose a valid resolution action', 422);
        }

        $note = $this->cleanNote($note);

        if ($note !== null && mb_strlen($note) > 1000) {
            throw new Exception('Resolution note must be 1000 characters or fewer', 422);
        }

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $reportId, $action, $note): void {
            $report = $this->lockReport($pdo, $reportId);

            if ((string) $report['status'] !== 'Open') {
                throw new Exception('Only open reports can be resolved', 409);
            }

            $this->applyResolution($pdo, $adminId, $report, $action, $note);

            $pdo->prepare(
                "UPDATE reports
                 SET status = 'Resolved', resolution_action = ?, resolution_note = ?,
                     resolved_by = ?, resolved_at = NOW()
                 WHERE id = ?"
            )->execute([$action, $note, $adminId, $reportId]);

            AdminActivityLog::record(
                $pdo,
                $adminId,
                'report.resolve',
                'report',
                $reportId,
                $note !== null ? mb_substr($note, 0, 500) : null,
                [
                    'action' => $action,
                    'target_type' => (string) $report['target_type'],
                    'target_id' => (int) $report['target_id'],
                ]
            );
        });
    }

    public function dismissReport(PDO $pdo, int $adminId, int $reportId, ?string $note): void
    {
        $note = $this->cleanNote($note);

        if ($note !== null && mb_strlen($note) > 1000) {
            throw new Exception('Resolution note must be 1000 characters or fewer', 422);
        }

        $this->inTransaction($pdo, function () use ($pdo, $adminId, $reportId, $note): void {
            $report = $this->lockReport($pdo, $reportId);

            if ((string) $report['status'] !== 'Open') {
                throw new Exception('Only open reports can be dismissed', 409);
            }

            $pdo->prepare(
                "UPDATE reports
                 SET status = 'Dismissed', resolution_action = 'none', resolution_note = ?,
                     resolved_by = ?, resolved_at = NOW()
                 WHERE id = ?"
            )->execute([$note, $adminId, $reportId]);

            AdminActivityLog::record(
                $pdo,
                $adminId,
                'report.dismiss',
                'report',
                $reportId,
                $note !== null ? mb_substr($note, 0, 500) : null,
                ['target_type' => (string) $report['target_type'], 'target_id' => (int) $report['target_id']]
            );
        });
    }

    private function applyResolution(PDO $pdo, int $adminId, array $report, string $action, ?string $note): void
    {
        if ($action === 'none') {
            return;
        }

        $targetType = (string) $report['target_type'];
        $targetId = (int) $report['target_id'];

        if ($action === 'warn_user' || $action === 'block_user') {
            $userId = $this->offendingUserId($pdo, $targetType, $targetId);
            $user = $this->lockUser($pdo, $userId);

            if ($action === 'warn_user') {
                if ($userId === $adminId) {
                    throw new Exception('You cannot warn yourself', 403);
                }
                $pdo->prepare('UPDATE users SET warning_count = warning_count + 1, last_warned_at = NOW() WHERE id = ?')
                    ->execute([$userId]);
                return;
            }

            if ($userId === $adminId) {
                throw new Exception('You cannot block yourself', 403);
            }
            if ((string) $user['role'] === 'admin') {
                throw new Exception('Admins cannot block other admins', 403);
            }
            if ((string) $user['status'] === 'blocked') {
                throw new Exception('That user is already blocked', 409);
            }

            $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?")->execute([$userId]);
            return;
        }

        if ($action === 'hide_product' || $action === 'remove_product') {
            if ($targetType !== Report::TYPE_PRODUCT) {
                throw new Exception('That action only applies to product reports', 422);
            }

            $reason = $this->requireReason($note, 'This resolution action');
            $product = $this->lockProduct($pdo, $targetId);

            if ($action === 'hide_product') {
                if ((string) $product['moderation_status'] !== 'active') {
                    throw new Exception('Only active products can be hidden', 409);
                }
                $this->setProductModeration($pdo, $targetId, 'hidden', $adminId, $reason);
                return;
            }

            if ((string) $product['moderation_status'] === 'removed') {
                throw new Exception('That product is already removed', 409);
            }
            $this->setProductModeration($pdo, $targetId, 'removed', $adminId, $reason);
            return;
        }

        if ($action === 'hide_review' || $action === 'remove_review') {
            if ($targetType !== Report::TYPE_REVIEW) {
                throw new Exception('That action only applies to review reports', 422);
            }

            $reason = $this->requireReason($note, 'This resolution action');
            $review = $this->lockReview($pdo, $targetId);

            if ($action === 'hide_review') {
                if ((string) $review['status'] !== 'visible') {
                    throw new Exception('Only visible reviews can be hidden', 409);
                }
                $this->setReviewStatus($pdo, $targetId, 'hidden', $adminId, $reason);
                $this->recalculateReviewTargets($pdo, $review);
                return;
            }

            if ((string) $review['status'] === 'removed') {
                throw new Exception('That review is already removed', 409);
            }
            $this->setReviewStatus($pdo, $targetId, 'removed', $adminId, $reason);
            $this->recalculateReviewTargets($pdo, $review);
        }
    }

    private function offendingUserId(PDO $pdo, string $targetType, int $targetId): int
    {
        if ($targetType === Report::TYPE_USER) {
            return $targetId;
        }

        if ($targetType === Report::TYPE_PRODUCT) {
            $stmt = $pdo->prepare('SELECT user_id FROM products WHERE id = ? LIMIT 1');
            $stmt->execute([$targetId]);
            $ownerId = $stmt->fetchColumn();

            if ($ownerId === false) {
                throw new Exception('Report target product not found', 404);
            }

            return (int) $ownerId;
        }

        $stmt = $pdo->prepare('SELECT reviewer_id FROM reviews WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $reviewerId = $stmt->fetchColumn();

        if ($reviewerId === false) {
            throw new Exception('Report target review not found', 404);
        }

        return (int) $reviewerId;
    }

    private function setProductModeration(PDO $pdo, int $productId, string $status, int $adminId, ?string $reason): void
    {
        $pdo->prepare(
            'UPDATE products
             SET moderation_status = ?, moderation_reason = ?, moderated_by = ?, moderated_at = NOW()
             WHERE id = ?'
        )->execute([$status, $status === 'active' ? null : $reason, $adminId, $productId]);
    }

    private function setReviewStatus(PDO $pdo, int $reviewId, string $status, int $adminId, ?string $reason): void
    {
        $pdo->prepare(
            'UPDATE reviews
             SET status = ?, moderation_reason = ?, moderated_by = ?, moderated_at = NOW()
             WHERE id = ?'
        )->execute([$status, $status === 'visible' ? null : $reason, $adminId, $reviewId]);
    }

    private function recalculateReviewTargets(PDO $pdo, array $review): void
    {
        $reviewService = new ReviewService();

        if (isset($review['product_id']) && $review['product_id'] !== null) {
            $reviewService->recalculateProductRating($pdo, (int) $review['product_id']);
        }

        $reviewService->recalculateUserRating($pdo, (int) $review['reviewee_id']);
    }

    private function lockUser(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT id, name, role, status, warning_count FROM users WHERE id = ? FOR UPDATE');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new Exception('User not found', 404);
        }

        return $user;
    }

    private function lockProduct(PDO $pdo, int $productId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            throw new Exception('Product not found', 404);
        }

        return $product;
    }

    private function lockReview(PDO $pdo, int $reviewId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ? FOR UPDATE');
        $stmt->execute([$reviewId]);
        $review = $stmt->fetch();

        if (!$review) {
            throw new Exception('Review not found', 404);
        }

        return $review;
    }

    private function lockReport(PDO $pdo, int $reportId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM reports WHERE id = ? FOR UPDATE');
        $stmt->execute([$reportId]);
        $report = $stmt->fetch();

        if (!$report) {
            throw new Exception('Report not found', 404);
        }

        return $report;
    }

    private function cleanReason(?string $reason): ?string
    {
        $reason = trim((string) $reason);

        if ($reason === '') {
            return null;
        }

        if (mb_strlen($reason) > 500) {
            throw new Exception('Reason must be 500 characters or fewer', 422);
        }

        return $reason;
    }

    private function cleanNote(?string $note): ?string
    {
        $note = trim((string) $note);

        if ($note === '') {
            return null;
        }

        return $note;
    }

    private function requireReason(?string $reason, string $context): string
    {
        $reason = $this->cleanReason($reason);

        if ($reason === null) {
            throw new Exception($context . ' requires a reason', 422);
        }

        return $reason;
    }

    private function inTransaction(PDO $pdo, callable $operation): void
    {
        $pdo->beginTransaction();

        try {
            $operation();
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
