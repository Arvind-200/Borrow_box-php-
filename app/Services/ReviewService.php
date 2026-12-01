<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Service;
use App\Models\Review;
use App\Validators\ReviewValidator;
use Exception;
use PDO;
use PDOException;

class ReviewService extends Service
{
    public function createReview(
        PDO $pdo,
        int $reviewerId,
        int $borrowRequestId,
        mixed $ratingInput,
        mixed $commentInput
    ): Review {
        [$data, $errors] = ReviewValidator::validate([
            'borrow_request_id' => $borrowRequestId,
            'rating' => $ratingInput,
            'comment' => $commentInput,
        ]);

        if ($errors !== []) {
            throw new Exception(implode(' ', $errors), 422);
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT * FROM borrow_requests WHERE id = ? FOR UPDATE');
            $stmt->execute([$borrowRequestId]);
            $request = $stmt->fetch();

            if (!$request) {
                throw new Exception('Borrow request not found', 404);
            }

            if ((int) $request['borrower_id'] !== $reviewerId) {
                throw new Exception('Only the borrower can review this borrow', 403);
            }

            if ((string) $request['status'] !== 'Completed') {
                throw new Exception('You can review only after the borrow is completed', 409);
            }

            if (Review::existsForBorrow($pdo, $borrowRequestId, $reviewerId)) {
                throw new Exception('You have already reviewed this borrow', 409);
            }

            $review = new Review([
                'borrow_request_id' => $borrowRequestId,
                'product_id' => (int) $request['product_id'],
                'reviewer_id' => $reviewerId,
                'reviewee_id' => (int) $request['owner_id'],
                'reviewer_role' => 'borrower',
                'rating' => $data['rating'],
                'comment' => $data['comment'],
                'status' => 'visible',
            ]);

            try {
                $review->save($pdo);
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    throw new Exception('You have already reviewed this borrow', 409);
                }
                throw $exception;
            }

            $this->recalculateProductRating($pdo, $review->product_id ?? 0);
            $this->recalculateUserRating($pdo, $review->reviewee_id);

            $pdo->commit();
        } catch (Exception $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        return $review;
    }

    public function recalculateProductRating(PDO $pdo, int $productId): void
    {
        if ($productId <= 0) {
            return;
        }

        $stmt = $pdo->prepare(
            "UPDATE products p
             SET p.rating_average = COALESCE((
                     SELECT ROUND(AVG(r.rating), 2) FROM reviews r
                     WHERE r.product_id = p.id AND r.status = 'visible'
                 ), 0),
                 p.review_count = (
                     SELECT COUNT(*) FROM reviews r
                     WHERE r.product_id = p.id AND r.status = 'visible'
                 )
             WHERE p.id = ?"
        );
        $stmt->execute([$productId]);
    }

    public function recalculateUserRating(PDO $pdo, int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $stmt = $pdo->prepare(
            "UPDATE users u
             SET u.rating_average = COALESCE((
                     SELECT ROUND(AVG(r.rating), 2) FROM reviews r
                     WHERE r.reviewee_id = u.id AND r.status = 'visible'
                 ), 0),
                 u.review_count = (
                     SELECT COUNT(*) FROM reviews r
                     WHERE r.reviewee_id = u.id AND r.status = 'visible'
                 )
             WHERE u.id = ?"
        );
        $stmt->execute([$userId]);
    }

    /**
     * @return array{average: float, count: int}
     */
    public function getProductSummary(PDO $pdo, int $productId): array
    {
        $stmt = $pdo->prepare('SELECT rating_average, review_count FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['average' => 0.0, 'count' => 0];
        }

        return [
            'average' => (float) $row['rating_average'],
            'count' => (int) $row['review_count'],
        ];
    }

    public function getProductReviews(PDO $pdo, int $productId, int $page = 1, int $perPage = 5): array
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $total = Review::countVisibleByProduct($pdo, $productId);
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 0;
        $page = $totalPages > 0 ? min($page, $totalPages) : 1;

        return [
            'reviews' => Review::findVisibleByProduct($pdo, $productId, $perPage, ($page - 1) * $perPage),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public function findReviewableRequest(PDO $pdo, int $productId, int $borrowerId): ?array
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM borrow_requests
             WHERE product_id = ? AND borrower_id = ? AND status = 'Completed'
             ORDER BY completed_at DESC, id DESC
             LIMIT 1"
        );
        $stmt->execute([$productId, $borrowerId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findReviewableRequestById(PDO $pdo, int $requestId, int $productId, int $borrowerId): ?array
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM borrow_requests
             WHERE id = ? AND product_id = ? AND borrower_id = ? AND status = 'Completed'
             LIMIT 1"
        );
        $stmt->execute([$requestId, $productId, $borrowerId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findExistingReview(PDO $pdo, int $borrowRequestId, int $reviewerId): ?Review
    {
        return Review::findByBorrowAndReviewer($pdo, $borrowRequestId, $reviewerId);
    }

    public function reviewedBorrowIds(PDO $pdo, int $reviewerId): array
    {
        return Review::reviewedBorrowIds($pdo, $reviewerId);
    }
}
